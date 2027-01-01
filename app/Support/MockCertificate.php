<?php

namespace App\Support;

use App\Models\PracticeSession;
use App\Services\MockExams;

/**
 * The certificate of a mock taken in strict exam mode and closed without failing (2027-01-01):
 * a single mock of at least `student.mocks.certificate_min_questions` MCQs, or a whole full exam
 * (both papers, anchored on Paper 1). Its number carries an HMAC, so only a real certificate
 * verifies at /certificates/{code}. A practice result, never an MRCP(UK) score or qualification.
 */
final class MockCertificate
{
    /** The session a certificate belongs to: Paper 1 for a full exam, else the mock itself. */
    public static function anchor(PracticeSession $session): PracticeSession
    {
        if ($session->full_exam_id !== null && $session->full_exam_id !== $session->id) {
            return PracticeSession::findOrFail($session->full_exam_id);
        }

        return $session;
    }

    /** @return list<PracticeSession> the sessions the certificate covers, in paper order */
    private static function papers(PracticeSession $anchor): array
    {
        if ($anchor->full_exam_id === null) {
            return [$anchor];
        }

        return PracticeSession::where('full_exam_id', $anchor->id)->where('user_id', $anchor->user_id)->orderBy('paper')->get()->all();
    }

    public static function eligible(PracticeSession $session): bool
    {
        $anchor = self::anchor($session);
        if ($anchor->mode !== PracticeSession::MODE_MOCK) {
            return false;
        }
        $papers = self::papers($anchor);
        foreach ($papers as $paper) {
            if (! $paper->strict || $paper->failed_at !== null || $paper->started_at === null || $paper->completed_at === null) {
                return false;
            }
        }
        $answered = array_sum(array_map(fn (PracticeSession $paper): int => (int) $paper->answered_count, $papers));
        if ($answered === 0) {
            return false;
        }

        return $anchor->full_exam_id !== null || $anchor->total_questions >= (int) config('student.mocks.certificate_min_questions', 20);
    }

    /** Download link for the student, or null when the mock earns no certificate. */
    public static function urlFor(PracticeSession $session): ?string
    {
        return self::eligible($session) ? route('mocks.certificate', self::anchor($session)) : null;
    }

    public static function code(PracticeSession $anchor): string
    {
        return 'MW-'.$anchor->id.'-'.strtoupper(substr(hash_hmac('sha256', 'mock-certificate:'.$anchor->id, (string) config('app.key')), 0, 10));
    }

    /** The certificate's session for a number, only when the number is genuine and still valid. */
    public static function find(string $code): ?PracticeSession
    {
        if (preg_match('/^MW-(\d{1,12})-([A-F0-9]{10})$/', strtoupper(trim($code)), $match) !== 1) {
            return null;
        }
        $session = PracticeSession::find((int) $match[1]);
        if ($session === null || ! hash_equals(self::code($session), 'MW-'.$match[1].'-'.$match[2]) || ! self::eligible($session)) {
            return null;
        }

        return $session;
    }

    /**
     * What the certificate says.
     *
     * @return array{name: string, exam: string, kind: string, questions: int, correct: int, percent: int, minutes: int, completed_at: string, code: string, verify_url: string}
     */
    public static function data(PracticeSession $anchor): array
    {
        $anchor->loadMissing(['user:id,name', 'exam:id,name']);
        $papers = self::papers($anchor);
        $questions = array_sum(array_map(fn (PracticeSession $paper): int => (int) $paper->total_questions, $papers));
        $correct = array_sum(array_map(fn (PracticeSession $paper): int => (int) $paper->correct_count, $papers));
        $minutes = 0;
        foreach ($papers as $paper) {
            $seconds = max(0, (int) $paper->started_at?->diffInSeconds($paper->completed_at ?? now()));
            $minutes += intdiv($paper->duration_seconds !== null ? min($seconds, (int) $paper->duration_seconds) : $seconds, 60);
        }
        $last = max(array_map(fn (PracticeSession $paper): int => (int) $paper->completed_at?->getTimestamp(), $papers));
        $code = self::code($anchor);

        return [
            'name' => (string) $anchor->user?->name,
            'exam' => (string) $anchor->exam?->name,
            'kind' => $anchor->full_exam_id !== null
                ? 'Full exam: Paper 1 and Paper 2 ('.MockExams::questionsPerPaper().' MCQs each)'
                : 'Timed mock exam ('.$questions.' MCQs)',
            'questions' => $questions,
            'correct' => $correct,
            'percent' => $questions > 0 ? (int) round($correct / $questions * 100) : 0,
            'minutes' => $minutes,
            'completed_at' => now()->setTimestamp($last)->timezone('Europe/London')->format('j F Y'),
            'code' => $code,
            'verify_url' => route('certificates.verify', $code),
        ];
    }
}
