<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Card payments through PayFast Pakistan: the order reference sent to PayFast
 * (basket id), PayFast's transaction id, and the amount actually charged
 * (PKR), next to the plan price in GBP. No card details are ever stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('payfast_basket_id', 64)->nullable()->unique()->after('stripe_payment_intent');
            $table->string('payfast_transaction_id', 100)->nullable()->index()->after('payfast_basket_id');
            $table->decimal('charged_amount', 12, 2)->nullable()->after('payfast_transaction_id');
            $table->string('charged_currency', 3)->nullable()->after('charged_amount');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropUnique(['payfast_basket_id']);
            $table->dropIndex(['payfast_transaction_id']);
            $table->dropColumn(['payfast_basket_id', 'payfast_transaction_id', 'charged_amount', 'charged_currency']);
        });
    }
};
