<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('ordinances')
            ->where('status', 'Draft')
            ->update(['status' => 'Pending effectivity']);
    }

    public function down(): void
    {
        // Pending effectivity already existed, so the converted rows cannot be safely identified for rollback.
    }
};
