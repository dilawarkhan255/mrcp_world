<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Check the file first": a CSV/XLSX upload can be read and validated without saving anything.
 * updates counts the valid rows whose code already exists (they would update an MCQ, not add one).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_imports', function (Blueprint $table) {
            $table->boolean('check_only')->default(false)->after('publish');
            $table->unsignedInteger('updates')->default(0)->after('rejected');
        });
    }

    public function down(): void
    {
        Schema::table('question_imports', function (Blueprint $table) {
            $table->dropColumn(['check_only', 'updates']);
        });
    }
};
