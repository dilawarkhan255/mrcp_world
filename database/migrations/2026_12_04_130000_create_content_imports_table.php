<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Uploads of whole HTML files for the Extended Textbook and the Image Atlas,
 * read in the queue (ImportTextbookHtml, ImportAtlasHtml).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->foreignId('exam_id')->nullable()->constrained()->nullOnDelete();
            $table->json('paths');
            $table->json('options')->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('processed')->default(0);
            $table->unsignedInteger('imported')->default(0);
            $table->unsignedInteger('rejected')->default(0);
            $table->json('errors')->nullable();
            $table->text('failure')->nullable();
            $table->timestamps();
            $table->index(['type', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_imports');
    }
};
