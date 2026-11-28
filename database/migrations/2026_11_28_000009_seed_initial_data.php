<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/** Seeds the first admin, role permissions, categories and ordinances once, on the first deploy to a fresh database. */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('db:seed', ['--force' => true]);
    }

    public function down(): void {}
};
