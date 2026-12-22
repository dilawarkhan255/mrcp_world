<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One account, one person (App\Services\DeviceGuard): the devices a student uses (a browser cookie,
 * kept as a hash), their sign-ins with the country, and a "possibly shared" flag on the account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64);
            $table->string('name', 120);
            $table->char('country', 2)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->string('removed_by', 10)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'token_hash']);
            $table->index(['user_id', 'removed_at']);
        });

        Schema::create('device_logins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_device_id')->nullable()->constrained()->nullOnDelete();
            $table->char('country', 2)->nullable();
            $table->boolean('blocked')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->index(['user_id', 'created_at']);
            $table->index('created_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspicious_at')->nullable();
            $table->string('suspicious_reason', 255)->nullable();
            $table->index('suspicious_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['suspicious_at']);
            $table->dropColumn(['suspicious_at', 'suspicious_reason']);
        });
        Schema::dropIfExists('device_logins');
        Schema::dropIfExists('user_devices');
    }
};
