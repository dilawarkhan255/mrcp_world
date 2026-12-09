<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Suspicious actions on protected pages (Print Screen, capture shortcuts, developer tools, focus loss), per student. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('protection_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('page', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('protection_events');
    }
};
