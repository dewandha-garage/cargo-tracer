<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\Location;
use App\Services\LiveTelemetryService;
use App\Services\CurrencyService;
use App\Services\CountryFlagService;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LiveTrackingController extends Controller
{
    public function __construct(
        protected LiveTelemetryService $telemetryService,
        protected CurrencyService $currencyService,
        protected TrackingService $trackingService
    ) {}

    /**
     * Define reference maritime hazard zones (Demonstration / Sample Data for Academic Simulation).
     * Clearly labeled as sample simulation data, not active real-time meteorology.
     */
    public function getActiveStormZones(): array
    {
        return [
            [
                'id' => 'HAZARD-WPAC-SAMPLE',
                'name' => 'Western Pacific High-Sea Wave Front (DEMO / SAMPLE)',
                'is_sample' => true,
                'lat' => 22.8,
                'lng' => 126.5,
                'radius_km' => 450,
                'wind_kts' => 78,
                'wave_height_m' => 6.2,
                'severity' => 'HIGH',
                'color' => '#f43f5e',
                'affected_corridors' => 'Shenzhen ↔ Tokyo ↔ Taipei ↔ Los Angeles',
            ],
            [
                'id' => 'HAZARD-NATL-SAMPLE',
                'name' => 'North Atlantic Deep Low Front (DEMO / SAMPLE)',
                'is_sample' => true,
                'lat' => 46.5,
                'lng' => -28.0,
                'radius_km' => 520,
                'wind_kts' => 54,
                'wave_height_m' => 4.8,
                'severity' => 'MEDIUM',
                'color' => '#f59e0b',
                'affected_corridors' => 'Rotterdam ↔ New York / US East Coast',
            ],
            [
                'id' => 'HAZARD-IND-SAMPLE',
                'name' => 'Arabian Sea Monsoon Trough (DEMO / SAMPLE)',
                'is_sample' => true,
                'lat' => 15.2,
                'lng' => 64.0,
                'radius_km' => 380,
                'wind_kts' => 42,
                'wave_height_m' => 3.5,
                'severity' => 'MEDIUM',
                'color' => '#38bdf8',
                'affected_corridors' => 'Singapore ↔ Suez / Mediterranean Trade',
            ],
        ];
    }

    /**
     * View Global Fleet Live Tracking Radar Map
     */
    public function index()
    {
        $user = Auth::user();
        $query = Shipment::with(['origin', 'destination', 'carrier', 'customer']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $shipments = $query->get();
        $stormZones = $this->getActiveStormZones();
        $locations = Location::withCount([
            'originShipments as active_outbound' => function ($q) {
                $q->where('status', 'IN_TRANSIT');
            },
            'destinationShipments as active_inbound' => function ($q) {
                $q->where('status', 'IN_TRANSIT');
            }
        ])->get()->map(function ($loc) {
            $loc->flag = CountryFlagService::emoji($loc->country_code);
            return $loc;
        });

        return view('tracking.live_radar', compact('shipments', 'stormZones', 'locations'));
    }

    /**
     * AJAX/API endpoint for real-time live GPS polling
     */
    public function pollFleet(Request $request)
    {
        $user = $request->user();
        $query = Shipment::with(['origin', 'destination', 'carrier', 'customer']);

        if ($user && $user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $stormZones = $this->getActiveStormZones();

        $shipments = $query->get()->map(function ($s) use ($stormZones) {
            $telemetry = $this->telemetryService->getRealtimeTelemetry($s);

            // Check if vessel intersects with any storm zone
            $inStorm = null;
            foreach ($stormZones as $storm) {
                $dist = $this->haversineDistance($telemetry['latitude'], $telemetry['longitude'], $storm['lat'], $storm['lng']);
                if ($dist <= $storm['radius_km']) {
                    $inStorm = $storm;
                    break;
                }
            }

            return [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'cargo_type' => $s->cargo_type,
                'status' => $s->status,
                'is_delayed' => $s->is_delayed,
                'delay_hours' => $s->delay_hours,
                'delay_severity' => $s->delay_severity,
                'currency' => $s->currency,
                'total_transaction_formatted' => $this->currencyService->format($s->total_transaction_amount, $s->currency),
                'carrier_name' => $s->carrier->name,
                'carrier_code' => $s->carrier->code,
                'carrier_type' => $s->carrier->type,
                'origin' => [
                    'id' => $s->origin->id,
                    'code' => $s->origin->code,
                    'name' => $s->origin->name,
                    'city' => $s->origin->city,
                    'country' => $s->origin->country,
                    'country_code' => $s->origin->country_code,
                    'flag' => CountryFlagService::emoji($s->origin->country_code),
                    'lat' => (float) $s->origin->latitude,
                    'lng' => (float) $s->origin->longitude,
                ],
                'destination' => [
                    'id' => $s->destination->id,
                    'code' => $s->destination->code,
                    'name' => $s->destination->name,
                    'city' => $s->destination->city,
                    'country' => $s->destination->country,
                    'country_code' => $s->destination->country_code,
                    'flag' => CountryFlagService::emoji($s->destination->country_code),
                    'lat' => (float) $s->destination->latitude,
                    'lng' => (float) $s->destination->longitude,
                ],
                'telemetry' => $telemetry,
                'storm_impact' => $inStorm,
            ];
        });

        $locations = Location::all()->map(function ($loc) {
            $outbound = Shipment::where('origin_id', $loc->id)->where('status', 'IN_TRANSIT')->count();
            $inbound = Shipment::where('destination_id', $loc->id)->where('status', 'IN_TRANSIT')->count();
            return [
                'id' => $loc->id,
                'code' => $loc->code,
                'name' => $loc->name,
                'city' => $loc->city,
                'country' => $loc->country,
                'country_code' => $loc->country_code,
                'type' => $loc->type,
                'lat' => (float) $loc->latitude,
                'lng' => (float) $loc->longitude,
                'flag' => CountryFlagService::emoji($loc->country_code),
                'active_outbound' => $outbound,
                'active_inbound' => $inbound,
                'active_total' => $outbound + $inbound,
            ];
        });

        return response()->json([
            'status' => 'success',
            'timestamp' => now()->toIso8601String(),
            'active_vessels_count' => $shipments->where('status', 'IN_TRANSIT')->count(),
            'storm_zones' => $stormZones,
            'locations' => $locations,
            'data' => $shipments,
        ]);
    }

    /**
     * Interactive Waypoint Advancement Simulator (Demonstration Feature for UAS)
     */
    public function advanceWaypoint(Request $request, $id)
    {
        $shipment = Shipment::with(['origin', 'destination'])->findOrFail($id);

        if ($shipment->status !== 'IN_TRANSIT') {
            return response()->json([
                'status' => 'error',
                'message' => 'Waypoint advancement is only available for active IN_TRANSIT consignments.',
            ], 422);
        }

        return DB::transaction(function () use ($shipment) {
            // Advance ship position towards destination by +18%
            $origLat = (float) $shipment->origin->latitude;
            $origLng = (float) $shipment->origin->longitude;
            $destLat = (float) $shipment->destination->latitude;
            $destLng = (float) $shipment->destination->longitude;

            $curLat = (float) ($shipment->current_latitude ?? $origLat);
            $curLng = (float) ($shipment->current_longitude ?? $origLng);

            // Interpolate forward step
            $newLat = round($curLat + ($destLat - $curLat) * 0.18, 5);
            $newLng = round($curLng + ($destLng - $curLng) * 0.18, 5);
            $newSpeed = max(14.0, (float)$shipment->speed_knots + rand(-1, 2));

            // Log tracking waypoint checkpoint using TrackingService
            $this->trackingService->recordEvent($shipment, [
                'event_type' => 'IN_TRANSIT_CHECKPOINT',
                'status_code' => 'IN_TRANSIT',
                'location_name' => "AIS Sea Corridor @ {$newLat}°, {$newLng}°",
                'latitude' => $newLat,
                'longitude' => $newLng,
                'speed_knots' => $newSpeed,
                'description' => "Waypoint position verified via satellite telemetry AIS fix. Speed: {$newSpeed} kts.",
                'event_time' => now(),
            ], Auth::user());

            return response()->json([
                'status' => 'success',
                'message' => "Consignment {$shipment->shipment_number} advanced to [{$newLat}, {$newLng}].",
                'new_coordinates' => ['lat' => $newLat, 'lng' => $newLng],
            ]);
        });
    }

    /**
     * Single shipment live radar telemetry
     */
    public function pollShipment(Request $request, $id)
    {
        $user = $request->user();
        $shipment = Shipment::with(['origin', 'destination', 'carrier'])->findOrFail($id);

        if ($user && $user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $telemetry = $this->telemetryService->getRealtimeTelemetry($shipment);

        return response()->json([
            'status' => 'success',
            'shipment_number' => $shipment->shipment_number,
            'telemetry' => $telemetry,
            'currency_breakdown' => [
                'currency' => $shipment->currency,
                'exchange_rate_to_usd' => (float) ($shipment->exchange_rate_to_usd ?? 1.0),
                'freight_cost' => $this->currencyService->format($shipment->freight_cost, $shipment->currency),
                'insurance_cost' => $this->currencyService->format($shipment->insurance_cost, $shipment->currency),
                'customs_duty' => $this->currencyService->format($shipment->customs_duty_cost, $shipment->currency),
                'total_amount' => $this->currencyService->format($shipment->total_transaction_amount, $shipment->currency),
                'usd_equivalent' => '$ ' . number_format($this->currencyService->convertShipmentToUsd($shipment), 2),
            ]
        ]);
    }

    private function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadiusKm * $c;
    }
}
