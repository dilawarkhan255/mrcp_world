<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The exam (Qbank) a student last worked in. The chosen exam lives in the
 * session, which ends at logout or when it expires; this column brings the
 * same exam back at the next login. Only adds a nullable column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('last_exam_id')->nullable()->after('timezone')->constrained('exams')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('last_exam_id');
        });
    }
};
