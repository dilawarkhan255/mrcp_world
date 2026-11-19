<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the student asked for access to start straight away and accepted
 * that this ends the 14-day right to cancel (UK Consumer Contracts
 * Regulations, digital content). Kept as a record for refund requests.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->timestamp('immediate_access_accepted_at')->nullable()->after('student_note');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('immediate_access_accepted_at');
        });
    }
};
