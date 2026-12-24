<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\Qbank;
use App\Models\Question;
use Illuminate\Support\Carbon;

/**
 * One free MCQ a day per exam part (/mrcp-part-1/mcq-of-the-day, owner's choice 2026-12-24: from the
 * whole main bank, not only the free demo). The day is the UK date; every MCQ of the bank comes
 * once before any comes again (a step through the list that shares no factor with its length).
 * Answer, explanation, key points and references are in the page, like the sample questions.
 */
final class McqOfTheDay
{
    /** Day 0 of the cycle. */
    private const START = '2026-12-24';

    /**
     * @return array<string, mixed>|null
     */
    public static function data(string $page, ?Carbon $day = null): ?array
    {
        $date = ($day ?? Carbon::now('Europe/London'))->toDateString();
        $key = 'mcq-of-the-day.'.$page.'.'.$date;
        $attributes = request()->attributes;
        if (! $attributes->has($key)) {
            $attributes->set($key, PublicCache::remember('mcq-of-the-day:'.$page.':'.$date, fn (): ?array => self::build($page, $date)));
        }

        return $attributes->get($key);
    }

    /** @return array<string, mixed>|null */
    private static function build(string $page, string $date): ?array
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
        $eligible = Question::published()->whereNull('past_paper_id')
            ->whereIn('exam_id', $exams->map(fn (Exam $exam): int => $exam->contentId())->unique()->values())
            ->whereNotNull('correct_option')->whereNotNull('explanation')->where('explanation', '!=', '');
        $ids = (clone $eligible)->orderBy('id')->pluck('id')->all();
        $count = count($ids);
        if ($count === 0) {
            return null;
        }
        $dayNumber = max(0, (int) Carbon::parse(self::START)->diffInDays(Carbon::parse($date)));
        $question = Question::with('category:id,name')
            ->find($ids[($dayNumber * self::step($count)) % $count], ['id', 'exam_id', 'category_id', 'body', 'options', 'correct_option', 'explanation', 'key_points', 'references']);
        if ($question === null || ! isset(($question->options ?? [])[$question->correct_option])) {
            return null;
        }
        $category = $question->category?->name;

        return [
            'page' => $page,
            'part' => $config['part'],
            'name' => 'MRCP '.$config['part'],
            'date' => $date,
            'exam' => ['name' => $exam->name, 'slug' => $exam->slug],
            'question' => [
                'number' => 1,
                'subject' => $category === null || str_starts_with($category, 'Unsorted') ? null : $category,
                'body_html' => QuestionContent::stemHtml($question->body),
                'options' => $question->options,
                'correct_option' => $question->correct_option,
                'explanation_html' => QuestionContent::explanationHtml($question->explanation),
                'key_points_html' => QuestionContent::html($question->key_points),
                'references' => QuestionContent::cleanReferences($question->references) ?? [],
            ],
            'total' => $count,
        ];
    }

    /** A step that shares no factor with $count, so the cycle visits every MCQ once. */
    private static function step(int $count): int
    {
        $step = 7919 % max(1, $count) ?: 1;
        while (self::gcd($step, $count) !== 1) {
            $step++;
        }

        return $step;
    }

    private static function gcd(int $a, int $b): int
    {
        return $b === 0 ? $a : self::gcd($b, $a % $b);
    }
}
