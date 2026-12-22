<?php

namespace App\Http\Controllers;

use App\Models\AtlasImage;
use App\Models\Category;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Plan;
use App\Models\Question;
use App\Models\ScoreDistribution;
use App\Models\TextbookChapter;
use App\Support\ExamPage;
use App\Support\PublicCache;
use App\Support\QuestionContent;
use App\Support\ResumePrompt;
use App\Support\SampleQuestions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    /** Number of buckets in the public score histogram. */
    private const BUCKETS = 20;

    public function index(Request $request): Response|RedirectResponse
    {
        if ($request->user() !== null) {
            // A signed-in student opening the site again (a full page load, not a click inside the
            // app) is offered the unfinished session.
            if (! $request->header('X-Inertia')) {
                ResumePrompt::mark($request->user());
            }

            return redirect()->route('dashboard');
        }

        return Inertia::render('Welcome', [
            // Read by every visitor: kept a few minutes (PublicCache, flushed on content changes).
            'exams' => PublicCache::remember('landing-exams', fn (): array => $this->exams()),
            'plans' => self::plans(),
            'histogram' => $this->histogram(),
            'stats' => $this->stats(),
            'sample' => $this->sample(),
            'appName' => (string) config('app.name'),
        ]);
    }

    /**
     * Active exams in display order with their published question count.
     *
     * @return list<array{id: int, name: string, slug: string, description: string|null, code: string, question_count: int, subject_count: int, paper_count: int, subjects: list<string>, page: string|null}>
     */
    private function exams(): array
    {
        $exams = Exam::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with('qbank:id,slug')
            ->get(['id', 'qbank_id', 'content_exam_id', 'name', 'slug', 'description', 'code']);
        $contentIds = $exams->map(fn (Exam $exam): int => $exam->contentId())->unique()->values();
        $subjects = Question::published()->whereIn('exam_id', $contentIds)->whereNotNull('category_id')
            ->groupBy('exam_id')->selectRaw('exam_id, COUNT(DISTINCT category_id) AS total')->pluck('total', 'exam_id');
        $papers = PastPaper::where('is_published', true)->whereIn('exam_id', $contentIds)
            ->groupBy('exam_id')->selectRaw('exam_id, COUNT(*) AS total')->pluck('total', 'exam_id');
        // An exam that shares another exam's bank shows that bank's count. One grouped query for every exam.
        $counts = Question::published()
            ->whereIn('exam_id', $exams->map(fn (Exam $exam): int => $exam->contentId())->unique()->values())
            ->groupBy('exam_id')
            ->selectRaw('exam_id, COUNT(*) AS total')
            ->pluck('total', 'exam_id');

        // The subjects students can open (a published MCQ in them), in the students' order; upload bookkeeping is hidden.
        $subjectNames = Category::whereIn('exam_id', $contentIds)
            ->whereHas('questions', fn ($query) => $query->published())
            ->where('name', 'not like', 'Unsorted%')
            ->orderBy('sort_order')->orderBy('name')
            ->get(['exam_id', 'name'])
            ->groupBy('exam_id');

        return $exams->map(fn (Exam $exam): array => [
            'id' => $exam->id,
            'name' => $exam->name,
            'slug' => $exam->slug,
            'description' => $exam->description,
            'code' => $exam->tileCode(),
            'question_count' => (int) ($counts[$exam->contentId()] ?? 0),
            'subject_count' => (int) ($subjects[$exam->contentId()] ?? 0),
            'paper_count' => (int) ($papers[$exam->contentId()] ?? 0),
            'subjects' => $subjectNames->get($exam->contentId(), collect())->pluck('name')->values()->all(),
            'page' => ExamPage::urlFor($exam->qbank?->slug),
            'samples' => self::samplesUrl(ExamPage::urlFor($exam->qbank?->slug)),
        ])->all();
    }

    /** The exam page's free sample questions (/mrcp-part-1/sample-questions), when it has some. */
    private static function samplesUrl(?string $page): ?string
    {
        return $page !== null && SampleQuestions::data(ltrim($page, '/')) !== null ? $page.'/sample-questions' : null;
    }

    /** Longest explanation excerpt shown on the home page, in characters of Markdown. */
    private const SAMPLE_EXCERPT = 1800;

    /**
     * One real MCQ with its answer and the start of its explanation, to show the quality of the
     * explanations. Only a free-demo MCQ is used (its answer is public in the demo anyway); the
     * best one cites NICE or WHO, explains why the other options are wrong and has no picture.
     * With a Qbank, only that Qbank's exams (the MRCP Part 1 / Part 2 pages).
     *
     * @return array{id: int, exam: string, slug: string, subject: string|null, body_html: string|null, options: array<string, string>, correct_option: string, explanation_html: string|null, more: bool, references: list<array{source: string, title: string, url: string|null, year: string|null}>}|null
     */
    public function sample(?int $qbankId = null): ?array
    {
        return PublicCache::remember('sample:'.($qbankId ?? 'all'), fn (): ?array => $this->pickSample($qbankId));
    }

    /** @return array{id: int, exam: string, slug: string, subject: string|null, body_html: string|null, options: array<string, string>, correct_option: string, explanation_html: string|null, more: bool, references: list<array{source: string, title: string, url: string|null, year: string|null}>}|null */
    private function pickSample(?int $qbankId): ?array
    {
        $exams = Exam::where('is_active', true)->when($qbankId !== null, fn ($query) => $query->where('qbank_id', $qbankId))
            ->orderBy('sort_order')->orderBy('id')->get(['id', 'content_exam_id', 'name', 'slug']);
        $byContent = $exams->keyBy(fn (Exam $exam): int => $exam->contentId());
        $candidates = Question::published()->where('is_demo', true)->whereIn('exam_id', $byContent->keys())
            ->whereNotNull('explanation')->whereNotNull('correct_option')
            ->with('category:id,name')->orderBy('id')->limit(100)
            ->get(['id', 'exam_id', 'category_id', 'body', 'options', 'correct_option', 'explanation', 'references']);

        $best = $candidates->filter(fn (Question $question): bool => isset(($question->options ?? [])[$question->correct_option]))
            ->sortByDesc(fn (Question $question): int => $this->sampleScore($question))->first();
        if ($best === null) {
            return null;
        }
        $exam = $byContent[$best->exam_id];
        [$excerpt, $more] = $this->excerpt((string) $best->explanation);

        return [
            'id' => $best->id,
            'exam' => trim((string) preg_replace('/\s*qbank\s*/i', ' ', $exam->name)) ?: $exam->name,
            'slug' => $exam->slug,
            // Upload bookkeeping ("Unsorted (PDF import)") is not a subject to show.
            'subject' => str_starts_with((string) $best->category?->name, 'Unsorted') ? null : $best->category?->name,
            'body_html' => QuestionContent::stemHtml($best->body),
            'options' => $best->options,
            'correct_option' => $best->correct_option,
            'explanation_html' => QuestionContent::explanationHtml($excerpt),
            'more' => $more,
            'references' => QuestionContent::cleanReferences($best->references) ?? [],
        ];
    }

    /** How well an MCQ shows what the explanations are like (higher is better; ties keep the lowest id). */
    private function sampleScore(Question $question): int
    {
        $explanation = (string) $question->explanation;
        $sources = collect($question->references ?? [])->pluck('source')->all();
        $length = mb_strlen($explanation);

        return (array_intersect(['NICE', 'WHO'], $sources) !== [] || preg_match('/\b(NICE|WHO)\b/', $explanation) === 1 ? 8 : 0)
            + (preg_match('/other options|why not|incorrect/i', $explanation) === 1 ? 4 : 0)
            + (str_contains((string) $question->body, '![') ? 0 : 2)
            + ($length >= 700 && $length <= 3000 ? 1 : 0);
    }

    /**
     * The first paragraphs of an explanation, stopping before a summary table and near
     * SAMPLE_EXCERPT characters; the flag says whether anything was left out.
     *
     * @return array{0: string, 1: bool}
     */
    private function excerpt(string $markdown): array
    {
        $blocks = preg_split('/\n\s*\n/', trim(str_replace("\r\n", "\n", $markdown))) ?: [];
        $kept = [];
        $length = 0;
        foreach ($blocks as $block) {
            $stop = str_starts_with(ltrim($block), '|') || preg_match('/^\*\*[^*\n]*(summary|table)[^*\n]*\*\*\s*$/i', trim($block)) === 1;
            if ($kept !== [] && ($stop || $length + mb_strlen($block) > self::SAMPLE_EXCERPT)) {
                // A heading kept last would stand alone: drop it.
                if (preg_match('/^\*\*[^*\n]+\*\*:?\s*$/', trim(end($kept))) === 1) {
                    array_pop($kept);
                }

                return [implode("\n\n", $kept), true];
            }
            $kept[] = $block;
            $length += mb_strlen($block);
        }

        return [implode("\n\n", $kept), false];
    }

    /**
     * Real totals for the landing page: what a subscriber gets today.
     *
     * @return array{questions: int, papers: int, chapters: int, images: int}
     */
    private function stats(): array
    {
        return self::totals();
    }

    /**
     * The same real totals, for other public pages (About us).
     *
     * @return array{questions: int, papers: int, chapters: int, images: int}
     */
    public static function totals(): array
    {
        return PublicCache::remember('totals', fn (): array => self::countTotals());
    }

    /** @return array{questions: int, papers: int, chapters: int, images: int} */
    private static function countTotals(): array
    {
        $exams = Exam::where('is_active', true)->get(['id', 'content_exam_id'])->map(fn (Exam $exam): int => $exam->contentId())->unique()->values();

        return [
            'questions' => Question::published()->whereIn('exam_id', $exams)->count(),
            'papers' => PastPaper::where('is_published', true)->whereIn('exam_id', $exams)->count(),
            'chapters' => TextbookChapter::published()->whereIn('exam_id', $exams)->count(),
            'images' => AtlasImage::published()->count(),
        ];
    }

    /**
     * Active plans, one group per Qbank (for example 3 months and 5 months),
     * in display order. A plan without a Qbank is a group of its own.
     *
     * @return list<array{qbank: string|null, exams: list<string>, plans: list<array<string, mixed>>}>
     */
    public static function plans(): array
    {
        return PublicCache::remember('plans', fn (): array => self::activePlans());
    }

    /** @return list<array{qbank: string|null, exams: list<string>, plans: list<array<string, mixed>>}> */
    private static function activePlans(): array
    {
        return Plan::where('is_active', true)
            ->with(['qbank:id,name,is_active', 'qbank.exams' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->select(['id', 'qbank_id', 'name'])])
            ->orderBy('sort_order')
            ->orderBy('duration_days')
            ->get()
            ->filter(fn (Plan $plan): bool => $plan->qbank === null || $plan->qbank->is_active)
            ->map(fn (Plan $plan): array => [
                'id' => $plan->id,
                'name' => $plan->name,
                'qbank' => $plan->qbank?->name,
                'exams' => $plan->qbank?->exams->pluck('name')->all() ?? [],
                'duration' => $plan->durationLabel(),
                'duration_days' => $plan->duration_days,
                'price' => $plan->priceLabel(),
                'amount' => $plan->amountLabel(),
                'currency' => $plan->currency,
            ])
            ->groupBy(fn (array $plan): string => $plan['qbank'] ?? 'plan-'.$plan['id'])
            ->map(fn ($group): array => [
                'qbank' => $group->first()['qbank'],
                'exams' => $group->first()['exams'],
                'plans' => $group->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Twenty score buckets. The recorded candidates are used once the number of
     * candidates reaches the configured minimum, otherwise a clearly labelled
     * sample distribution is shown.
     *
     * @return array{buckets: list<array{start: int, end: int, count: int}>, is_sample: bool, candidates: int}
     */
    private function histogram(): array
    {
        $recorded = array_fill(0, self::BUCKETS, 0);
        $candidates = 0;
        foreach (ScoreDistribution::query()->get(['bucket_start', 'candidates']) as $row) {
            $index = intdiv($row->bucket_start, 5);
            if ($index >= 0 && $index < self::BUCKETS) {
                $recorded[$index] += $row->candidates;
                $candidates += $row->candidates;
            }
        }

        $isSample = $candidates < (int) config('landing.minimum_candidates');
        if ($isSample) {
            $sample = array_values((array) config('landing.sample_distribution'));
            $recorded = array_map(fn (int $index): int => (int) ($sample[$index] ?? 0), range(0, self::BUCKETS - 1));
        }

        $buckets = [];
        foreach ($recorded as $index => $count) {
            $buckets[] = ['start' => $index * 5, 'end' => $index * 5 + 5, 'count' => $count];
        }

        return ['buckets' => $buckets, 'is_sample' => $isSample, 'candidates' => array_sum($recorded)];
    }
}
