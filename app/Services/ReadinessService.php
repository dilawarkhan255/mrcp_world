<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Question;
use Illuminate\Support\Facades\DB;

/**
 * Exam readiness: one score from 0 to 100 that says how much of the exam's bank the student
 * has covered, and how well. Each subject scores its accuracy times its coverage (a subject
 * counts fully once COVERAGE_TARGET of its MCQs, or all of a smaller one, have been answered);
 * subjects weigh by their share of the bank's MCQs. It is a guide, not a prediction of a result.
 */
class ReadinessService
{
    /** Answers before a score is shown. */
    public const MIN_ANSWERS = 20;

    /** Different MCQs a subject needs for its score to count fully. */
    public const COVERAGE_TARGET = 40;

    /**
     * @return array{ready: bool, score: int|null, band: string|null, answered: int, needed: int, subjects: list<array{id: int, name: string, slug: string, total: int, answered: int, accuracy: int|null, score: int}>}
     */
    public function forStudent(int $userId, int $examId): array
    {
        $totals = Question::published()->where('exam_id', $examId)->whereNotNull('category_id')
            ->groupBy('category_id')->selectRaw('category_id, COUNT(*) AS total')->pluck('total', 'category_id');
        $categories = Category::whereIn('id', $totals->keys())->where('name', 'not like', 'Unsorted%')
            ->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']);

        $mine = DB::table('practice_items as pi')
            ->join('practice_sessions as ps', 'ps.id', '=', 'pi.practice_session_id')
            ->join('questions as q', 'q.id', '=', 'pi.question_id')
            ->where('ps.user_id', $userId)->where('ps.exam_id', $examId)
            ->whereNotNull('q.category_id')
            // First answer to each MCQ only: answering again after seeing the answer is not readiness.
            ->whereIn('pi.id', PerformanceService::firstAnswerIds($userId, $examId))
            ->groupBy('q.category_id')
            ->selectRaw('q.category_id AS category_id, COUNT(*) AS answers, COALESCE(SUM(CASE WHEN pi.is_correct = 1 THEN 1 ELSE 0 END), 0) AS correct, COUNT(DISTINCT pi.question_id) AS different')
            ->get()->keyBy('category_id');

        $bank = (int) $categories->sum(fn (Category $category): int => (int) $totals[$category->id]);
        $answered = 0;
        $weighted = 0.0;
        $subjects = [];
        foreach ($categories as $category) {
            $total = (int) $totals[$category->id];
            $row = $mine->get($category->id);
            $answers = (int) ($row->answers ?? 0);
            $accuracy = $answers > 0 ? (int) ($row->correct ?? 0) / $answers : null;
            $coverage = min(1.0, (int) ($row->different ?? 0) / max(1, min($total, self::COVERAGE_TARGET)));
            $score = ($accuracy ?? 0) * $coverage;
            $answered += $answers;
            $weighted += $bank > 0 ? $score * $total / $bank : 0;
            $subjects[] = [
                'id' => $category->id, 'name' => $category->name, 'slug' => (string) $category->slug, 'total' => $total,
                'answered' => (int) ($row->different ?? 0),
                'accuracy' => $accuracy === null ? null : (int) round($accuracy * 100),
                'score' => (int) round($score * 100),
            ];
        }

        $ready = $answered >= self::MIN_ANSWERS && $bank > 0;
        $value = $ready ? (int) round($weighted * 100) : null;

        return [
            'ready' => $ready,
            'score' => $value,
            'band' => $value === null ? null : self::band($value),
            'answered' => $answered,
            'needed' => self::MIN_ANSWERS,
            // Weakest first: the subjects to work on next.
            'subjects' => collect($subjects)->sortBy([['score', 'asc'], ['total', 'desc']])->values()->all(),
        ];
    }

    public static function band(int $score): string
    {
        return match (true) {
            $score >= 75 => 'Exam ready',
            $score >= 60 => 'Nearly there',
            $score >= 40 => 'Building up',
            default => 'Getting started',
        };
    }
}
