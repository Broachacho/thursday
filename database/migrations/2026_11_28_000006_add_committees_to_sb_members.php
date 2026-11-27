<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'committees')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('committees')->nullable()->after('employee_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'committees')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('committees');
            });
        }
    }
};
