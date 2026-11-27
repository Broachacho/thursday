<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_victoria_masterlist')->default(false)->after('must_change_password');
        });

        // Preserve prior CSV imports; other existing citizen accounts remain off the masterlist.
        DB::table('users')
            ->where('role', 'citizen')
            ->whereIn('username', DB::table('audit_logs')
                ->select('detail')
                ->where('type', 'audit')
                ->where('event', 'Citizen account imported'))
            ->update(['is_victoria_masterlist' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_victoria_masterlist');
        });
    }
};
