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
use App\Support\QuestionContent;
use App\Support\ResumePrompt;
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
            'exams' => $this->exams(),
            'plans' => $this->plans(),
            'histogram' => $this->histogram(),
            'stats' => $this->stats(),
            'showcase' => $this->showcase(),
            'appName' => (string) config('app.name'),
        ]);
    }

    /**
     * A real free-demo MCQ with a picture (ECG, X-ray, diagram) for the hero:
     * its first paragraph, the picture and the options, never the answer.
     *
     * @return array{exam: string, slug: string, subject: string|null, text: string, image: string|null, options: array<string, string>}|null
     */
    private function showcase(): ?array
    {
        $exams = Exam::where('is_active', true)->get(['id', 'content_exam_id', 'name', 'slug']);
        $byContent = $exams->keyBy(fn (Exam $exam): int => $exam->contentId());
        $question = Question::published()->where('is_demo', true)->whereIn('exam_id', $byContent->keys())
            ->where('body', 'like', '%![%')->with('category:id,name')->orderBy('id')->first(['id', 'exam_id', 'category_id', 'body', 'options']);
        $exam = $question === null ? null : $byContent->get($question->exam_id);
        if ($question === null || $exam === null) {
            return null;
        }
        $html = (string) QuestionContent::stemHtml($question->body);
        preg_match('/<img [^>]*src="([^"]+)"/', $html, $image);
        $first = trim(preg_split('/\n\s*\n/', trim((string) $question->body))[0] ?? '');
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) QuestionContent::html($first))) ?? '');

        return [
            'exam' => $exam->name,
            'slug' => $exam->slug,
            // Upload bookkeeping ("Unsorted") is hidden from students, as in QuestionLabels.vue.
            'subject' => str_starts_with((string) $question->category?->name, 'Unsorted') ? null : $question->category?->name,
            'text' => mb_strlen($text) > 240 ? rtrim(mb_substr($text, 0, 237)).'…' : $text,
            'image' => $image[1] ?? null,
            'options' => array_map('strval', (array) $question->options),
        ];
    }

    /**
     * Active exams in display order with their published question count.
     *
     * @return list<array{id: int, name: string, slug: string, description: string|null, code: string, question_count: int, subject_count: int, paper_count: int, subjects: list<string>}>
     */
    private function exams(): array
    {
        $exams = Exam::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'content_exam_id', 'name', 'slug', 'description', 'code']);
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
        ])->all();
    }

    /**
     * Real totals for the landing page: what a subscriber gets today.
     *
     * @return array{questions: int, papers: int, chapters: int, images: int}
     */
    private function stats(): array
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
    private function plans(): array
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
