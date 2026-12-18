<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The calendar of seasonal themes on the public pages (App\Support\SeasonalThemes).
 * A new table, filled with the starting calendar; nothing existing is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seasonal_themes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('theme', 20);
            $table->date('starts_on');
            $table->date('ends_on');
            // Yearly: only the day and month count (Winter, Christmas, New Year). Otherwise these exact dates (Ramadan, Eid).
            $table->boolean('repeats_yearly')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        $now = now();
        $expected = 'Expected date: check it after the moon sighting and correct it if needed.';
        $rows = [
            ['Winter', 'winter', '2026-12-01', '2027-02-28', true, null],
            ['Christmas', 'christmas', '2026-12-24', '2026-12-26', true, null],
            ['New Year', 'new-year', '2026-12-31', '2027-01-02', true, null],
            ['Ramadan 2027', 'ramadan', '2027-02-08', '2027-03-08', false, $expected],
            ['Eid al-Fitr 2027', 'eid', '2027-03-09', '2027-03-12', false, $expected],
            ['Eid al-Adha 2027', 'eid', '2027-05-16', '2027-05-19', false, $expected],
            ['Ramadan 2028', 'ramadan', '2028-01-28', '2028-02-25', false, $expected],
            ['Eid al-Fitr 2028', 'eid', '2028-02-26', '2028-02-29', false, $expected],
            ['Eid al-Adha 2028', 'eid', '2028-05-05', '2028-05-08', false, $expected],
        ];
        DB::table('seasonal_themes')->insert(array_map(fn (array $row): array => [
            'name' => $row[0], 'theme' => $row[1], 'starts_on' => $row[2], 'ends_on' => $row[3],
            'repeats_yearly' => $row[4], 'is_active' => true, 'notes' => $row[5], 'created_at' => $now, 'updated_at' => $now,
        ], $rows));
    }

    public function down(): void
    {
        Schema::dropIfExists('seasonal_themes');
    }
};
