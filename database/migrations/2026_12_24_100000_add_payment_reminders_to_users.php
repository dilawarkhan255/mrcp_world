<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reminders to students who signed up but have not bought a Qbank yet (App\Services\PaymentReminders). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('payment_reminders_sent')->default(0);
            $table->timestamp('payment_reminded_at')->nullable();
            $table->timestamp('reminders_off_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['payment_reminders_sent', 'payment_reminded_at', 'reminders_off_at']);
        });
    }
};
