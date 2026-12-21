<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Normal lab values move from a file in the code to the database, so admins edit them in
 * Content → Lab values. The ranges shown until now (database/data/lab-values.json) are
 * copied in, so students see the same list on the day this runs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_value_groups', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('lab_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_value_group_id')->constrained()->cascadeOnDelete();
            $table->string('test', 160);
            $table->string('range', 80);
            $table->string('unit', 40)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['lab_value_group_id', 'sort_order']);
        });

        $file = database_path('data/lab-values.json');
        if (! is_file($file)) {
            return;
        }
        $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $now = now();
        foreach ($data['groups'] as $groupIndex => $group) {
            $groupId = DB::table('lab_value_groups')->insertGetId([
                'title' => $group['title'],
                'sort_order' => ($groupIndex + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $rows = [];
            foreach ($group['items'] as $itemIndex => $item) {
                $rows[] = [
                    'lab_value_group_id' => $groupId,
                    'test' => $item['test'],
                    'range' => $item['range'],
                    'unit' => ($item['unit'] ?? '') !== '' ? $item['unit'] : null,
                    'sort_order' => ($itemIndex + 1) * 10,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('lab_values')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_values');
        Schema::dropIfExists('lab_value_groups');
    }
};
