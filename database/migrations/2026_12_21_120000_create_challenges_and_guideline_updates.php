<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Challenge a friend (the same 10 MCQs for everyone who opens the link, with a scoreboard) and the
 * "Updated for current guidance" badge on MCQs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenges', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->json('question_ids');
            $table->timestamps();
        });

        Schema::create('challenge_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('practice_session_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['challenge_id', 'user_id']);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->date('guideline_updated_at')->nullable();
            $table->string('guideline_note', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['guideline_updated_at', 'guideline_note']);
        });
        Schema::dropIfExists('challenge_entries');
        Schema::dropIfExists('challenges');
    }
};
