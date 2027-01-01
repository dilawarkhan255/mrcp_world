<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Strict exam mode for mocks (2027-01-01): leaving the exam screen once gives a warning, the
 * second time the mock fails. Only adds columns; existing sessions stay as they were (not strict).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->boolean('strict')->default(false)->after('paper');
            $table->unsignedTinyInteger('strict_warnings')->default(0)->after('strict');
            $table->timestamp('strict_left_at')->nullable()->after('strict_warnings');
            $table->timestamp('failed_at')->nullable()->after('strict_left_at');
            $table->string('failed_reason', 40)->nullable()->after('failed_at');
        });
    }

    public function down(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->dropColumn(['strict', 'strict_warnings', 'strict_left_at', 'failed_at', 'failed_reason']);
        });
    }
};
