<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\User;
use App\Services\PracticeService;
use Illuminate\Http\Request;

/**
 * After a login (also the automatic one from "Remember me") or when a signed-in
 * student opens the site again, the student app asks once whether to continue
 * the unfinished practice session or start a new one.
 */
final class ResumePrompt
{
    public const KEY = 'resume_prompt';

    /** Ask at the next page of the student app. Staff are never asked. */
    public static function mark(?User $user): void
    {
        if ($user !== null && ! $user->isStaff()) {
            session()->put(self::KEY, true);
        }
    }

    /**
     * The session to offer, once: the mark is used up by the first page that reads it.
     *
     * @return array{id: int, title: string, exam: string|null, answered: int, total: int, href: string, new_href: string}|null
     */
    public static function props(Request $request): ?array
    {
        $user = $request->user();
        if ($user === null || ! $request->session()->pull(self::KEY, false) || $user->isStaff() || Impersonation::active($request)) {
            return null;
        }
        $practice = app(PracticeService::class);
        $session = $practice->latestUnfinished($user);
        if ($session === null) {
            return null;
        }
        $past = $session->past_paper_id !== null || $session->source === PracticeService::SOURCE_PAST;

        return [
            'id' => $session->id,
            'title' => $practice->sessionTitle($session),
            'exam' => Exam::whereKey($session->exam_id)->value('name'),
            'answered' => (int) $session->answered_count,
            'total' => (int) $session->total_questions,
            'href' => route('practice.show', $session, absolute: false),
            'new_href' => $past ? '/questions/past-papers' : '/questions/bank',
        ];
    }
}
