<?php

namespace App\Support;

use App\Models\LabValue;
use App\Models\LabValueGroup;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The normal lab values students see (Lab values page and the pop-up on the MCQ screens),
 * read from the database and cached until an admin changes one. Also reads a CSV upload
 * (Group, Test, Range, Unit) into the tables.
 */
class LabValues
{
    public const CACHE_KEY = 'lab-values:list';

    /** Shown under the values. */
    public const NOTE = 'Typical adult reference ranges used in UK practice. Laboratories differ: when a question gives its own ranges, use those.';

    /** Rows a CSV upload may hold. */
    public const MAX_ROWS = 2000;

    /**
     * Every group with at least one test, in order.
     *
     * @return list<array{title: string, items: list<array{test: string, range: string, unit: string}>}>
     */
    public static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            return LabValueGroup::query()
                ->with('values')
                ->orderBy('sort_order')->orderBy('title')
                ->get()
                ->filter(fn (LabValueGroup $group): bool => $group->values->isNotEmpty())
                ->map(fn (LabValueGroup $group): array => [
                    'title' => $group->title,
                    'items' => $group->values->map(fn (LabValue $value): array => [
                        'test' => $value->test,
                        'range' => $value->range,
                        'unit' => (string) $value->unit,
                    ])->values()->all(),
                ])->values()->all();
        });
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Reads a CSV of Group, Test, Range, Unit (a header row is optional). A test already in
     * its group (same name, any case) gets the new range and unit; a new group or test is
     * added at the end. Nothing is deleted.
     *
     * @return array{groups: int, added: int, updated: int, errors: list<string>}
     */
    public static function import(string $path): array
    {
        $result = ['groups' => 0, 'added' => 0, 'updated' => 0, 'errors' => []];
        $handle = fopen($path, 'r');
        if ($handle === false) {
            $result['errors'][] = 'The file could not be read.';

            return $result;
        }

        $rows = [];
        $line = 0;
        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $line++;
            if ($line === 1 && isset($row[0])) {
                $row[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
            }
            $row = array_map(fn ($cell): string => trim((string) $cell), $row);
            if (implode('', $row) === '') {
                continue;
            }
            if ($line === 1 && strcasecmp($row[0], 'group') === 0) {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                $result['errors'][] = 'Only the first '.self::MAX_ROWS.' rows were read.';
                break;
            }
            [$group, $test, $range, $unit] = array_pad($row, 4, '');
            if ($group === '' || $test === '' || $range === '') {
                $result['errors'][] = "Row {$line}: group, test and range are needed.";

                continue;
            }
            if (mb_strlen($group) > 120 || mb_strlen($test) > 160 || mb_strlen($range) > 80 || mb_strlen($unit) > 40) {
                $result['errors'][] = "Row {$line}: a cell is too long (group 120, test 160, range 80, unit 40 characters).";

                continue;
            }
            $rows[] = compact('group', 'test', 'range', 'unit');
        }
        fclose($handle);

        DB::transaction(function () use ($rows, &$result): void {
            /** @var array<string, LabValueGroup> $groups */
            $groups = LabValueGroup::query()->with('values')->get()
                ->keyBy(fn (LabValueGroup $group): string => mb_strtolower($group->title))->all();
            foreach ($rows as $row) {
                $key = mb_strtolower($row['group']);
                if (! isset($groups[$key])) {
                    $groups[$key] = LabValueGroup::create([
                        'title' => $row['group'],
                        'sort_order' => ((int) LabValueGroup::max('sort_order')) + 10,
                    ]);
                    $groups[$key]->setRelation('values', collect());
                    $result['groups']++;
                }
                $group = $groups[$key];
                $existing = $group->values->first(fn (LabValue $value): bool => mb_strtolower($value->test) === mb_strtolower($row['test']));
                $unit = $row['unit'] !== '' ? $row['unit'] : null;
                if ($existing !== null) {
                    $existing->fill(['range' => $row['range'], 'unit' => $unit]);
                    if ($existing->isDirty()) {
                        $existing->save();
                        $result['updated']++;
                    }

                    continue;
                }
                $value = $group->values()->create([
                    'test' => $row['test'],
                    'range' => $row['range'],
                    'unit' => $unit,
                    'sort_order' => ((int) $group->values->max('sort_order')) + 10,
                ]);
                $group->setRelation('values', $group->values->push($value));
                $result['added']++;
            }
        });
        self::forget();

        return $result;
    }
}
