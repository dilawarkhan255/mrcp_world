<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A full mock exam is two mock sessions (Paper 1 and Paper 2) chosen together, so no MCQ repeats
 * between them. Paper 2 points to Paper 1 through full_exam_id; Paper 1 points to itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('full_exam_id')->nullable()->after('duration_seconds')->index();
            $table->unsignedTinyInteger('paper')->nullable()->after('full_exam_id');
        });
    }

    public function down(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->dropIndex(['full_exam_id']);
            $table->dropColumn(['full_exam_id', 'paper']);
        });
    }
};
