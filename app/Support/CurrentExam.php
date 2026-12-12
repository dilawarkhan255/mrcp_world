<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

/**
 * The exam a student has chosen in the sidebar, and the exam whose content is
 * shown for it. They differ for an exam that shares another exam's question
 * bank (an exam with a content exam set in Exams → Uses the question bank of). Sessions, bookmarks, reviews and
 * performance are stored against the content exam, so switching between two
 * exams of one Qbank keeps the same history.
 *
 * Resolved once per request.
 */
final class CurrentExam
{
    private const ATTRIBUTE = '_current_exam';

    private const ACCESS = '_current_exam_access';

    private const BOUGHT = '_current_exam_bought';

    /** The exam chosen in the sidebar, or the first active exam. */
    public static function selected(Request $request): Exam
    {
        return self::resolve($request)['selected'] ?? throw (new ModelNotFoundException)->setModel(Exam::class);
    }

    /** The exam that owns the subjects, papers and questions for the selection. */
    public static function content(Request $request): Exam
    {
        return self::resolve($request)['content'] ?? throw (new ModelNotFoundException)->setModel(Exam::class);
    }

    /** The content exam id, or null when no exam is active yet. */
    public static function contentId(Request $request): ?int
    {
        return self::resolve($request)['content']?->id;
    }

    /** Whether the signed-in user may open the full content of the selected exam's Qbank. */
    public static function hasAccess(Request $request): bool
    {
        // Cached on the request, so the layout, the sidebar and the page share one query.
        if (! $request->attributes->has(self::ACCESS)) {
            $selected = self::resolve($request)['selected'];
            $request->attributes->set(self::ACCESS, $selected !== null && app(SubscriptionService::class)->hasAccess($request->user(), $selected->qbank_id));
        }

        return (bool) $request->attributes->get(self::ACCESS);
    }

    /**
     * Page props: the content exam id with the name the student chose.
     *
     * @return array{id: int, name: string}
     */
    public static function props(Request $request): array
    {
        return ['id' => self::content($request)->id, 'name' => self::selected($request)->name];
    }

    /**
     * Select an exam for this session and remember it on the student's account, so the next
     * login (after logout or a closed browser) opens the same exam.
     */
    public static function choose(Request $request, int $examId): void
    {
        $request->session()->put('exam_id', $examId);
        $request->attributes->remove(self::ATTRIBUTE);
        $request->attributes->remove(self::ACCESS);
        $request->attributes->remove(self::BOUGHT);
        $user = $request->user();
        // An admin viewing the app as this student changes nothing on the account.
        if ($user !== null && (int) $user->last_exam_id !== $examId && ! Impersonation::active($request)) {
            $user->forceFill(['last_exam_id' => $examId])->saveQuietly();
        }
    }

    /** The exam the signed-in student last chose, or the exam of their latest practice session. */
    private static function lastUsed(Request $request): ?int
    {
        $user = $request->user();
        if ($user === null) {
            return null;
        }
        $examId = $user->last_exam_id
            ?? PracticeSession::where('user_id', $user->id)->latest('updated_at')->latest('id')->value('exam_id');
        if ($examId !== null) {
            $request->session()->put('exam_id', (int) $examId);
        }

        return $examId === null ? null : (int) $examId;
    }

    /**
     * The active exams the user may select. A student with a running subscription sees only the
     * exams of the Qbanks they bought (and exams outside every Qbank); buying another Qbank adds
     * its exams. Staff and students without a subscription see every active exam.
     *
     * @return Builder<Exam>
     */
    public static function available(Request $request): Builder
    {
        $exams = Exam::query()->where('exams.is_active', true);
        $qbanks = self::boughtQbanks($request);
        if ($qbanks !== null) {
            $exams->where(fn (Builder $q) => $q->whereNull('exams.qbank_id')->orWhereIn('exams.qbank_id', $qbanks));
        }

        return $exams;
    }

    /**
     * The Qbanks of the student's running subscriptions, or null when the exam list is not limited.
     *
     * @return list<int>|null
     */
    private static function boughtQbanks(Request $request): ?array
    {
        if (! $request->attributes->has(self::BOUGHT)) {
            $user = $request->user();
            $qbanks = $user === null || $user->isStaff() ? [] : Subscription::where('user_id', $user->id)->current()
                ->pluck('qbank_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
            $request->attributes->set(self::BOUGHT, $qbanks);
        }
        /** @var list<int> $qbanks */
        $qbanks = $request->attributes->get(self::BOUGHT);

        return $qbanks === [] ? null : $qbanks;
    }

    /**
     * Select the first active exam of a Qbank, as after buying it. Does nothing when it has none.
     */
    public static function chooseQbank(Request $request, int $qbankId): void
    {
        $examId = Exam::where('is_active', true)->where('qbank_id', $qbankId)->orderBy('sort_order')->orderBy('id')->value('id');
        if ($examId !== null) {
            self::choose($request, (int) $examId);
        }
    }

    /** @return array{selected: Exam|null, content: Exam|null} */
    private static function resolve(Request $request): array
    {
        /** @var array{selected: Exam|null, content: Exam|null}|null $cached */
        $cached = $request->attributes->get(self::ATTRIBUTE);
        if ($cached !== null) {
            return $cached;
        }
        // No exam chosen in this session (a new login, or the session expired): the exam the student
        // last worked in comes back; else straight to the first active exam (no lookup of a null id).
        $chosen = $request->session()->get('exam_id') ?? self::lastUsed($request);
        // An exam of a Qbank the student did not buy is not selectable: the first open exam comes instead.
        $selected = ($chosen ? self::available($request)->find($chosen) : null)
            ?? self::available($request)->orderBy('exams.sort_order')->orderBy('exams.id')->first();
        $content = $selected?->sharesContent() ? (Exam::find($selected->content_exam_id) ?? $selected) : $selected;
        $resolved = ['selected' => $selected, 'content' => $content];
        $request->attributes->set(self::ATTRIBUTE, $resolved);

        return $resolved;
    }
}
