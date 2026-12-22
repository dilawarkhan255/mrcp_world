<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the admin reports: Sales (subscriptions by activation date) and Visitors
 * (sign-ups by account date). Adding an index changes no data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->index(['activated_at', 'id'], 'subscriptions_activated_index');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->index('created_at', 'users_created_index');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex('subscriptions_activated_index');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_created_index');
        });
    }
};
