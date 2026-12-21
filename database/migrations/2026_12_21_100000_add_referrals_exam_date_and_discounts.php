<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refer a friend (users.referral_code, users.referred_by_id, referral_rewards), the student's
 * exam date (dashboard countdown) and Stripe discount codes on card payments.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 12)->nullable()->unique();
            $table->foreignId('referred_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('exam_date')->nullable();
        });

        // One reward per friend: the first card payment of a student who signed up with a link.
        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('friend_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('days');
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->decimal('discount_amount', 10, 2)->nullable();
            $table->string('promotion_code', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['discount_amount', 'promotion_code']);
        });
        Schema::dropIfExists('referral_rewards');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_id');
            $table->dropUnique(['referral_code']);
            $table->dropColumn(['referral_code', 'exam_date']);
        });
    }
};
