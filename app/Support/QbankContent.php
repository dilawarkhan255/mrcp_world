<?php

namespace App\Support;

use App\Models\AtlasImage;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\TextbookChapter;

/**
 * Which optional parts of a Qbank hold published content: past papers, the Extended Textbook and the
 * Image Atlas. A part without any is hidden from the student menu and not listed as included on the
 * subscription page (audit 2026-12-31). Cached a few minutes (PublicCache, flushed on content changes).
 */
final class QbankContent
{
    /** @return array{papers: bool, textbook: bool, atlas: bool} */
    public static function forExam(Exam $exam): array
    {
        return self::for($exam->qbank_id === null ? null : (int) $exam->qbank_id, [$exam->contentId()]);
    }

    /**
     * @param  list<int>  $contentExamIds  the exams whose bank is read (Exam::contentId())
     * @return array{papers: bool, textbook: bool, atlas: bool}
     */
    public static function for(?int $qbankId, array $contentExamIds): array
    {
        sort($contentExamIds);

        return PublicCache::remember('qbank-content:'.($qbankId ?? 0).':'.implode(',', $contentExamIds), fn (): array => [
            'papers' => PastPaper::listed()->whereIn('exam_id', $contentExamIds)->exists(),
            'textbook' => TextbookChapter::published()->whereIn('exam_id', $contentExamIds)->exists(),
            // Atlas pictures without a Qbank are shared by both Qbanks.
            'atlas' => AtlasImage::published()->where(fn ($query) => $query->whereNull('qbank_id')
                ->when($qbankId !== null, fn ($query) => $query->orWhere('qbank_id', $qbankId)))->exists(),
        ]);
    }
}
