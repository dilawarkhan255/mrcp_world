<?php

use App\Support\SeasonalThemes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every season gets its own look (2026-12-21): Spring, Summer and Autumn themes, and the rest of the
 * winter after the holidays. Yearly lines, added only when no line has that name; the existing lines
 * (Winter around the holidays, Christmas, New Year, Ramadan, Eid) are left as they are, and a
 * festival still beats the season. Admins can switch any line off in System → Seasonal themes.
 */
return new class extends Migration
{
    /** @var array<string, array{0: string, 1: string, 2: string}> name => theme, from, to */
    private const LINES = [
        'Late winter' => ['winter', '2027-01-11', '2027-03-19'],
        'Spring' => ['spring', '2027-03-20', '2027-06-20'],
        'Summer' => ['summer', '2027-06-21', '2027-09-22'],
        'Autumn' => ['autumn', '2027-09-23', '2027-12-17'],
    ];

    public function up(): void
    {
        foreach (self::LINES as $name => [$theme, $from, $to]) {
            if (DB::table('seasonal_themes')->where('name', $name)->exists()) {
                continue;
            }
            DB::table('seasonal_themes')->insert([
                'name' => $name, 'theme' => $theme, 'starts_on' => $from, 'ends_on' => $to,
                'repeats_yearly' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        SeasonalThemes::forget();
    }

    public function down(): void
    {
        DB::table('seasonal_themes')->whereIn('name', array_keys(self::LINES))->delete();
        SeasonalThemes::forget();
    }
};
