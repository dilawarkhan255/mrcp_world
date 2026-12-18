<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An optional own message for a seasonal greeting strip; empty uses the theme's default. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seasonal_themes', function (Blueprint $table) {
            $table->string('message', 160)->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('seasonal_themes', function (Blueprint $table) {
            $table->dropColumn('message');
        });
    }
};
