<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_ASSIGNMENT = 'Municipal Environment and Natural Resources Office (MENRO); SB Committee on Environment (Chair: Hon. Raja G. Barber)';
    private const CURRENT_ASSIGNMENT = 'Municipal Environment and Natural Resources Office (MENRO); Committee on Environmental Protection, Natural Resources, and Solid Waste Management';

    public function up(): void
    {
        if (Schema::hasTable('concerns') && Schema::hasColumn('concerns', 'assigned_to')) {
            DB::table('concerns')
                ->where('assigned_to', self::LEGACY_ASSIGNMENT)
                ->update(['assigned_to' => self::CURRENT_ASSIGNMENT]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('concerns') && Schema::hasColumn('concerns', 'assigned_to')) {
            DB::table('concerns')
                ->where('assigned_to', self::CURRENT_ASSIGNMENT)
                ->update(['assigned_to' => self::LEGACY_ASSIGNMENT]);
        }
    }
};
