<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\Qbank;
use App\Models\Question;
use Illuminate\Database\Eloquent\Builder;

/**
 * The free sample questions page of each exam (/mrcp-part-1/sample-questions, …), for the searches
 * "MRCP Part 1 sample questions" and "free MRCP questions": the exam's sample MCQs (marked "Free sample
 * question" by an admin, a set separate from the free demo since 2026-12-26), each with its answer,
 * explanation, key points and references in the page's first HTML. Until a Qbank has any sample MCQ
 * the page shows its free demo MCQs, as before, so the page never disappears.
 */
final class SampleQuestions
{
    /** The most MCQs on one page. */
    public const LIMIT = 50;

    /**
     * Built once per request and kept a few minutes (PublicCache).
     *
     * @return array<string, mixed>|null
     */
    public static function data(string $page): ?array
    {
        $key = 'sample-questions.'.$page;
        $attributes = request()->attributes;
        if (! $attributes->has($key)) {
            $attributes->set($key, PublicCache::remember('sample-questions:'.$page, fn (): ?array => self::build($page)));
        }

        return $attributes->get($key);
    }

    /**
     * The public sample MCQs of these exams: those marked "Free sample question" or, while there is
     * none, the free demo MCQs (shared with LandingController::sample()).
     *
     * @param  list<int>  $examIds
     * @return Builder<Question>
     */
    public static function pool(array $examIds): Builder
    {
        $flag = Question::published()->whereIn('exam_id', $examIds)->where('is_sample', true)->exists() ? 'is_sample' : 'is_demo';

        return Question::published()->whereIn('exam_id', $examIds)->where($flag, true);
    }

    /** @return array<string, mixed>|null */
    private static function build(string $page): ?array
    {
        $config = ExamPage::PAGES[$page] ?? null;
        $qbank = $config === null ? null : Qbank::where('slug', $config['qbank'])->where('is_active', true)->first(['id', 'name']);
        if ($config === null || $qbank === null) {
            return null;
        }
        $exams = Exam::where('qbank_id', $qbank->id)->where('is_active', true)->orderBy('sort_order')->orderBy('id')
            ->get(['id', 'content_exam_id', 'name', 'slug']);
        $exam = $exams->first();
        if ($exam === null) {
            return null;
        }
        $contentIds = $exams->map(fn (Exam $exam): int => $exam->contentId())->unique()->values()->all();
        $questions = self::pool($contentIds)
            ->whereNotNull('correct_option')->whereNotNull('explanation')
            ->with('category:id,name,sort_order')
            ->orderBy('id')->limit(self::LIMIT)
            ->get(['id', 'exam_id', 'category_id', 'body', 'options', 'correct_option', 'explanation', 'key_points', 'references'])
            ->filter(fn (Question $question): bool => isset(($question->options ?? [])[$question->correct_option]))
            // Grouped by subject in the students' order, the MCQs of a subject in a steady order.
            ->sortBy([fn (Question $a, Question $b): int => [(int) $a->category?->sort_order, (string) $a->category?->name] <=> [(int) $b->category?->sort_order, (string) $b->category?->name], ['id', 'asc']])
            ->values();
        if ($questions->isEmpty()) {
            return null;
        }

        $part = $config['part'];

        return [
            'page' => $page,
            'part' => $part,
            'name' => 'MRCP '.$part,
            'exam' => ['name' => $exam->name, 'slug' => $exam->slug],
            'questions' => $questions->map(fn (Question $question, int $index): array => [
                'number' => $index + 1,
                'subject' => self::subject($question->category?->name),
                'body_html' => QuestionContent::stemHtml($question->body),
                'options' => $question->options,
                'correct_option' => $question->correct_option,
                'explanation_html' => QuestionContent::explanationHtml($question->explanation),
                'key_points_html' => QuestionContent::html($question->key_points),
                'references' => QuestionContent::cleanReferences($question->references) ?? [],
            ])->all(),
            'subjects' => $questions->map(fn (Question $question): ?string => self::subject($question->category?->name))->filter()->unique()->values()->all(),
        ];
    }

    /** Upload bookkeeping ("Unsorted (PDF import)") is not a subject to show. */
    private static function subject(?string $name): ?string
    {
        return $name === null || str_starts_with($name, 'Unsorted') ? null : $name;
    }
}
