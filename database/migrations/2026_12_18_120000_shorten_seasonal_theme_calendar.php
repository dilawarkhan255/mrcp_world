<?php

use App\Support\SeasonalThemes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Shorter seasons (owner's choice, 2026-12-18): mostly the normal look. Winter only around the
 * holidays (18 Dec – 10 Jan), Ramadan a two-day greeting, Eid al-Adha three days. Only the
 * calendar lines named here change; a line an admin added or renamed is left alone.
 */
return new class extends Migration
{
    /** @var array<string, array{0: string, 1: string}> */
    private const DATES = [
        'Winter' => ['2026-12-18', '2027-01-10'],
        'Ramadan 2027' => ['2027-02-08', '2027-02-09'],
        'Eid al-Adha 2027' => ['2027-05-16', '2027-05-18'],
        'Ramadan 2028' => ['2028-01-28', '2028-01-29'],
        'Eid al-Adha 2028' => ['2028-05-05', '2028-05-07'],
    ];

    public function up(): void
    {
        foreach (self::DATES as $name => [$from, $to]) {
            DB::table('seasonal_themes')->where('name', $name)->update(['starts_on' => $from, 'ends_on' => $to, 'updated_at' => now()]);
        }
        DB::table('seasonal_themes')->whereIn('name', ['Ramadan 2027', 'Ramadan 2028'])
            ->update(['notes' => 'Greeting for the first two days of Ramadan. Expected date: check it after the moon sighting.']);
        SeasonalThemes::forget();
    }

    public function down(): void
    {
        $old = [
            'Winter' => ['2026-12-01', '2027-02-28'],
            'Ramadan 2027' => ['2027-02-08', '2027-03-08'],
            'Eid al-Adha 2027' => ['2027-05-16', '2027-05-19'],
            'Ramadan 2028' => ['2028-01-28', '2028-02-25'],
            'Eid al-Adha 2028' => ['2028-05-05', '2028-05-08'],
        ];
        foreach ($old as $name => [$from, $to]) {
            DB::table('seasonal_themes')->where('name', $name)->update(['starts_on' => $from, 'ends_on' => $to]);
        }
        SeasonalThemes::forget();
    }
};
