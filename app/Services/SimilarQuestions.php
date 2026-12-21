<?php

namespace App\Services;

use App\Models\Question;
use App\Models\User;
use App\Support\CurrentExam;
use Illuminate\Http\Request;

/**
 * "Practise similar MCQs" after an answer: MCQs of the same subject and the same list (main
 * bank or past papers) that share the most words of the editor's search term (the topic) and
 * the same system, the student's unanswered ones first. Scored in PHP over two short columns,
 * so no full-text index or ORDER BY RAND() is needed.
 */
class SimilarQuestions
{
    /** MCQs in a "similar" session. */
    public const LIMIT = 10;

    public function __construct(private readonly PracticeService $practice) {}

    /**
     * Ids of the MCQs most like $question that this student may see, best first.
     *
     * @return list<int>
     */
    public function ids(Request $request, User $user, Question $question, int $limit = self::LIMIT): array
    {
        $exam = CurrentExam::content($request);
        $past = $question->past_paper_id !== null;
        if ($question->exam_id !== $exam->id || ($past && ! CurrentExam::hasAccess($request))) {
            return [];
        }
        $source = $past ? PracticeService::SOURCE_PAST : PracticeService::SOURCE_MAIN;
        $demoOnly = ! $past && ! CurrentExam::hasAccess($request);
        $candidates = $this->practice->questions($exam->id, (int) $question->category_id, null, $source, $demoOnly)
            ->whereKeyNot($question->id)->limit(PracticeService::MAX_QUESTIONS * 3)
            ->get(['id', 'image_search', 'system']);
        if ($candidates->isEmpty()) {
            return [];
        }
        $answered = array_flip(array_map('intval', $this->practice->answeredQuestionIds($user)
            ->whereIn('practice_items.question_id', $candidates->pluck('id'))->pluck('question_id')->all()));
        $words = QuestionResources::searchWords($question->image_search);
        $system = mb_strtolower(trim((string) $question->system));

        $scored = $candidates->map(function (Question $candidate) use ($words, $system, $answered): array {
            $theirs = QuestionResources::searchWords($candidate->image_search);
            $score = 3 * count(array_intersect($words, $theirs));
            if ($system !== '' && mb_strtolower(trim((string) $candidate->system)) === $system) {
                $score += 2;
            }

            return ['id' => (int) $candidate->id, 'score' => $score, 'new' => isset($answered[(int) $candidate->id]) ? 0 : 1];
        })->all();
        // Best match first; on a tie, MCQs the student has not answered yet; then the oldest.
        usort($scored, fn (array $a, array $b): int => [$b['score'], $b['new'], $a['id']] <=> [$a['score'], $a['new'], $b['id']]);

        return array_slice(array_column($scored, 'id'), 0, $limit);
    }
}
