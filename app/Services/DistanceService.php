<?php

namespace App\Services;

class DistanceService
{
    const EARTH_RADIUS_KM = 6371;
    const EARTH_RADIUS_NM = 3440.065; // Nautical Miles

    /**
     * Calculate Great-Circle Distance between two coordinates in Kilometers
     */
    public function calculate(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $lat1 = deg2rad($lat1);
        $lon1 = deg2rad($lon1);
        $lat2 = deg2rad($lat2);
        $lon2 = deg2rad($lon2);

        $dLat = $lat2 - $lat1;
        $dLon = $lon2 - $lon1;

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos($lat1) * cos($lat2) * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round(self::EARTH_RADIUS_KM * $c, 1);
    }

    /**
     * Calculate distance in Nautical Miles (standard maritime/aviation units)
     */
    public function calculateNauticalMiles(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        return round($this->calculate($lat1, $lon1, $lat2, $lon2) * 0.539957, 1);
    }
}
