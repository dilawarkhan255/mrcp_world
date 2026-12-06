<?php

namespace App\Services;

use App\Models\AtlasImage;
use App\Models\Exam;
use App\Models\Question;
use App\Models\TextbookChapter;
use App\Support\QuestionContent;
use Illuminate\Database\Eloquent\Builder;

/**
 * The learning resources of one MCQ for the right sidebar of the practice
 * screen. They are only sent inside the revealed result (after the answer,
 * or after a mock closes), because a chapter title or an atlas image can
 * name the diagnosis.
 *
 * Textbook: the chapters an editor linked to the MCQ, otherwise the
 * chapters of its subject. Atlas: the images an editor linked, otherwise
 * published images whose title or diagnosis matches the MCQ's search term.
 * Search links (Google Images, YouTube) are built from the editor's search
 * term only; no link is ever invented.
 */
class QuestionResources
{
    public const TEXTBOOK_LIMIT = 4;

    public const ATLAS_LIMIT = 6;

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array{textbook: array{items: list<array{title: string, summary: string|null, url: string}>, linked: bool, subject: string|null}, atlas: array{items: list<array{id: int, title: string, diagnosis: string|null, image_url: string, url: string, credit: string|null}>, linked: bool}, web: array{term: string|null, google_images: string|null, youtube: string|null}}
     */
    public function forQuestion(?int $questionId, array $snapshot): array
    {
        $term = QuestionContent::cleanSearchTerm(isset($snapshot['image_search']) ? (string) $snapshot['image_search'] : null);
        $resources = [
            'textbook' => ['items' => [], 'linked' => false, 'subject' => null],
            'atlas' => ['items' => [], 'linked' => false],
            'web' => [
                'term' => $term,
                'google_images' => $term === null ? null : 'https://www.google.com/search?tbm=isch&q='.rawurlencode($term),
                'youtube' => $term === null ? null : 'https://www.youtube.com/results?search_query='.rawurlencode($term),
            ],
        ];
        $question = $questionId === null ? null : Question::withTrashed()->with('category:id,name')->find($questionId, ['id', 'exam_id', 'category_id']);
        if ($question === null) {
            return $resources;
        }

        $resources['textbook'] = $this->textbook($question);
        $resources['atlas'] = $this->atlas($question, $term);

        return $resources;
    }

    /** @return array{items: list<array{title: string, summary: string|null, url: string}>, linked: bool, subject: string|null} */
    private function textbook(Question $question): array
    {
        $linked = $question->textbookChapters()->published()->where('textbook_chapters.exam_id', $question->exam_id)
            ->limit(self::TEXTBOOK_LIMIT)
            ->get(['textbook_chapters.id', 'textbook_chapters.title', 'textbook_chapters.slug', 'textbook_chapters.summary']);
        $chapters = $linked->isNotEmpty() ? $linked : TextbookChapter::published()
            ->where('exam_id', $question->exam_id)->where('category_id', $question->category_id)
            ->orderBy('sort_order')->orderBy('id')->limit(self::TEXTBOOK_LIMIT)->get(['id', 'title', 'slug', 'summary']);

        return [
            'items' => $chapters->map(fn (TextbookChapter $chapter): array => [
                'title' => $chapter->title,
                'summary' => $chapter->summary,
                'url' => '/textbooks/'.$chapter->slug,
            ])->values()->all(),
            'linked' => $linked->isNotEmpty(),
            'subject' => $question->category?->name,
        ];
    }

    /** Words of a topic too general to find the right picture with. */
    private const COMMON_WORDS = ['about', 'acute', 'after', 'approach', 'causes', 'chronic', 'clinical', 'complications', 'diagnosis', 'disease',
        'disorder', 'disorders', 'drug', 'drugs', 'features', 'first', 'guideline', 'guidelines', 'investigation', 'investigations', 'line',
        'management', 'patient', 'patients', 'presentation', 'primary', 'secondary', 'signs', 'symptoms', 'syndrome', 'therapy', 'treatment',
        'types', 'versus', 'which', 'with', 'without',
        // Imaging and position words name the picture type, not the condition.
        'chest', 'x-ray', 'xray', 'film', 'scan', 'scans', 'uptake', 'image', 'images', 'imaging', 'upper', 'lower', 'left', 'right',
        'abdominal', 'quadrant', 'shows', 'demonstrates', 'reveals', 'pain', 'block', 'cancer', 'loops', 'nice', 'guidance'];

    /**
     * The words of a search term worth matching against atlas titles: four
     * letters or more, not a general word, at most six.
     *
     * @return list<string>
     */
    public static function searchWords(?string $term): array
    {
        preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}\'-]{3,}/u', mb_strtolower((string) $term), $matches);
        $words = array_values(array_unique(array_filter(
            $matches[0],
            fn (string $word): bool => ! in_array($word, self::COMMON_WORDS, true) && preg_match('/^(?:ng|cg|qs|ta)\d+$/', $word) !== 1,
        )));

        return array_slice($words, 0, 6);
    }

    /** @return array{items: list<array{id: int, title: string, diagnosis: string|null, image_url: string, url: string, credit: string|null}>, linked: bool} */
    private function atlas(Question $question, ?string $term): array
    {
        $qbankId = Exam::qbankIdOf((int) $question->exam_id);
        // The same images the Image Atlas shows: shared ones and those of this Qbank.
        $visible = fn (Builder $query) => $query->whereNull('atlas_images.qbank_id')
            ->when($qbankId !== null, fn (Builder $query) => $query->orWhere('atlas_images.qbank_id', $qbankId));
        $columns = ['atlas_images.id', 'atlas_images.title', 'atlas_images.diagnosis', 'atlas_images.image_path', 'atlas_images.source_name', 'atlas_images.attribution'];

        $linked = $question->atlasImages()->published()->where($visible)->limit(self::ATLAS_LIMIT)->get($columns);
        $images = $linked;
        $words = self::searchWords($term);
        if ($linked->isEmpty() && $words !== []) {
            // Images naming any of the topic's words, best first: the more of its words a title
            // or diagnosis holds the better ("cirrhosis complications" finds "Liver cirrhosis").
            $candidates = AtlasImage::published()->where($visible)
                ->where(function (Builder $query) use ($words): void {
                    foreach ($words as $word) {
                        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';
                        $query->orWhereRaw("title LIKE ? ESCAPE '!'", [$like])->orWhereRaw("diagnosis LIKE ? ESCAPE '!'", [$like]);
                    }
                })
                ->limit(300)->get($columns);
            $needed = min(2, count($words));
            $images = $candidates
                ->map(function (AtlasImage $image) use ($words): array {
                    $title = mb_strtolower($image->title);
                    $text = $title.' '.mb_strtolower((string) $image->diagnosis);
                    $hits = count(array_filter($words, fn (string $word): bool => str_contains($text, $word)));
                    $inTitle = count(array_filter($words, fn (string $word): bool => str_contains($title, $word)));

                    return ['image' => $image, 'hits' => $hits, 'score' => $hits * 2 + $inTitle];
                })
                ->filter(fn (array $match): bool => $match['hits'] >= $needed)
                ->sortBy([['score', 'desc'], [fn (array $match): string => $match['image']->title, 'asc']])
                ->take(self::ATLAS_LIMIT)
                ->map(fn (array $match): AtlasImage => $match['image'])
                ->values();
        }

        return [
            'items' => $images->map(fn (AtlasImage $image): array => [
                'id' => $image->id,
                'title' => $image->title,
                'diagnosis' => $image->diagnosis,
                'image_url' => $image->url(),
                'url' => '/image-atlas?q='.rawurlencode($image->title),
                'credit' => $image->attribution ?: $image->source_name,
            ])->values()->all(),
            'linked' => $linked->isNotEmpty(),
        ];
    }
}
