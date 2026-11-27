<?php

namespace App\Support;

final class VictoriaBoundary
{
    public static function contains(float $latitude, float $longitude): bool
    {
        $polygon = config('concerns.victoria_boundary', []);
        $count = count($polygon);

        if ($count < 3) {
            return false;
        }

        $inside = false;
        $previous = $count - 1;

        foreach ($polygon as $index => $point) {
            if (! is_array($point) || count($point) < 2 || ! isset($polygon[$previous][0], $polygon[$previous][1])) {
                return false;
            }

            [$pointLatitude, $pointLongitude] = $point;
            [$previousLatitude, $previousLongitude] = $polygon[$previous];

            if (self::isOnSegment(
                $latitude,
                $longitude,
                $pointLatitude,
                $pointLongitude,
                $previousLatitude,
                $previousLongitude
            )) {
                return true;
            }

            if (
                (($pointLatitude > $latitude) !== ($previousLatitude > $latitude))
                && $longitude < ($previousLongitude - $pointLongitude)
                    * ($latitude - $pointLatitude)
                    / ($previousLatitude - $pointLatitude)
                    + $pointLongitude
            ) {
                $inside = ! $inside;
            }

            $previous = $index;
        }

        return $inside;
    }

    private static function isOnSegment(
        float $latitude,
        float $longitude,
        float $latitudeA,
        float $longitudeA,
        float $latitudeB,
        float $longitudeB
    ): bool {
        $epsilon = 1.0e-10;
        $crossProduct = ($longitude - $longitudeA) * ($latitudeB - $latitudeA)
            - ($latitude - $latitudeA) * ($longitudeB - $longitudeA);

        return abs($crossProduct) <= $epsilon
            && $longitude >= min($longitudeA, $longitudeB) - $epsilon
            && $longitude <= max($longitudeA, $longitudeB) + $epsilon
            && $latitude >= min($latitudeA, $latitudeB) - $epsilon
            && $latitude <= max($latitudeA, $latitudeB) + $epsilon;
    }
}
