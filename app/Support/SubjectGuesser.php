<?php

namespace App\Support;

use App\Models\Category;
use Illuminate\Support\Facades\DB;

/**
 * Finds the subject of an uploaded MCQ that came without one (a past paper is a mix of
 * subjects), from the words of the exam's own MCQs: each subject's search terms, cases,
 * answers and explanations teach which words belong to it (a naive Bayes count, no AI,
 * no outside service). Subjects named like a past paper and the Unsorted subject never
 * teach and are never chosen.
 */
class SubjectGuesser
{
    /** The best subject must beat the second by this much (log odds), or no subject is chosen. */
    public const MIN_MARGIN = 2.0;

    /** A subject needs this many MCQs before it is chosen for others. */
    public const MIN_MCQS = 5;

    /** The search term says most about the subject, so its words count more. */
    private const TERM_WEIGHT = 4;

    private const ANSWER_WEIGHT = 2;

    /** Words of almost every MCQ case that say nothing about the subject. */
    private const STOP = [
        'the', 'and', 'with', 'for', 'was', 'his', 'her', 'has', 'had', 'are', 'that', 'this', 'which', 'what', 'from', 'year', 'old',
        'man', 'woman', 'patient', 'presents', 'presented', 'history', 'examination', 'most', 'likely', 'following', 'next', 'step',
        'best', 'appropriate', 'diagnosis', 'management', 'investigation', 'shows', 'show', 'normal', 'there', 'were', 'been', 'have',
        'who', 'not', 'she', 'him', 'after', 'over', 'days', 'weeks', 'months', 'years', 'hours', 'day', 'week', 'treatment', 'test',
        'than', 'into', 'their', 'they', 'also', 'more', 'less', 'one', 'two', 'three', 'only', 'other', 'when', 'about', 'per',
        'mmol', 'blood', 'results', 'initial', 'option', 'options', 'correct', 'answer', 'because', 'should', 'would', 'can', 'may',
    ];

    /** @var array<int, array<string, int>> */
    private array $words = [];

    /** @var array<int, int> */
    private array $totals = [];

    private int $vocabulary = 1;

    /** @param  list<int>  $except  MCQs left out of the learning (the ones being checked) */
    public function __construct(public readonly int $examId, array $except = [])
    {
        $subjects = Category::where('exam_id', $examId)->get(['id', 'name', 'slug'])
            ->reject(fn (Category $category): bool => str_starts_with($category->slug, 'unsorted') || SubjectNames::looksLikePaper($category->name))
            ->pluck('name', 'id');
        if ($subjects->isEmpty()) {
            return;
        }
        $counts = [];
        $mcqs = [];
        // Only the start of the long texts: enough words, little memory.
        DB::table('questions')->where('exam_id', $examId)->whereNull('deleted_at')->whereIn('category_id', $subjects->keys())
            ->when($except !== [], fn ($query) => $query->whereNotIn('id', $except))
            ->selectRaw('id, category_id, image_search, substr(body, 1, 700) as body, substr(explanation, 1, 500) as explanation')
            ->orderBy('id')->chunk(1000, function ($rows) use (&$counts, &$mcqs): void {
                foreach ($rows as $row) {
                    $mcqs[$row->category_id] = ($mcqs[$row->category_id] ?? 0) + 1;
                    foreach (self::bag((string) $row->image_search, (string) $row->body, '', (string) $row->explanation) as $word => $n) {
                        $counts[$row->category_id][$word] = ($counts[$row->category_id][$word] ?? 0) + $n;
                    }
                }
            });
        $all = [];
        foreach ($subjects as $id => $name) {
            if (($mcqs[$id] ?? 0) < self::MIN_MCQS) {
                continue;
            }
            // The subject's own name ("Cardiology") is a word of it too.
            foreach (self::tokens($name) as $word) {
                $counts[$id][$word] = ($counts[$id][$word] ?? 0) + 20;
            }
            $this->words[$id] = $counts[$id];
            $this->totals[$id] = array_sum($counts[$id]);
            $all += $counts[$id];
        }
        $this->vocabulary = max(1, count($all));
    }

    /** The subject of an MCQ, or null when no subject is clearly ahead. */
    public function guess(string $term, string $stem, string $answer = '', string $explanation = ''): ?int
    {
        $ranked = $this->rank($term, $stem, $answer, $explanation);
        if (count($ranked) === 0) {
            return null;
        }
        $scores = array_values($ranked);
        if (count($scores) > 1 && $scores[0] - $scores[1] < self::MIN_MARGIN) {
            return null;
        }

        return (int) array_key_first($ranked);
    }

    /**
     * Every subject that can be chosen with its score (log likelihood, uniform prior), best first.
     *
     * @return array<int, float>
     */
    public function rank(string $term, string $stem, string $answer = '', string $explanation = ''): array
    {
        $bag = self::bag($term, mb_substr($stem, 0, 700), $answer, mb_substr($explanation, 0, 500));
        if ($bag === [] || $this->words === []) {
            return [];
        }
        $scores = [];
        foreach ($this->words as $id => $words) {
            $total = $this->totals[$id] + $this->vocabulary;
            $score = 0.0;
            foreach ($bag as $word => $n) {
                $score += $n * log((($words[$word] ?? 0) + 1) / $total);
            }
            $scores[$id] = $score;
        }
        arsort($scores);

        return $scores;
    }

    /**
     * Word counts of one MCQ, the search term and the answer weighted up.
     *
     * @return array<string, int>
     */
    private static function bag(string $term, string $stem, string $answer, string $explanation): array
    {
        $bag = [];
        foreach ([[$term, self::TERM_WEIGHT], [$answer, self::ANSWER_WEIGHT], [$stem, 1], [$explanation, 1]] as [$text, $weight]) {
            foreach (self::tokens($text) as $word) {
                $bag[$word] = ($bag[$word] ?? 0) + $weight;
            }
        }

        return $bag;
    }

    /** @return list<string> */
    private static function tokens(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(strip_tags($text)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        static $stop = null;
        $stop ??= array_flip(self::STOP);

        return array_values(array_filter($words, fn (string $word): bool => mb_strlen($word) >= 3 && ! ctype_digit($word) && ! isset($stop[$word])));
    }
}
