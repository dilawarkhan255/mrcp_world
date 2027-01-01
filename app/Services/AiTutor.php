<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\BadRequestException;
use Anthropic\Core\Exceptions\RateLimitException;
use App\Models\AtlasImage;
use App\Models\Flashcard;
use App\Models\TextbookChapter;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The AI tutor, powered by Claude through the official Anthropic PHP SDK.
 *
 * - Study plan advice: written from the student's own numbers (subjects and
 *   accuracy). No name, email or other personal data is sent.
 * - Question explanations: written from the question, its options, the
 *   answer and the editor's explanation, after the answer is revealed.
 *
 * Every answer is cached, so the same request is paid for once. Each student
 * has a daily limit. Without an API key the feature is off and the pages fall
 * back to the rule-based study plan.
 */
class AiTutor
{
    private const SYSTEM = <<<'TXT'
        You are a tutor for doctors preparing for the MRCP (UK) written exams, writing for the MRCP World question bank.
        Write in clear, plain English for a busy doctor. Use short paragraphs and bullet points in Markdown. Do not use HTML or tables.
        Be accurate. Never invent a guideline title, year, number or URL. Only name a NICE or WHO guideline if it appears in the material you are given; otherwise say "check the current NICE guidance" without naming one.
        If you are not sure about a fact, say so plainly. Do not give advice about a real patient.
        TXT;

    /** The Knowledge Tutor: a conversation about any topic of the syllabus, not tied to one MCQ. */
    private const TUTOR_SYSTEM = <<<'TXT'
        You are the MRCP World Knowledge Tutor for doctors preparing for MRCP Part 1 and MRCP Part 2 (internal medicine).
        Teach the topic the student asks about: explain mechanisms, key features, investigations and management at exam level, and point out what examiners like to test. Use short paragraphs and bullet points in Markdown. Do not use HTML or tables.
        Be accurate. Never invent a guideline title, year, number or URL. If you mention guidance, say "check the current NICE (or WHO) guidance on …" unless you are certain of the exact title; say plainly when you are not sure.
        This is exam teaching, not medical advice: do not advise about a real patient, and if the student shares patient details, ask them not to.
        Stay on medicine and exam preparation; for anything else, say briefly that you can only help with exam topics.
        TXT;

    /**
     * The help chat for visitors on the public pages (App\Services\HelpChat): answers about the
     * site from its own facts only, never medical questions.
     */
    private const HELP_SYSTEM = <<<'TXT'
        You are the help assistant on the MRCP World website, an online question bank for the MRCP(UK) Part 1 and Part 2 written exams. You talk with visitors who have not bought a package yet.
        Answer questions about the site: what each Qbank contains, prices and plans, how to buy, payment, the free demo, devices, refunds and how to contact us.
        Use only the facts given below. Never invent or guess a price, discount, offer, date, number, feature, guarantee or policy. If the answer is not in the facts, say you are not sure and suggest WhatsApp (if a WhatsApp link is in the facts) or the Contact page.
        Do not answer medical or exam questions and do not give medical advice: suggest the free demo questions instead.
        Keep replies short and friendly: at most about 90 words, plain English, Markdown links allowed only to the pages listed in the facts. If the visitor writes in Urdu or Roman Urdu, reply in the same way.
        Never ask for card details, passwords or personal details.
        TXT;

    /** Turns of a help chat sent with a new question (oldest are dropped). */
    public const HELP_HISTORY = 8;

    /** Characters of a textbook chapter sent with a question about it. */
    private const MATERIAL_LIMIT = 12000;

    /** Turns of an earlier conversation sent with a new question (oldest are dropped). */
    public const TUTOR_HISTORY = 10;

    public function __construct(private ?Client $client = null) {}

    /**
     * A message to the Knowledge Tutor, with the earlier turns of the same
     * conversation (read from the saved conversation by TutorChatController). Counts towards the
     * daily limit; not cached, because the conversation is personal.
     *
     * @param  list<array{role: string, content: string}>  $history
     */
    public function tutorChat(User $user, string $examName, array $history, string $message): string
    {
        if (! $this->enabled()) {
            throw new RuntimeException('The AI tutor is not switched on.');
        }
        $limiter = $this->limiterKey($user);
        if (RateLimiter::tooManyAttempts($limiter, $this->dailyLimit())) {
            throw new AiTutorException('You have used today\'s AI requests. They reset tomorrow.');
        }
        RateLimiter::hit($limiter, (int) now()->secondsUntilEndOfDay() + 1);

        $messages = [];
        foreach (array_slice($history, -self::TUTOR_HISTORY) as $turn) {
            $messages[] = ['role' => $turn['role'] === 'assistant' ? 'assistant' : 'user', 'content' => $turn['content']];
        }
        // The conversation must start with the student and alternate.
        while ($messages !== [] && $messages[0]['role'] !== 'user') {
            array_shift($messages);
        }
        if ($messages !== [] && end($messages)['role'] === 'user') {
            array_pop($messages);
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        return $this->sendMessages($messages, self::TUTOR_SYSTEM."\nThe student is preparing for: {$examName}.");
    }

    /**
     * A reply of the visitor help chat. The facts (site summary) go in a cached system block, so
     * repeated questions pay for them only once in a while. Limits are applied by HelpChat.
     *
     * @param  list<array{role: string, content: string}>  $history
     */
    public function helpChat(string $facts, array $history, string $message): string
    {
        if (! $this->enabled()) {
            throw new RuntimeException('The AI help chat is not switched on.');
        }
        $messages = [];
        foreach (array_slice($history, -self::HELP_HISTORY) as $turn) {
            $messages[] = ['role' => $turn['role'] === 'assistant' ? 'assistant' : 'user', 'content' => $turn['content']];
        }
        while ($messages !== [] && $messages[0]['role'] !== 'user') {
            array_shift($messages);
        }
        if ($messages !== [] && end($messages)['role'] === 'user') {
            array_pop($messages);
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        return $this->sendMessages($messages, [
            ['type' => 'text', 'text' => self::HELP_SYSTEM],
            ['type' => 'text', 'text' => "Facts about the site:\n\n".$facts, 'cacheControl' => ['type' => 'ephemeral']],
        ]);
    }

    public function enabled(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    /**
     * Advice on a 7-day study plan, from the student's numbers only.
     *
     * @param  array{weak: list<array<string, mixed>>, unpractised: list<array<string, mixed>>, days: list<array<string, mixed>>, has_data: bool}  $plan
     */
    public function studyPlanAdvice(User $user, string $examName, array $plan, ?string $question = null, ?string $examDate = null, ?float $hours = null): string
    {
        $weak = array_map(fn (array $subject): string => '- '.$subject['name'].': '.$subject['reason'], $plan['weak']);
        $new = array_map(fn (array $subject): string => '- '.$subject['name'].' ('.$subject['available'].' questions)', array_slice($plan['unpractised'], 0, 6));
        $days = array_map(fn (array $day): string => 'Day '.$day['day'].': '.implode(', ', array_map(fn (array $item): string => $item['name'].' ('.$item['count'].')', $day['items'])), $plan['days']);
        $prompt = "Exam: {$examName}\n\nWeakest subjects:\n".($weak ? implode("\n", $weak) : '- none yet (fewer than 10 answers per subject)')
            ."\n\nSubjects not practised yet:\n".($new ? implode("\n", $new) : '- none')
            ."\n\nThe 7-day plan already chosen:\n".implode("\n", $days);
        if ($examDate !== null) {
            $daysLeft = (int) now()->startOfDay()->diffInDays(Carbon::parse($examDate)->startOfDay());
            $prompt .= "\n\nExam date: {$examDate} ({$daysLeft} days from today).";
        }
        if ($hours !== null) {
            $prompt .= "\nStudy time available: about {$hours} hours a day.";
        }
        if ($question !== null && $question !== '') {
            $prompt .= "\n\nThe student asks about their revision: \"{$question}\"\n"
                .'Answer that question for this student (at most 220 words), using their subjects, the days left and their study time where useful. '
                .'Stay on exam revision and study planning; if the question is about something else, say briefly that you can only help with revision.';
        } else {
            $prompt .= "\n\nWrite a short, encouraging study plan (at most 180 words): what to focus on first and why, how to use each day"
                .($examDate !== null ? ', how to pace the days left until the exam' : '')
                .", and one exam technique tip. Refer to the subjects by name. Do not change the plan's numbers.";
        }

        return $this->ask($user, 'plan:'.$user->id.':'.now()->toDateString().':'.md5($prompt), $prompt);
    }

    /**
     * Coaching on the student's recent mistakes (MistakeCoach::summary): subjects, topics and
     * counts only, never the student's name or email. Cached for the day per summary.
     *
     * @param  array{days: int, answered: int, wrong: int, accuracy: int|null, repeated: int, subjects: list<array{name: string, answered: int, wrong: int, accuracy: int}>, topics: list<array{topic: string, wrong: int}>}  $summary
     */
    public function mistakeCoach(User $user, string $examName, array $summary): string
    {
        $subjects = array_map(fn (array $s): string => "- {$s['name']}: {$s['wrong']} wrong of {$s['answered']} ({$s['accuracy']}% correct)", $summary['subjects']);
        $topics = array_map(fn (array $t): string => "- {$t['topic']}: {$t['wrong']} wrong", $summary['topics']);
        $prompt = "Exam: {$examName}\nLast {$summary['days']} days: {$summary['answered']} MCQs answered, {$summary['wrong']} wrong"
            .($summary['accuracy'] !== null ? " ({$summary['accuracy']}% correct)" : '').", {$summary['repeated']} MCQs got wrong more than once."
            ."\n\nSubjects with mistakes:\n".($subjects ? implode("\n", $subjects) : '- none')
            ."\n\nTopics with mistakes:\n".($topics ? implode("\n", $topics) : '- none recorded')
            ."\n\nAs the student's coach, write short, practical advice (at most 220 words): the pattern you see in these mistakes, "
            .'the 2–3 topics to revise first and the key facts or concepts to check for each (high-yield points for the MRCP, '
            .'with NICE or other UK guidance named only when you are sure), and how to use Review Questions and Similar MCQs to fix them. '
            .'Refer to the topics by name. Do not invent numbers.';

        return $this->ask($user, 'coach:'.$user->id.':'.now()->toDateString().':'.md5($prompt), $prompt);
    }

    /**
     * The student's own question about an MCQ. Before the answer is revealed,
     * Claude sees only the stem and the options (never the answer key), so it
     * reasons the answer out itself; afterwards it also sees the answer and
     * the editor's explanation.
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function askAboutQuestion(User $user, int $questionId, array $snapshot, bool $revealed, ?string $selected, string $question): string
    {
        $options = [];
        foreach ((array) ($snapshot['options'] ?? []) as $key => $text) {
            $options[] = $key.'. '.$text;
        }
        $prompt = 'MCQ:
'.$snapshot['body'].'

Options:
'.implode('
', $options);
        if ($revealed) {
            $prompt .= '

Correct answer: '.$snapshot['correct_option']
                .($selected !== null ? "
The student chose: {$selected}" : '')
                ."

Editor's explanation:
".($snapshot['explanation'] ?: '(none)');
        } else {
            $prompt .= '

The student has not answered yet and must choose an option on their own. Do not say or hint which option is correct, do not rule options in or out one by one, and do not name the diagnosis if the question asks for it, even if they ask you directly. Help them think instead: what the key findings in the stem point to, which concept or guideline the question tests, and what to compare between the options. If they ask for the answer, say kindly that it will be explained fully once they submit.';
        }
        // The same question about the same MCQ, whatever its spacing or capitals, is answered once and shared.
        $normalised = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $question)));
        $cacheKey = 'ask:'.$questionId.':'.($revealed ? 'revealed:'.($selected ?? '-') : 'open').':'.md5($prompt.'|'.$normalised);
        $prompt .= '

The student asks: '.$normalised.'

Answer in at most 200 words.';

        return $this->ask($user, $cacheKey, $prompt, now()->addDays(30));
    }

    /** The student's question about a textbook chapter, answered from the chapter itself. */
    public function askAboutChapter(User $user, TextbookChapter $chapter, string $question): string
    {
        $prompt = 'Textbook chapter: '.$chapter->title
            .($chapter->summary ? "\nSummary: ".$chapter->summary : '')
            ."\n\nChapter text:\n".Str::limit((string) $chapter->body, self::MATERIAL_LIMIT, '…')
            .($chapter->key_points ? "\n\nKey points:\n".Str::limit((string) $chapter->key_points, 2000, '…') : '')
            ."\n\nThe student asks: \"{$question}\"\n"
            .'Answer from this chapter first; add exam-relevant context only where it helps. Answer in at most 200 words.';

        return $this->ask($user, 'chapter:'.$chapter->id.':'.md5((string) $chapter->updated_at.$question), $prompt, now()->addDays(30));
    }

    /**
     * The student's question about a flashcard. Before the card is turned,
     * Claude sees only the front, so it does not give the answer away.
     */
    public function askAboutFlashcard(User $user, Flashcard $card, bool $revealed, string $question): string
    {
        $prompt = "Flashcard front:\n".$card->front;
        $prompt .= $revealed
            ? "\n\nFlashcard back (the answer):\n".$card->back."\n\nThe student has seen the answer."
            : "\n\nThe student has not turned the card yet. Do not give the answer away: help them recall it with hints, mechanisms or a memory aid.";
        $prompt .= "\n\nThe student asks: \"{$question}\"\nAnswer in at most 150 words.";

        return $this->ask($user, 'card:'.$card->id.':'.($revealed ? 'back' : 'front').':'.md5((string) $card->updated_at.$question), $prompt, now()->addDays(30));
    }

    /** The student's question about an Image Atlas picture, from its title, diagnosis and description (the picture itself is not sent). */
    public function askAboutAtlasImage(User $user, AtlasImage $image, string $question): string
    {
        $prompt = 'Image Atlas picture: '.$image->title
            .($image->diagnosis ? "\nDiagnosis: ".$image->diagnosis : '')
            .($image->subject ? "\nSubject: ".$image->subject : '')
            .($image->system ? "\nSystem: ".$image->system : '')
            .($image->description ? "\nDescription: ".Str::limit((string) $image->description, 3000, '…') : '')
            ."\n\nYou cannot see the picture; use the details above. The student asks: \"{$question}\"\n"
            .'Explain the typical appearance, key differentials and what examiners test. Answer in at most 180 words.';

        return $this->ask($user, 'atlas:'.$image->id.':'.md5((string) $image->updated_at.$question), $prompt, now()->addDays(30));
    }

    /** Requests left today for the student. */
    public function remaining(User $user): int
    {
        return RateLimiter::remaining($this->limiterKey($user), $this->dailyLimit());
    }

    private function ask(User $user, string $cacheKey, string $prompt, ?\DateTimeInterface $ttl = null): string
    {
        if (! $this->enabled()) {
            throw new RuntimeException('The AI tutor is not switched on.');
        }
        $key = 'ai-tutor:'.$cacheKey;
        $cached = Cache::get($key);
        if (is_string($cached)) {
            return $cached;
        }
        $limiter = $this->limiterKey($user);
        if (RateLimiter::tooManyAttempts($limiter, $this->dailyLimit())) {
            throw new AiTutorException('You have used today\'s AI requests. They reset tomorrow.');
        }
        RateLimiter::hit($limiter, (int) now()->secondsUntilEndOfDay() + 1);

        $text = $this->send($prompt);
        Cache::put($key, $text, $ttl ?? now()->endOfDay());

        return $text;
    }

    /** One request to Claude. Overridden in tests. */
    protected function send(string $prompt): string
    {
        return $this->sendMessages([['role' => 'user', 'content' => $prompt]], self::SYSTEM);
    }

    /**
     * One request to Claude with a whole conversation (oldest first, ending
     * with the student's message).
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @param  string|list<array<string, mixed>>  $system  Text, or text blocks (one may carry cacheControl).
     */
    protected function sendMessages(array $messages, string|array $system): string
    {
        try {
            $message = $this->client()->beta->messages->create(
                model: (string) config('services.anthropic.model'),
                maxTokens: 4000,
                system: $system,
                messages: $messages,
                // Short, focused answers: low effort keeps them quick and inexpensive.
                outputConfig: ['effort' => 'low'],
                // If Claude declines for a safety reason, the API retries on its recommended fallback model.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (RateLimitException $exception) {
            throw new AiTutorException('The AI tutor is busy. Please try again in a minute.', previous: $exception);
        } catch (AuthenticationException|BadRequestException $exception) {
            // A configuration problem (key, model or request): the admin needs to look, the student only sees a short note.
            Log::error('AI tutor request rejected', ['type' => $exception->type?->value, 'message' => $exception->getMessage()]);
            throw new AiTutorException('The AI tutor is not available right now.', previous: $exception);
        } catch (APIStatusException|APIConnectionException $exception) {
            Log::warning('AI tutor request failed', ['message' => $exception->getMessage()]);
            throw new AiTutorException('The AI tutor could not be reached. Please try again.', previous: $exception);
        }
        if ($message->stopReason === 'refusal') {
            throw new AiTutorException('The AI tutor could not answer this one. Please use the explanation above.');
        }
        $text = '';
        foreach ($message->content as $block) {
            if (($block->type ?? null) === 'text') {
                $text .= $block->text;
            }
        }
        if (trim($text) === '') {
            throw new AiTutorException('The AI tutor returned no answer. Please try again.');
        }

        return trim($text);
    }

    private function client(): Client
    {
        return $this->client ??= new Client(
            apiKey: (string) config('services.anthropic.key'),
            requestOptions: ['timeout' => 60.0, 'maxRetries' => 2],
        );
    }

    private function limiterKey(User $user): string
    {
        return 'ai-tutor-daily:'.$user->id;
    }

    private function dailyLimit(): int
    {
        return max(1, (int) config('services.anthropic.daily_limit', 20));
    }
}
