<?php

namespace App\Support;

use App\Http\Controllers\LandingController;
use App\Models\AtlasImage;
use App\Models\Category;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Plan;
use App\Models\Qbank;
use App\Models\Question;
use App\Models\TextbookChapter;
use Illuminate\Support\Carbon;

/**
 * The public pages for one exam (/mrcp-part-1, /mrcp-part-2), so each exam's searches
 * ("mrcp part 1 questions") have their own page instead of all landing on the home page.
 * Every figure, subject, price and answer comes from the database: nothing is invented.
 */
final class ExamPage
{
    /** Page address => the Qbank it describes and the exam part's name. */
    public const PAGES = [
        'mrcp-part-1' => ['qbank' => 'qbank-1', 'part' => 'Part 1'],
        'mrcp-part-2' => ['qbank' => 'qbank-2', 'part' => 'Part 2'],
    ];

    /**
     * Which public pages of each exam exist now (the footer and page links hide the others,
     * so no link leads to a 404): the exam page, its sample questions and its MCQ of the day.
     *
     * @return array<string, array{page: bool, demo: bool, samples: bool, daily: bool}>
     */
    public static function links(): array
    {
        // Per UK day, like the MCQ of the day; flushed with every content change.
        return PublicCache::remember('exam-page-links:'.Carbon::now('Europe/London')->toDateString(), function (): array {
            $links = [];
            foreach (array_keys(self::PAGES) as $page) {
                $links[$page] = [
                    'page' => self::data($page) !== null,
                    'demo' => (int) (self::data($page)['demo'] ?? 0) > 0,
                    'samples' => SampleQuestions::data($page) !== null,
                    'daily' => McqOfTheDay::data($page) !== null,
                ];
            }

            return $links;
        });
    }

    /** The page address for an exam's Qbank, or null when it has none. */
    public static function urlFor(?string $qbankSlug): ?string
    {
        foreach (self::PAGES as $page => $config) {
            if ($config['qbank'] === $qbankSlug) {
                return '/'.$page;
            }
        }

        return null;
    }

    /**
     * Built once per request: the page, its SEO tags and its server HTML all read it.
     *
     * @return array<string, mixed>|null
     */
    public static function data(string $page): ?array
    {
        $key = 'exam-page.'.$page;
        $attributes = request()->attributes;
        if (! $attributes->has($key)) {
            // Kept a few minutes between visitors too (PublicCache, flushed on content changes).
            $attributes->set($key, PublicCache::remember('exam-page:'.$page, fn (): ?array => self::build($page)));
        }

        return $attributes->get($key);
    }

    /** @return array<string, mixed>|null */
    private static function build(string $page): ?array
    {
        $config = self::PAGES[$page] ?? null;
        $qbank = $config === null ? null : Qbank::where('slug', $config['qbank'])->where('is_active', true)->first();
        if ($config === null || $qbank === null) {
            return null;
        }
        $exams = Exam::where('qbank_id', $qbank->id)->where('is_active', true)->orderBy('sort_order')->orderBy('id')
            ->get(['id', 'content_exam_id', 'name', 'slug']);
        $exam = $exams->first();
        if ($exam === null) {
            return null;
        }
        $contentIds = $exams->map(fn (Exam $exam): int => $exam->contentId())->unique()->values();

        // Subjects students can open, with their published MCQs, in the students' order.
        $counts = Question::published()->whereIn('exam_id', $contentIds)->whereNotNull('category_id')
            ->groupBy('category_id')->selectRaw('category_id, COUNT(*) AS total')->pluck('total', 'category_id');
        // Only subjects with a main-bank MCQ: one holding a past paper's MCQs alone is not a subject of the bank.
        $subjects = Category::whereIn('id', $counts->keys())->where('name', 'not like', 'Unsorted%')
            ->whereHas('questions', fn ($query) => $query->published()->whereNull('past_paper_id'))
            ->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])
            ->map(fn (Category $category): array => ['name' => $category->name, 'questions' => (int) $counts[$category->id]])
            ->values()->all();

        $stats = [
            'questions' => Question::published()->whereIn('exam_id', $contentIds)->count(),
            'papers' => PastPaper::listed()->whereIn('exam_id', $contentIds)->count(),
            'paper_questions' => array_sum(PastPaper::questionCounts($contentIds)),
            'subjects' => count($subjects),
            'chapters' => TextbookChapter::published()->whereIn('exam_id', $contentIds)->count(),
            'images' => AtlasImage::published()->where(fn ($query) => $query->whereNull('qbank_id')->orWhere('qbank_id', $qbank->id))->count(),
        ];
        $demo = Question::published()->whereIn('exam_id', $contentIds)->where('is_demo', true)->count();
        $plans = Plan::where('is_active', true)->where('qbank_id', $qbank->id)->orderBy('duration_days')->get()
            ->map(fn (Plan $plan): array => ['duration' => $plan->durationLabel(), 'price' => $plan->priceLabel()])->values()->all();

        $part = $config['part'];
        $other = collect(self::PAGES)->except($page)->keys()->first();

        return [
            'page' => $page,
            'part' => $part,
            'name' => 'MRCP '.$part,
            'exam' => ['name' => $exam->name, 'slug' => $exam->slug],
            'qbank' => $qbank->name,
            'stats' => $stats,
            'demo' => $demo,
            'subjects' => $subjects,
            'plans' => $plans,
            'faq' => self::faq($part, $stats, $demo, $plans),
            'sample' => app(LandingController::class)->sample($qbank->id),
            'other' => $other === null ? null : ['url' => '/'.$other, 'name' => 'MRCP '.self::PAGES[$other]['part']],
        ];
    }

    /**
     * Questions people search for, answered from the real data only.
     *
     * @param  array{questions: int, papers: int, paper_questions: int, subjects: int, chapters: int, images: int}  $stats
     * @param  list<array{duration: string, price: string}>  $plans
     * @return list<array{q: string, a: string}>
     */
    private static function faq(string $part, array $stats, int $demo, array $plans): array
    {
        $number = fn (int $value): string => number_format($value);
        $faq = [];
        if ($stats['questions'] > 0) {
            $faq[] = ['q' => "How many MRCP {$part} questions are there?", 'a' => $number($stats['questions'])." exam-style MCQs with full explanations, across {$stats['subjects']} subjects"
                .($stats['papers'] > 0 ? ', including '.$number($stats['papers']).' past paper sets' : '').'.'];
        }
        // The official format (thefederation.uk, read 2026-12-26), the same for Part 1 and Part 2.
        $faq[] = ['q' => "What is the MRCP {$part} exam format?", 'a' => 'Two papers of 100 best-of-five MCQs, three hours each. Our full mock exam is built the same way, with the official subject mix.'];
        if ($demo > 0) {
            $faq[] = ['q' => "Can I try MRCP {$part} questions for free?", 'a' => "Yes. The free demo has {$demo} questions with answers and explanations, and you do not need an account."];
        }
        if ($plans !== []) {
            $prices = collect($plans)->map(fn (array $plan): string => $plan['duration'].' for '.$plan['price'])->join(', ', ' or ');
            $faq[] = ['q' => "How much does the MRCP {$part} question bank cost?", 'a' => ucfirst($prices).'. You pay once; there is no automatic renewal.'];
        }

        return $faq;
    }
}
