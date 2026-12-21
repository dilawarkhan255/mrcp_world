<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\User;
use App\Support\QuestionContent;
use Illuminate\Support\Facades\DB;

/**
 * The Mistake Coach (/coach): the student's wrong answers of the last DAYS days in this exam,
 * grouped by subject and by topic (the editor's search term), MCQs got wrong more than once, and
 * the latest mistakes to open again. Worked out with fixed rules; the AI advice
 * (AiTutor::mistakeCoach) gets only these numbers and names, never the student's details.
 * Mock answers are left out (their answers stay hidden while a mock runs; mocks have their own review).
 */
class MistakeCoach
{
    public const DAYS = 14;

    /** Rows read at most (the latest answers). */
    private const MAX_ROWS = 3000;

    /**
     * @return array{days: int, answered: int, wrong: int, accuracy: int|null, repeated: int,
     *     subjects: list<array{name: string, answered: int, wrong: int, accuracy: int}>,
     *     topics: list<array{topic: string, wrong: int}>,
     *     recent: list<array{session_id: int, position: int, subject: string, topic: string|null, answered_at: string}>}
     */
    public function summary(User $user, Exam $exam): array
    {
        $rows = DB::table('practice_items')
            ->join('practice_sessions', 'practice_sessions.id', '=', 'practice_items.practice_session_id')
            ->leftJoin('questions', 'questions.id', '=', 'practice_items.question_id')
            ->leftJoin('categories', 'categories.id', '=', 'questions.category_id')
            ->where('practice_sessions.user_id', $user->id)
            ->where('practice_sessions.exam_id', $exam->id)
            ->where('practice_sessions.mode', '!=', PracticeSession::MODE_MOCK)
            ->whereNotNull('practice_items.selected_option')
            ->where('practice_items.answered_at', '>=', now()->subDays(self::DAYS))
            ->orderByDesc('practice_items.answered_at')->orderByDesc('practice_items.id')
            ->limit(self::MAX_ROWS)
            ->get([
                'practice_items.question_id', 'practice_items.is_correct', 'practice_items.position', 'practice_items.answered_at',
                'practice_items.practice_session_id', 'categories.name as subject', 'questions.image_search',
            ]);

        $subjects = [];
        $topics = [];
        $wrongTimes = [];
        $recent = [];
        $wrong = 0;
        foreach ($rows as $row) {
            $name = (string) ($row->subject ?? '');
            $name = $name === '' || strcasecmp($name, 'Unsorted') === 0 ? 'Other' : $name;
            $subjects[$name] ??= ['name' => $name, 'answered' => 0, 'wrong' => 0];
            $subjects[$name]['answered']++;
            if ((bool) $row->is_correct) {
                continue;
            }
            $wrong++;
            $subjects[$name]['wrong']++;
            $topic = QuestionContent::cleanSearchTerm($row->image_search);
            if ($topic !== null && $topic !== '') {
                $key = mb_strtolower($topic);
                $topics[$key] ??= ['topic' => $topic, 'wrong' => 0];
                $topics[$key]['wrong']++;
            }
            if ($row->question_id !== null) {
                $wrongTimes[(int) $row->question_id] = ($wrongTimes[(int) $row->question_id] ?? 0) + 1;
            }
            if (count($recent) < 6) {
                $recent[] = [
                    'session_id' => (int) $row->practice_session_id, 'position' => (int) $row->position,
                    'subject' => $name, 'topic' => $topic ?: null, 'answered_at' => (string) $row->answered_at,
                ];
            }
        }

        $subjects = array_values(array_filter($subjects, fn (array $subject): bool => $subject['wrong'] > 0));
        $subjects = array_map(fn (array $subject): array => $subject + ['accuracy' => (int) round(100 * ($subject['answered'] - $subject['wrong']) / $subject['answered'])], $subjects);
        usort($subjects, fn (array $a, array $b): int => [$b['wrong'], $a['accuracy']] <=> [$a['wrong'], $b['accuracy']]);
        $topics = array_values($topics);
        usort($topics, fn (array $a, array $b): int => [$b['wrong'], $a['topic']] <=> [$a['wrong'], $b['topic']]);

        return [
            'days' => self::DAYS,
            'answered' => $rows->count(),
            'wrong' => $wrong,
            'accuracy' => $rows->isEmpty() ? null : (int) round(100 * ($rows->count() - $wrong) / $rows->count()),
            'repeated' => count(array_filter($wrongTimes, fn (int $times): bool => $times > 1)),
            'subjects' => array_slice($subjects, 0, 8),
            'topics' => array_slice($topics, 0, 10),
            'recent' => $recent,
        ];
    }
}
