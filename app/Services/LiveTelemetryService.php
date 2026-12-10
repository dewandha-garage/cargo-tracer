<?php

namespace App\Services;

use App\Models\Shipment;
use Carbon\Carbon;

class LiveTelemetryService
{
    /**
     * Calculate simulated real-time telemetry coordinates interpolated between origin, checkpoints, and destination.
     * Generates simulated movement, speed (knots), heading, and vessel status for academic demo and inspection.
     * Explicitly labeled as simulated telemetry (not live commercial hardware GPS/AIS).
     */
    public function getRealtimeTelemetry(Shipment $shipment, bool $liveProgression = false): array
    {
        $originLat = (float) $shipment->origin->latitude;
        $originLng = (float) $shipment->origin->longitude;
        $destLat = (float) $shipment->destination->latitude;
        $destLng = (float) $shipment->destination->longitude;

        if ($shipment->status === 'DELIVERED') {
            return [
                'latitude' => $destLat,
                'longitude' => $destLng,
                'speed_knots' => 0.0,
                'heading_degrees' => 0.0,
                'progress_percent' => 100.0,
                'status_label' => 'Arrived & Moored at Berth (Simulated)',
                'vessel_or_flight' => $shipment->carrier->type === 'AIR' ? 'Flight Completed (Simulated)' : 'Moored at Port Terminal (Simulated)',
                'is_simulated' => true,
                'telemetry_mode' => 'SIMULATED_DEMO',
                'last_ping' => now()->toIso8601String(),
            ];
        }

        if (in_array($shipment->status, ['CREATED', 'BOOKED'])) {
            return [
                'latitude' => $originLat,
                'longitude' => $originLng,
                'speed_knots' => 0.0,
                'heading_degrees' => 0.0,
                'progress_percent' => 0.0,
                'status_label' => 'At Origin Terminal Gate (Simulated)',
                'vessel_or_flight' => 'Awaiting Boarding Clearance (Simulated)',
                'is_simulated' => true,
                'telemetry_mode' => 'SIMULATED_DEMO',
                'last_ping' => now()->toIso8601String(),
            ];
        }

        // For IN_TRANSIT or PICKED_UP:
        // Compute real-time schedule progress based on exact seconds elapsed between departure and arrival
        $departure = $shipment->actual_departure ?? $shipment->expected_departure ?? now()->subHours(6);
        $arrival = $shipment->estimated_arrival ?? $shipment->expected_arrival ?? now()->addDays(3);
        $totalSeconds = max(60, $departure->diffInSeconds($arrival));
        $elapsedSeconds = max(0, $departure->diffInSeconds(now(), false));
        $timeRatio = min(0.98, max(0.02, $elapsedSeconds / $totalSeconds));

        if ($shipment->current_latitude !== null && $shipment->current_longitude !== null && !$liveProgression) {
            $currLat = (float) $shipment->current_latitude;
            $currLng = (float) $shipment->current_longitude;

            $totalDist = max(0.001, sqrt(pow($destLat - $originLat, 2) + pow($destLng - $originLng, 2)));
            $coveredDist = sqrt(pow($currLat - $originLat, 2) + pow($currLng - $originLng, 2));
            $ratio = min(0.99, max(0.05, $coveredDist / $totalDist));
        } else {
            $baseRatio = $timeRatio;

            if ($shipment->current_latitude !== null && $shipment->current_longitude !== null) {
                $dbLat = (float) $shipment->current_latitude;
                $dbLng = (float) $shipment->current_longitude;
                $totalDist = max(0.001, sqrt(pow($destLat - $originLat, 2) + pow($destLng - $originLng, 2)));
                $coveredDist = sqrt(pow($dbLat - $originLat, 2) + pow($dbLng - $originLng, 2));
                $dbRatio = min(0.95, max(0.02, $coveredDist / $totalDist));
                $baseRatio = max($dbRatio, $timeRatio);
            }

            // Continuous real-time progression along the remaining corridor so vessels visibly advance on every poll
            $isAir = $shipment->carrier->type === 'AIR';
            $cycleSeconds = $isAir ? 180 : 360; // Air moves faster than sea along visible corridor
            $remaining = max(0.04, 0.98 - $baseRatio);
            $liveOffset = (((now()->timestamp + ($shipment->id * 29)) % $cycleSeconds) / $cycleSeconds) * min(0.30, $remaining);
            $ratio = min(0.98, max(0.03, $baseRatio + $liveOffset));

            $currLat = round($originLat + ($destLat - $originLat) * $ratio, 5);
            $currLng = round($originLng + ($destLng - $originLng) * $ratio, 5);
        }

        // Heading angle calculation
        $deltaLng = deg2rad($destLng - $originLng);
        $y = sin($deltaLng) * cos(deg2rad($destLat));
        $x = cos(deg2rad($originLat)) * sin(deg2rad($destLat)) - sin(deg2rad($originLat)) * cos(deg2rad($destLat)) * cos($deltaLng);
        $heading = round((rad2deg(atan2($y, $x)) + 360) % 360, 1);

        $isAir = $shipment->carrier->type === 'AIR';
        $defaultSpeed = $isAir ? (460 + round(sin(now()->timestamp) * 15, 1)) : (19.4 + round(sin(now()->timestamp) * 1.5, 1));
        $speed = $shipment->speed_knots ? (float) $shipment->speed_knots : $defaultSpeed;

        return [
            'latitude' => $currLat,
            'longitude' => $currLng,
            'speed_knots' => $speed,
            'heading_degrees' => $heading,
            'progress_percent' => round($ratio * 100, 1),
            'status_label' => $isAir ? "Cruising at 34,000 ft ({$speed} kts - Simulated)" : "Active Maritime Propulsion ({$speed} kts - Simulated)",
            'vessel_or_flight' => $isAir ? "Air Cargo Flight (Simulated)" : "Container Vessel {$shipment->carrier->name} (Simulated)",
            'is_simulated' => true,
            'telemetry_mode' => 'SIMULATED_DEMO',
            'last_ping' => now()->toIso8601String(),
        ];
    }
}
