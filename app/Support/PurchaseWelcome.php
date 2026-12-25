<?php

namespace App\Support;

use App\Models\AtlasImage;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Question;
use App\Models\Subscription;
use App\Models\TextbookChapter;
use Illuminate\Http\Request;

/**
 * The welcome a student sees once after paying (flash "welcome", shown by
 * components/PurchaseWelcome.vue): the Qbank bought, until when, and the
 * real totals of what it holds.
 */
final class PurchaseWelcome
{
    /** Session key: the welcome waits here until the student can see the app (email confirmed). */
    public const SESSION_KEY = 'purchase_welcome';

    /** Keep the welcome for the first app page the student sees, even after confirming the email first. */
    public static function remember(Subscription $subscription): void
    {
        session()->put(self::SESSION_KEY, self::props($subscription));
    }

    /**
     * The welcome to show now, once: only to a student who can open the app (email confirmed),
     * so a new student who must confirm the email first still sees it afterwards.
     *
     * @return array<string, mixed>|null
     */
    public static function take(Request $request): ?array
    {
        if ($request->user() === null || ! $request->user()->hasVerifiedEmail()) {
            return null;
        }
        $welcome = $request->session()->pull(self::SESSION_KEY);

        return is_array($welcome) ? $welcome : null;
    }

    /** @return array{qbank: string, plan: string|null, ends_at: string|null, stats: array{questions: int, papers: int, sets: int, chapters: int, images: int}} */
    public static function props(Subscription $subscription): array
    {
        $qbank = $subscription->qbank;
        $exams = $qbank === null ? collect() : $qbank->exams()->where('is_active', true)->get(['id', 'content_exam_id'])
            ->map(fn (Exam $exam): int => $exam->contentId())->unique()->values();

        $papers = PastPaper::counts($exams);

        return [
            'qbank' => $qbank->name ?? 'your Qbank',
            'plan' => $subscription->plan?->durationLabel(),
            'ends_at' => $subscription->ends_at?->toFormattedDateString(),
            'stats' => [
                'questions' => Question::published()->whereIn('exam_id', $exams)->count(),
                'papers' => $papers['papers'],
                'sets' => $papers['sets'],
                'chapters' => TextbookChapter::published()->whereIn('exam_id', $exams)->count(),
                'images' => AtlasImage::published()->where(fn ($query) => $query->whereNull('qbank_id')->orWhere('qbank_id', $subscription->qbank_id))->count(),
            ],
        ];
    }
}
