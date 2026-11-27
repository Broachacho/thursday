<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('concern_categories')) {
            $category = DB::table('concern_categories')->where('key', 'fire');
            $values = [
                'name' => 'Open or Dangerous Burning',
                'color' => '#8a5a00',
                'keywords_en' => json_encode(['burning', 'burn', 'fire', 'smoke', 'open burning', 'trash'], JSON_THROW_ON_ERROR),
                'is_active' => true,
                'updated_at' => now(),
            ];

            if ($category->exists()) {
                $category->update($values);
            } else {
                $category->insert(array_merge($values, [
                    'key' => 'fire',
                    'created_at' => now(),
                ]));
            }
        }

        if (Schema::hasTable('concerns') && Schema::hasColumn('concerns', 'assigned_to')) {
            $categoryKeys = ['litter', 'dumping', 'collection', 'flood', 'health', 'fire'];
            $reviewers = [
                'Municipal Environment and Natural Resources Office (MENRO)',
                'SB Committee on Environment (Chair: Hon. Raja G. Barber)',
            ];
            $assignment = implode('; ', $reviewers);

            DB::table('concerns')
                ->whereNull('assigned_to')
                ->select(['id', 'categories'])
                ->orderBy('id')
                ->chunkById(100, function ($concerns) use ($categoryKeys, $assignment) {
                    foreach ($concerns as $concern) {
                        $categories = json_decode($concern->categories, true, 512, JSON_THROW_ON_ERROR);

                        if (is_array($categories) && array_intersect($categories, $categoryKeys)) {
                            DB::table('concerns')
                                ->where('id', $concern->id)
                                ->whereNull('assigned_to')
                                ->update(['assigned_to' => $assignment]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('concern_categories')) {
            DB::table('concern_categories')
                ->where('key', 'fire')
                ->update(['is_active' => false, 'updated_at' => now()]);
        }

        if (Schema::hasTable('concerns') && Schema::hasColumn('concerns', 'assigned_to')) {
            DB::table('concerns')
                ->where('assigned_to', 'Municipal Environment and Natural Resources Office (MENRO); SB Committee on Environment (Chair: Hon. Raja G. Barber)')
                ->update(['assigned_to' => null]);
        }
    }
};
