<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PREVIOUS_COORDINATES = [
        'San Cristobal' => [13.161, 121.315],
        'Villa Cerveza' => [13.125, 121.321],
    ];

    private const CORRECTED_COORDINATES = [
        'San Cristobal' => [13.1331083, 121.2673554],
        'Villa Cerveza' => [13.1118377, 121.1719357],
    ];

    public function up(): void
    {
        $this->replaceCoordinates(self::PREVIOUS_COORDINATES, self::CORRECTED_COORDINATES);
    }

    public function down(): void
    {
        $this->replaceCoordinates(self::CORRECTED_COORDINATES, self::PREVIOUS_COORDINATES);
    }

    private function replaceCoordinates(array $from, array $to): void
    {
        foreach ($from as $name => [$latitude, $longitude]) {
            [$newLatitude, $newLongitude] = $to[$name];

            DB::table('barangays')
                ->where('name', $name)
                ->where('latitude', $latitude)
                ->where('longitude', $longitude)
                ->update([
                    'latitude' => $newLatitude,
                    'longitude' => $newLongitude,
                    'updated_at' => now(),
                ]);
        }
    }
};
