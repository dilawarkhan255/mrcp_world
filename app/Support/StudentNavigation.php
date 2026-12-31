<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Exam;

/**
 * Builds the student sidebar: the fixed items from config('student.navigation')
 * plus one subject per category of the current exam that has published questions.
 */
final class StudentNavigation
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function for(?Exam $exam, bool $locked = false): array
    {
        $items = self::markLocked(config('student.navigation', []), $locked);
        if ($exam === null) {
            return self::withoutNeeds($items);
        }
        // Past Papers, Extended Textbook and Image Atlas only when the exam has published content of that kind.
        $content = QbankContent::forExam($exam);
        $items = array_values(array_filter($items, fn (array $item): bool => ! isset($item['needs']) || ($content[$item['needs']] ?? true)));
        $items = self::withoutNeeds($items);

        // Read on every page of the student app: kept a few minutes (PublicCache, flushed on content changes).
        $subjects = collect(PublicCache::remember('nav-subjects:'.$exam->id, fn (): array => Category::where('exam_id', $exam->id)
            ->whereHas('questions', fn ($query) => $query->published())
            // The main bank MCQs of each subject: the number on its row in the sidebar.
            ->withCount(['questions as main_count' => fn ($query) => $query->published()->whereNull('past_paper_id')])
            ->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (Category $subject): array => ['name' => (string) $subject->name, 'slug' => (string) $subject->slug, 'main_count' => (int) $subject->getAttribute('main_count')])
            ->all()));

        foreach ($items as $index => $item) {
            if (! ($item['subjects'] ?? false)) {
                continue;
            }
            // "Main MCQ Bank" appears once, first; each subject below it is one link. The subject's
            // page has its own Main MCQ Bank / Past Paper MCQs tabs, and both keep it highlighted.
            foreach ($items[$index]['children'] ?? [] as $child => $node) {
                if (($node['href'] ?? null) === '/questions/bank') {
                    $items[$index]['children'][$child]['count'] = (int) $subjects->sum('main_count');
                }
            }
            foreach ($subjects as $subject) {
                $items[$index]['children'][] = [
                    'title' => $subject['name'],
                    'icon' => 'Folder',
                    'href' => "/questions/subjects/{$subject['slug']}",
                    'match' => ["/questions/subjects/{$subject['slug']}"],
                    'locked' => false,
                    'subject' => true,
                    'count' => $subject['main_count'],
                ];
            }
        }

        return $items;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private static function withoutNeeds(array $items): array
    {
        return array_map(function (array $item): array {
            unset($item['needs']);

            return $item;
        }, $items);
    }

    /**
     * Mark the items that need a subscription as locked for a student without one.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private static function markLocked(array $items, bool $locked): array
    {
        foreach ($items as $index => $item) {
            $items[$index]['locked'] = $locked && ($item['subscription'] ?? false);
            unset($items[$index]['subscription']);
            if (isset($item['children'])) {
                $items[$index]['children'] = self::markLocked($item['children'], $locked);
            }
        }

        return $items;
    }

    /**
     * Every fixed href in the sidebar, without the per-exam subject links.
     *
     * @return list<string>
     */
    public static function staticHrefs(): array
    {
        $hrefs = [];
        $collect = function (array $items) use (&$collect, &$hrefs): void {
            foreach ($items as $item) {
                if (! empty($item['href'])) {
                    $hrefs[] = $item['href'];
                }
                $collect($item['children'] ?? []);
            }
        };
        $collect(config('student.navigation', []));

        return array_values(array_unique($hrefs));
    }
}
