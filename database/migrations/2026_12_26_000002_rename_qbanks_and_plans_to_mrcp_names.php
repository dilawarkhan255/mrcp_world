<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One name everywhere (owner's choice, 2026-12-26): "MRCP 1 Qbank" and "MRCP 2 Qbank",
 * like the exams, instead of "MRCPWorld 1/2 Qbank" for the Qbanks and their plans.
 * A Qbank or plan an admin has named otherwise is left alone.
 */
return new class extends Migration
{
    /** @var array<string, string> old name => new name */
    private const NAMES = [
        'MRCPWorld 1 Qbank' => 'MRCP 1 Qbank',
        'MRCPWorld 2 Qbank' => 'MRCP 2 Qbank',
    ];

    public function up(): void
    {
        foreach (self::NAMES as $old => $new) {
            DB::table('qbanks')->where('name', $old)->update(['name' => $new, 'updated_at' => now()]);
            DB::table('plans')->where('name', $old)->update(['name' => $new, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (self::NAMES as $old => $new) {
            DB::table('qbanks')->where('name', $new)->update(['name' => $old]);
            DB::table('plans')->where('name', $new)->update(['name' => $old]);
        }
    }
};
