<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('concern_categories')) {
            DB::table('concern_categories')
                ->whereIn('key', ['road', 'fire'])
                ->update(['is_active' => false, 'updated_at' => now()]);

            DB::table('concern_categories')
                ->where('key', 'flood')
                ->update(['name' => 'Drainage & Waterway Obstruction / Flooding', 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('concern_categories')) {
            DB::table('concern_categories')
                ->whereIn('key', ['road', 'fire'])
                ->update(['is_active' => true, 'updated_at' => now()]);

            DB::table('concern_categories')
                ->where('key', 'flood')
                ->update(['name' => 'Drainage & Flooding', 'updated_at' => now()]);
        }
    }
};
