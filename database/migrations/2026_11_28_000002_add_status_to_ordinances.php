<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add status column if it does not exist
        if (! Schema::hasColumn('ordinances', 'status')) {
            Schema::table('ordinances', function (Blueprint $table) {
                $table->string('status')->default('Active')->after('published_by');
            });
        }

        // Migrate existing is_active values to status if column exists and is_active column exists
        if (Schema::hasColumn('ordinances', 'is_active') && Schema::hasColumn('ordinances', 'status')) {
            DB::table('ordinances')->where('is_active', true)->update(['status' => 'Active']);
            DB::table('ordinances')->where('is_active', false)->update(['status' => 'Inactive']);
        }

        // Drop the old is_active column if it exists
        if (Schema::hasColumn('ordinances', 'is_active')) {
            Schema::table('ordinances', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }

    public function down(): void
    {
        // Re-add is_active column if needed
        if (! Schema::hasColumn('ordinances', 'is_active')) {
            Schema::table('ordinances', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }
        // Drop status column if exists
        if (Schema::hasColumn('ordinances', 'status')) {
            Schema::table('ordinances', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};
