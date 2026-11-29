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
    public function getRealtimeTelemetry(Shipment $shipment): array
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
        // Prioritize actual recorded coordinates on the shipment model for strict map-data consistency
        if ($shipment->current_latitude !== null && $shipment->current_longitude !== null) {
            $currLat = (float) $shipment->current_latitude;
            $currLng = (float) $shipment->current_longitude;

            $totalDist = max(0.001, sqrt(pow($destLat - $originLat, 2) + pow($destLng - $originLng, 2)));
            $coveredDist = sqrt(pow($currLat - $originLat, 2) + pow($currLng - $originLng, 2));
            $ratio = min(0.99, max(0.05, $coveredDist / $totalDist));
        } else {
            // Calculate progress based on time elapsed vs total transit schedule
            $departure = $shipment->actual_departure ?? $shipment->expected_departure;
            $arrival = $shipment->estimated_arrival ?? $shipment->expected_arrival;

            $totalMinutes = max(1, $departure->diffInMinutes($arrival));
            $elapsedMinutes = $departure->diffInMinutes(now(), false);

            $ratio = min(0.92, max(0.08, $elapsedMinutes / $totalMinutes));

            // Slight micro-jitter based on current second so the user sees live simulated pulse on each ping
            $microJitter = (sin(now()->timestamp / 5) * 0.005);
            $ratio = min(0.95, max(0.05, $ratio + $microJitter));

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
