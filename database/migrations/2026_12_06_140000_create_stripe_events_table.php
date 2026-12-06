<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Log of the signed Stripe webhook events (admin: Users and billing → Stripe webhook log). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stripe_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('type', 100)->index();
            $table->string('object_id')->nullable()->index();
            $table->string('status', 20)->index();
            $table->text('message')->nullable();
            $table->unsignedSmallInteger('attempts')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_events');
    }
};
