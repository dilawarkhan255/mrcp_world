<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The visitor help chat on the public pages (App\Services\HelpChat): each conversation and its
 * messages, read by staff in Community → Help chats. No name, email or IP address is stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_chats', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->string('page', 200)->nullable();
            $table->string('first_message', 255)->nullable();
            $table->unsignedInteger('messages_count')->default(0);
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('help_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('help_chat_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10);
            $table->text('content');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_chat_messages');
        Schema::dropIfExists('help_chats');
    }
};
