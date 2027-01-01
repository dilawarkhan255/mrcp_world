<?php

namespace App\Support;

use App\Models\Question;

/**
 * Published MCQs whose correct option is clearly longer than every other option: a cue
 * exam-wise students use to guess (2027-01-01: 47% of live MCQs had the longest option
 * correct, against about 20% by chance). Read only; the options are for a doctor to rewrite.
 */
final class LongAnswerCue
{
    /**
     * @return list<array{id: int, exam: string, subject: string, code: string, correct: string, correct_length: int, longest_other: int, ratio: float, stem: string}>
     *                                                                                                                                                                 sorted by ratio, the clearest cue first
     */
    public static function find(?int $examId = null, float $ratio = 1.5): array
    {
        $rows = [];
        Question::published()
            ->when($examId !== null, fn ($query) => $query->where('exam_id', $examId))
            ->with(['exam:id,name', 'category:id,name'])
            ->select(['id', 'exam_id', 'category_id', 'code', 'body', 'options', 'correct_option'])
            ->chunkById(1000, function ($questions) use (&$rows, $ratio): void {
                foreach ($questions as $question) {
                    $lengths = array_map(fn ($text): int => mb_strlen(trim((string) $text)), (array) $question->options);
                    if (count($lengths) < 3 || ! isset($lengths[$question->correct_option])) {
                        continue;
                    }
                    $correct = $lengths[$question->correct_option];
                    unset($lengths[$question->correct_option]);
                    $other = max(1, max($lengths));
                    if ($correct < $ratio * $other) {
                        continue;
                    }
                    $rows[] = [
                        'id' => (int) $question->id,
                        'exam' => (string) $question->exam?->name,
                        'subject' => (string) $question->category?->name,
                        'code' => (string) $question->code,
                        'correct' => (string) $question->correct_option,
                        'correct_length' => $correct,
                        'longest_other' => $other,
                        'ratio' => round($correct / $other, 2),
                        'stem' => mb_substr(trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $question->body))), 0, 160),
                    ];
                }
            });
        usort($rows, fn (array $a, array $b): int => $b['ratio'] <=> $a['ratio'] ?: $a['id'] <=> $b['id']);

        return $rows;
    }
}
