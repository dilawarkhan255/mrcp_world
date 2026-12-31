<?php

namespace App\Services;

use App\Jobs\ImportQuestionsFromPdf;
use App\Models\Category;
use App\Models\Exam;
use App\Models\PracticeItem;
use App\Models\PracticeSession;
use App\Models\Qbank;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The full mock exam: Paper 1 and Paper 2 (config student.mocks.full_exam), two mock sessions whose
 * questions are chosen together from the subject blueprint of the exam's Qbank, so no MCQ repeats
 * between the papers. Paper 1 starts at once; Paper 2 waits (no start time, no deadline) until the
 * student starts it after Paper 1 is closed, so they can take a break between the papers.
 */
class MockExams
{
    public function __construct(private PracticeService $practice) {}

    public static function papers(): int
    {
        return max(1, (int) config('student.mocks.full_exam.papers', 2));
    }

    /** Published MCQs a full exam needs: every paper full. */
    public static function questionsNeeded(): int
    {
        return self::questionsPerPaper() * self::papers();
    }

    public static function questionsPerPaper(): int
    {
        return max(1, (int) config('student.mocks.full_exam.questions_per_paper', 100));
    }

    public static function minutesPerPaper(): int
    {
        return max(1, (int) config('student.mocks.full_exam.minutes_per_paper', 180));
    }

    /**
     * Questions per subject in the whole full exam, by category id, from the blueprint of the exam's
     * Qbank (subjects matched by name). Empty when the Qbank has no blueprint: the papers then follow
     * each subject's share of the bank.
     *
     * @return array<int, int>
     */
    public function quotas(Exam $exam): array
    {
        $slug = $exam->qbank_id === null ? null : Qbank::whereKey($exam->qbank_id)->value('slug');
        $blueprint = (array) config('student.mocks.full_exam.blueprints.'.$slug, []);
        if ($slug === null || $blueprint === []) {
            return [];
        }
        $wanted = [];
        foreach ($blueprint as $name => $count) {
            $wanted[ImportQuestionsFromPdf::subjectKey((string) $name)] = (int) $count;
        }
        $quotas = [];
        foreach (Category::where('exam_id', $exam->id)->get(['id', 'name']) as $category) {
            $key = ImportQuestionsFromPdf::subjectKey($category->name);
            if (isset($wanted[$key])) {
                $quotas[$category->id] = $wanted[$key];
                unset($wanted[$key]);
            }
        }
        // A blueprint subject the exam does not have keeps its weight, so the others are not scaled
        // up for it; spreadIds() fills its questions from the other subjects.
        foreach ($wanted as $count) {
            $quotas[-1 - count($quotas)] = $count;
        }

        return $quotas;
    }

    /** Choose both papers and start Paper 1. Returns Paper 1. */
    public function start(User $user, Exam $exam): PracticeSession
    {
        $papers = self::papers();
        $seconds = self::minutesPerPaper() * 60;
        $base = $this->practice->questions($exam->id);
        $ids = $this->practice->spreadIds($base, $user, self::questionsPerPaper() * $papers, $this->quotas($exam));
        // Both papers must be full (audit 2026-12-31): no full exam of fewer MCQs than the real one.
        if (count($ids) < self::questionsNeeded()) {
            throw ValidationException::withMessages(['count' => 'There are not enough published questions for a full exam yet: it needs '.self::questionsNeeded().'.']);
        }

        // Grouped by subject (spreadIds() shuffled them within it), then dealt out in turn, so every
        // paper gets about the same share of each subject; each paper is then shuffled.
        $subjects = Question::whereIn('id', $ids)->pluck('category_id', 'id');
        usort($ids, fn (int $a, int $b): int => (int) ($subjects[$a] ?? 0) <=> (int) ($subjects[$b] ?? 0));
        $split = array_fill(1, $papers, []);
        foreach ($ids as $index => $id) {
            $split[$index % $papers + 1][] = $id;
        }

        return DB::transaction(function () use ($user, $exam, $split, $seconds) {
            $first = null;
            foreach ($split as $paper => $paperIds) {
                shuffle($paperIds);
                $session = $this->practice->store($user, $exam, $this->practice->questionsInOrder($paperIds), [
                    'category_id' => null, 'past_paper_id' => null, 'source' => null,
                    'mode' => PracticeSession::MODE_MOCK, 'duration_seconds' => $seconds,
                    'full_exam_id' => $first?->id, 'paper' => $paper,
                ]);
                if ($first === null) {
                    $session->update(['full_exam_id' => $session->id]);
                    $first = $session;
                } else {
                    $session->update(['started_at' => null, 'expires_at' => null]);
                }
            }

            return $first;
        }, 3);
    }

    /**
     * The papers of the full exam a session belongs to, in order; expired papers are closed first.
     *
     * @return list<PracticeSession>
     */
    public function sessions(PracticeSession $session): array
    {
        $papers = PracticeSession::where('full_exam_id', $session->full_exam_id)->where('user_id', $session->user_id)
            ->where('mode', PracticeSession::MODE_MOCK)->orderBy('paper')->get();
        foreach ($papers as $paper) {
            if ($paper->completed_at === null && $paper->isExpired()) {
                $this->practice->close($paper);
                $paper->refresh();
            }
        }

        return $papers->values()->all();
    }

    /** Start the timer of a waiting paper, once every paper before it is closed. */
    public function startPaper(PracticeSession $paper): void
    {
        foreach ($this->sessions($paper) as $other) {
            if ($other->paper < $paper->paper && $other->completed_at === null) {
                throw ValidationException::withMessages(['paper' => 'Finish Paper '.$other->paper.' first.']);
            }
        }
        DB::transaction(function () use ($paper) {
            $locked = PracticeSession::whereKey($paper->id)->lockForUpdate()->firstOrFail();
            if ($locked->started_at === null) {
                $now = now();
                $locked->update(['started_at' => $now, 'expires_at' => $now->copy()->addSeconds((int) $locked->duration_seconds)]);
            }
        }, 3);
    }

    /**
     * Scores of the full exam. Only closed papers count, so a running paper never reveals anything.
     * A percentage of the questions, not an official MRCP(UK) score or pass mark.
     *
     * @return array{papers: list<array<string, mixed>>, finished: bool, total: int, correct: int, percent: int|null, minutes: int, subjects: list<array{name: string, total: int, correct: int, percent: int}>, wrong_ids: list<int>}
     */
    public function result(PracticeSession $session): array
    {
        $papers = $this->sessions($session);
        $closed = array_values(array_filter($papers, fn (PracticeSession $paper): bool => $paper->completed_at !== null && $paper->started_at !== null));
        $items = PracticeItem::whereIn('practice_session_id', array_map(fn (PracticeSession $paper): int => $paper->id, $closed))
            ->get(['practice_session_id', 'question_id', 'is_correct', 'answered_at', 'snapshot']);

        $subjects = [];
        $wrong = [];
        foreach ($items as $item) {
            $name = (string) ($item->snapshot['labels']['subject'] ?? '') ?: 'Other';
            $subjects[$name] ??= ['name' => $name, 'total' => 0, 'correct' => 0, 'percent' => 0];
            $subjects[$name]['total']++;
            if ($item->answered_at !== null && $item->is_correct) {
                $subjects[$name]['correct']++;
            } elseif ($item->answered_at !== null && $item->question_id !== null) {
                $wrong[] = (int) $item->question_id;
            }
        }
        foreach ($subjects as $name => $subject) {
            $subjects[$name]['percent'] = (int) round($subject['correct'] / $subject['total'] * 100);
        }
        ksort($subjects, SORT_NATURAL | SORT_FLAG_CASE);

        $total = 0;
        $correct = 0;
        $minutes = 0;
        $rows = [];
        foreach ($papers as $paper) {
            $isClosed = $paper->completed_at !== null && $paper->started_at !== null;
            $used = $this->minutesUsed($paper);
            if ($isClosed) {
                $total += $paper->total_questions;
                $correct += $paper->correct_count;
                $minutes += $used ?? 0;
            }
            $rows[] = [
                'id' => $paper->id,
                'paper' => (int) $paper->paper,
                'status' => $isClosed ? 'closed' : ($paper->started_at === null ? 'waiting' : 'running'),
                'total_questions' => $paper->total_questions,
                'answered_count' => $paper->answered_count,
                'correct_count' => $isClosed ? $paper->correct_count : null,
                'percent' => $isClosed && $paper->total_questions > 0 ? (int) round($paper->correct_count / $paper->total_questions * 100) : null,
                'minutes_used' => $used,
                'minutes_allowed' => intdiv((int) $paper->duration_seconds, 60),
            ];
        }

        return [
            'papers' => $rows,
            'finished' => count($closed) === count($papers),
            'total' => $total,
            'correct' => $correct,
            'percent' => $total > 0 ? (int) round($correct / $total * 100) : null,
            'minutes' => $minutes,
            'subjects' => array_values($subjects),
            'wrong_ids' => array_values(array_unique($wrong)),
        ];
    }

    /** Minutes the student used on a paper (capped at the time allowed); null before it starts. */
    private function minutesUsed(PracticeSession $paper): ?int
    {
        if ($paper->started_at === null) {
            return null;
        }
        $end = $paper->completed_at ?? now();
        $seconds = max(0, (int) $paper->started_at->diffInSeconds($end));
        if ($paper->duration_seconds !== null) {
            $seconds = min($seconds, (int) $paper->duration_seconds);
        }

        return intdiv($seconds, 60);
    }
}
