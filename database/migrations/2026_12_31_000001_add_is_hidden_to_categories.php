<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A subject can be hidden from students and visitors (test subjects, the upload bin): its MCQs are
 * left out of every student page and public count. Additive: dropping the column undoes it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_hidden')->default(false)->after('sort_order');
        });

        // The upload bin and local test subjects start hidden; nothing else changes.
        DB::table('categories')->where('slug', 'unsorted-pdf-import')
            ->orWhere('name', 'like', 'Unsorted (%')->orWhere('name', 'like', '%(local test)%')
            ->update(['is_hidden' => true]);
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_hidden');
        });
    }
};
