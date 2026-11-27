<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $samples = [
            'Ordinance No. 2021-004' => 'Illegal Dumping Prevention Ordinance',
            'Ordinance No. 2022-015' => 'Anti-Littering Ordinance',
            'Ordinance No. 2023-007' => 'Drainage and Veterinary Protection Ordinance',
            'Ordinance No. 2024-012' => 'Solid Waste Management Ordinance',
            'Ordinance No. 2024-020' => 'Dengue Prevention and Sanitation Ordinance',
        ];

        foreach ($samples as $number => $title) {
            DB::table('ordinances')->where('number', $number)->where('title', $title)->delete();
        }
    }

    public function down(): void
    {
        throw new LogicException('Deleted sample ordinances and their concern matches cannot be restored by rollback.');
    }
};
