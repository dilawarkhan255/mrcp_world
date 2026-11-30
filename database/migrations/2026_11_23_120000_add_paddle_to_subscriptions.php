<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Card payments through Paddle Billing: the Paddle transaction (txn_…) a subscription waits for. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('paddle_transaction_id', 64)->nullable()->unique()->after('payfast_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropUnique(['paddle_transaction_id']);
            $table->dropColumn('paddle_transaction_id');
        });
    }
};
