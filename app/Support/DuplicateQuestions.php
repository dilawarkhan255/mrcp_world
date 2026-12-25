<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Finds MCQs that repeat in the bank, for the report `php artisan mcqs:duplicates`. Read only: it
 * never changes an MCQ. Pairs are found within one exam:
 * - exact: the same question text once letters and digits are compared (case, spacing,
 *   punctuation and Markdown ignored);
 * - near: word triples of the question and its options shared above a threshold (Jaccard),
 *   with candidates found by MinHash buckets so the bank is not compared pair by pair.
 * Answers are compared by the text of the correct option, so the same MCQ with its options in
 * another order is not reported as a different answer.
 */
final class DuplicateQuestions
{
    private const HASHES = 32;

    private const BANDS = 16;

    /**
     * @return list<array{kind: string, similarity: float, a: array<string, mixed>, b: array<string, mixed>, answers_differ: bool}>
     */
    public static function find(?int $examId = null, float $threshold = 0.85, bool $withArchived = false): array
    {
        $rows = DB::table('questions as q')
            ->leftJoin('exams as e', 'e.id', '=', 'q.exam_id')
            ->leftJoin('categories as c', 'c.id', '=', 'q.category_id')
            ->leftJoin('past_papers as p', 'p.id', '=', 'q.past_paper_id')
            ->when($examId !== null, fn ($query) => $query->where('q.exam_id', $examId))
            ->when(! $withArchived, fn ($query) => $query->whereNull('q.deleted_at'))
            ->orderBy('q.id')
            ->get(['q.id', 'q.exam_id', 'q.code', 'q.body', 'q.options', 'q.correct_option', 'q.is_published', 'q.deleted_at',
                'e.name as exam', 'c.name as subject', 'p.title as paper']);

        $items = [];
        foreach ($rows as $row) {
            $options = json_decode((string) $row->options, true);
            $options = is_array($options) ? $options : [];
            $stem = self::normalise((string) $row->body);
            if ($stem === '') {
                continue;
            }
            $items[(int) $row->id] = [
                'id' => (int) $row->id,
                'exam_id' => (int) $row->exam_id,
                'exam' => (string) $row->exam,
                'subject' => (string) ($row->subject ?? ''),
                'source' => $row->paper !== null ? 'Past paper: '.$row->paper : 'Main bank',
                'code' => (string) $row->code,
                'status' => $row->deleted_at !== null ? 'archived' : ($row->is_published ? 'published' : 'draft'),
                'answer' => (string) ($options[$row->correct_option] ?? ''),
                'stem' => $stem,
                'shingles' => self::shingles($stem.' '.self::optionText($options)),
            ];
        }

        $pairs = [];
        // Exact: the same normalised question text in one exam.
        $byStem = [];
        foreach ($items as $item) {
            $byStem[$item['exam_id'].'|'.sha1($item['stem'])][] = $item['id'];
        }
        foreach ($byStem as $ids) {
            for ($i = 0; $i < count($ids); $i++) {
                for ($j = $i + 1; $j < count($ids); $j++) {
                    $pairs[$ids[$i].'-'.$ids[$j]] = ['kind' => 'exact', 'similarity' => 1.0];
                }
            }
        }

        // Near: MinHash buckets give candidates; the real Jaccard decides.
        $seeds = [];
        for ($k = 0; $k < self::HASHES; $k++) {
            $seeds[] = [$k * 2 + 1, $k * 7 + 3];
        }
        $rowsPerBand = intdiv(self::HASHES, self::BANDS);
        $buckets = [];
        foreach ($items as $item) {
            $signature = self::signature($item['shingles'], $seeds);
            for ($band = 0; $band < self::BANDS; $band++) {
                $key = $item['exam_id'].'|'.$band.'|'.implode(',', array_slice($signature, $band * $rowsPerBand, $rowsPerBand));
                $buckets[$key][] = $item['id'];
            }
        }
        foreach ($buckets as $ids) {
            if (count($ids) < 2 || count($ids) > 200) {
                continue; // A huge bucket is a shared template text, not a duplicate.
            }
            for ($i = 0; $i < count($ids); $i++) {
                for ($j = $i + 1; $j < count($ids); $j++) {
                    $key = $ids[$i].'-'.$ids[$j];
                    if (isset($pairs[$key])) {
                        continue;
                    }
                    $similarity = self::jaccard($items[$ids[$i]]['shingles'], $items[$ids[$j]]['shingles']);
                    if ($similarity >= $threshold) {
                        $pairs[$key] = ['kind' => 'near', 'similarity' => round($similarity, 3)];
                    }
                }
            }
        }

        $report = [];
        foreach ($pairs as $key => $pair) {
            [$a, $b] = array_map('intval', explode('-', $key));
            $first = $items[$a];
            $second = $items[$b];
            $report[] = [
                'kind' => $pair['kind'],
                'similarity' => $pair['similarity'],
                'a' => $first,
                'b' => $second,
                'answers_differ' => self::normalise($first['answer']) !== self::normalise($second['answer']),
            ];
        }
        usort($report, fn (array $x, array $y): int => [$x['a']['exam_id'], $y['similarity'], $x['a']['id'], $x['b']['id']] <=> [$y['a']['exam_id'], $x['similarity'], $y['a']['id'], $y['b']['id']]);

        return $report;
    }

    /** Letters and digits only, lower case, single spaces (Markdown, HTML and pictures removed). */
    public static function normalise(string $text): string
    {
        $text = (string) preg_replace('/!\[[^\]]*\]\([^)]*\)/', ' ', $text);
        $text = strip_tags($text);
        $text = mb_strtolower(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return trim($text);
    }

    /**
     * The options' text in a steady order, so the same options in another order compare equal.
     *
     * @param  array<mixed>  $options
     */
    private static function optionText(array $options): string
    {
        $texts = array_map(fn ($text): string => self::normalise((string) (is_scalar($text) ? $text : '')), array_values($options));
        sort($texts);

        return implode(' ', $texts);
    }

    /** @return array<string, true> */
    private static function shingles(string $text): array
    {
        $words = $text === '' ? [] : explode(' ', $text);
        if (count($words) < 3) {
            return [$text => true];
        }
        $set = [];
        for ($i = 0; $i + 2 < count($words); $i++) {
            $set[$words[$i].' '.$words[$i + 1].' '.$words[$i + 2]] = true;
        }

        return $set;
    }

    /**
     * @param  array<string, true>  $shingles
     * @param  list<array{0: int, 1: int}>  $seeds
     * @return list<int>
     */
    private static function signature(array $shingles, array $seeds): array
    {
        $hashes = array_map(fn (string $shingle): int => crc32($shingle), array_keys($shingles));
        $signature = [];
        foreach ($seeds as [$multiply, $add]) {
            $min = PHP_INT_MAX;
            foreach ($hashes as $hash) {
                $value = ($hash * $multiply + $add) % 4294967311;
                if ($value < $min) {
                    $min = $value;
                }
            }
            $signature[] = $min;
        }

        return $signature;
    }

    /**
     * @param  array<string, true>  $a
     * @param  array<string, true>  $b
     */
    private static function jaccard(array $a, array $b): float
    {
        $shared = count(array_intersect_key($a, $b));
        $all = count($a) + count($b) - $shared;

        return $all === 0 ? 0.0 : $shared / $all;
    }
}
