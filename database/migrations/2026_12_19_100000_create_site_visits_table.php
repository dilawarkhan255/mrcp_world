<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visitor statistics for the admin panel (App\Http\Middleware\RecordVisit): one row per visitor
 * a day, under a code that changes every day. No IP address is stored. Accounts keep the country
 * and source of the visit they signed up in, so subscribers can be counted by country and source.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->date('visited_on');
            $table->char('visitor', 20);
            $table->char('country', 2)->nullable();
            $table->string('source', 40);
            $table->string('referrer_host', 120)->nullable();
            $table->string('utm_campaign', 80)->nullable();
            $table->string('landing_path', 190);
            $table->string('device', 10);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['visited_on', 'visitor']);
            $table->index(['visited_on', 'country']);
            $table->index(['visited_on', 'source']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->char('signup_country', 2)->nullable()->after('timezone');
            $table->string('signup_source', 40)->nullable()->after('signup_country');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['signup_country', 'signup_source']);
        });
        Schema::dropIfExists('site_visits');
    }
};
