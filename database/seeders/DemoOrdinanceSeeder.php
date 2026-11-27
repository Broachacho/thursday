<?php

namespace Database\Seeders;

use App\Models\Ordinance;
use Illuminate\Database\Seeder;

/** Removes obsolete placeholder ordinances from the register. */
class DemoOrdinanceSeeder extends Seeder
{
    /** Run with: php artisan db:seed --class=DemoOrdinanceSeeder */
    public function run(): void
    {
        Ordinance::where('number', 'like', 'DEMO-%')->delete();
    }
}