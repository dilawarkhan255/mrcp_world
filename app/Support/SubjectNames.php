<?php

namespace App\Support;

use App\Models\Category;
use Illuminate\Support\Facades\DB;

/**
 * Tidies subject (category) names typed or uploaded with a list number and
 * misspellings: "07-Heamatology and oncology" becomes "Haematology and oncology"
 * with the number kept as its order. Only names and the order change; slugs,
 * MCQs and every link to the subject stay as they are.
 */
class SubjectNames
{
    /** Common misspellings in uploaded subject names, and their British spelling. */
    private const SPELLINGS = [
        '/\bheamatology\b/i' => 'Haematology',
        '/\bheamatological\b/i' => 'Haematological',
        '/\bopthalmology\b/i' => 'Ophthalmology',
        '/\bopthalmic\b/i' => 'Ophthalmic',
        '/\bpast\s*paper\b/i' => 'past paper',
    ];

    private const MONTHS = ['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december'];

    /**
     * The tidy name and the list number the name started with ("07-…" → 7), if any.
     *
     * @return array{name: string, number: int|null}
     */
    public static function tidy(string $name): array
    {
        $number = null;
        if (preg_match('/^\s*(\d{1,3})\s*[-.):]\s*(.+)$/u', $name, $match) === 1) {
            $number = (int) $match[1];
            $name = $match[2];
        }
        $name = (string) preg_replace(array_keys(self::SPELLINGS), array_values(self::SPELLINGS), $name);
        $name = (string) preg_replace_callback('/\b('.implode('|', self::MONTHS).')\b/i', fn (array $month): string => ucfirst(strtolower($month[1])), $name);
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        return ['name' => $name, 'number' => $number];
    }

    /**
     * A past paper's name rather than a subject: "MRCP 1 September 2026 past paper",
     * "pastpaper", "Paper 2", "Sept 2026 exam". Such MCQs belong to a past paper and to their own subjects.
     */
    public static function looksLikePaper(string $name): bool
    {
        $name = mb_strtolower($name);
        if (preg_match('/past\s*-?\s*papers?|\bpapers?\b|\bmock\b|\brecall/u', $name) === 1) {
            return true;
        }

        // A month or a year with an exam word ("September 2026", "MRCP 2025").
        return preg_match('/\b(19|20)\d{2}\b/u', $name) === 1
            || preg_match('/\b('.implode('|', self::MONTHS).'|sept)\b/u', $name) === 1;
    }

    /** A name without its list number and with the spellings fixed, for matching uploads to subjects. */
    public static function forMatching(string $name): string
    {
        return self::tidy($name)['name'];
    }

    /**
     * The changes tidy() would make to every subject: numbered ones get their number as
     * the order (when no order was set), the others follow them. Unsorted import subjects are left alone.
     *
     * @return list<array{id: int, exam: string, from: string, to: string, order_from: int, order_to: int}>
     */
    public static function plan(): array
    {
        $changes = [];
        $categories = Category::with('exam:id,name')->orderBy('exam_id')->orderBy('sort_order')->orderBy('name')->get();
        foreach ($categories->groupBy('exam_id') as $subjects) {
            $tidied = $subjects->mapWithKeys(fn (Category $category): array => [$category->id => self::tidy($category->name)]);
            $last = (int) $tidied->max(fn (array $tidy): int => $tidy['number'] ?? 0);
            $taken = [];
            foreach ($subjects as $category) {
                if (str_starts_with($category->slug, 'unsorted')) {
                    continue;
                }
                $tidy = $tidied[$category->id];
                $order = (int) $category->sort_order;
                if ($order === 0 && $last > 0) {
                    $order = $tidy['number'] ?? ++$last;
                }
                // Two subjects of one exam may not end up with the same name.
                $key = mb_strtolower($tidy['name']);
                $name = isset($taken[$key]) || $subjects->contains(fn (Category $other): bool => $other->id !== $category->id && mb_strtolower($other->name) === $key)
                    ? $category->name : $tidy['name'];
                $taken[mb_strtolower($name)] = true;
                if ($name !== $category->name || $order !== (int) $category->sort_order) {
                    $changes[] = [
                        'id' => $category->id,
                        'exam' => (string) $category->exam?->name,
                        'from' => $category->name,
                        'to' => $name,
                        'order_from' => (int) $category->sort_order,
                        'order_to' => $order,
                    ];
                }
            }
        }

        return $changes;
    }

    /**
     * Applies plan() in one transaction and returns what was changed.
     *
     * @return list<array{id: int, exam: string, from: string, to: string, order_from: int, order_to: int}>
     */
    public static function apply(): array
    {
        return DB::transaction(function (): array {
            $changes = self::plan();
            foreach ($changes as $change) {
                Category::whereKey($change['id'])->update(['name' => $change['to'], 'sort_order' => $change['order_to']]);
            }

            return $changes;
        });
    }
}
