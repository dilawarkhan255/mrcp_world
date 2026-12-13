<?php

namespace App\Support;

use App\Models\AtlasImage;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Question;
use App\Models\Subscription;
use App\Models\TextbookChapter;

/**
 * The welcome a student sees once after paying (flash "welcome", shown by
 * components/PurchaseWelcome.vue): the Qbank bought, until when, and the
 * real totals of what it holds.
 */
final class PurchaseWelcome
{
    /** @return array{qbank: string, plan: string|null, ends_at: string|null, stats: array{questions: int, papers: int, chapters: int, images: int}} */
    public static function props(Subscription $subscription): array
    {
        $qbank = $subscription->qbank;
        $exams = $qbank === null ? collect() : $qbank->exams()->where('is_active', true)->get(['id', 'content_exam_id'])
            ->map(fn (Exam $exam): int => $exam->contentId())->unique()->values();

        return [
            'qbank' => $qbank->name ?? 'your Qbank',
            'plan' => $subscription->plan?->durationLabel(),
            'ends_at' => $subscription->ends_at?->toFormattedDateString(),
            'stats' => [
                'questions' => Question::published()->whereIn('exam_id', $exams)->count(),
                'papers' => PastPaper::where('is_published', true)->whereIn('exam_id', $exams)->count(),
                'chapters' => TextbookChapter::published()->whereIn('exam_id', $exams)->count(),
                'images' => AtlasImage::published()->where(fn ($query) => $query->whereNull('qbank_id')->orWhere('qbank_id', $subscription->qbank_id))->count(),
            ],
        ];
    }
}
