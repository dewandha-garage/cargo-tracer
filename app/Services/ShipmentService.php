<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Location;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Illuminate\Support\Str;

class ShipmentService
{
    public function __construct(
        protected EtaService $etaService,
        protected TrackingService $trackingService,
        protected DistanceService $distanceService,
        protected RiskService $riskService,
        protected ExternalWeatherService $weatherService,
        protected CurrencyService $currencyService
    ) {}

    public function canTransition(string $currentStatus, string $newStatus): bool
    {
        if ($currentStatus === $newStatus) {
            return true;
        }
        return app(ShipmentLifecycleService::class)->canTransition($currentStatus, $newStatus);
    }

    public function createShipment(array $data, array $items = [], ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($data, $items, $actor) {
            $shipmentNumber = $data['shipment_number'] ?? 'CTX-' . date('Y') . '-' . strtoupper(Str::random(6));

            $expectedDeparture = \Carbon\Carbon::parse($data['expected_departure']);
            $expectedArrival = \Carbon\Carbon::parse($data['expected_arrival']);
            $estimatedArrival = isset($data['estimated_arrival']) ? \Carbon\Carbon::parse($data['estimated_arrival']) : $expectedArrival;

            if ($expectedArrival->lte($expectedDeparture)) {
                throw new InvalidArgumentException(
                    "Expected arrival ({$expectedArrival->toDateTimeString()}) must be strictly after expected departure ({$expectedDeparture->toDateTimeString()})."
                );
            }

            if ($estimatedArrival->lt($expectedDeparture)) {
                throw new InvalidArgumentException(
                    "Estimated arrival ({$estimatedArrival->toDateTimeString()}) cannot be earlier than expected departure ({$expectedDeparture->toDateTimeString()})."
                );
            }

            $delayAssessment = $this->etaService->evaluateDelay($expectedArrival, $estimatedArrival);

            // Great-circle distance calculation
            $origin = Location::findOrFail($data['origin_id']);
            $destination = Location::findOrFail($data['destination_id']);
            $distKm = $this->distanceService->calculate($origin->latitude, $origin->longitude, $destination->latitude, $destination->longitude);
            $distNm = $this->distanceService->calculateNauticalMiles($origin->latitude, $origin->longitude, $destination->latitude, $destination->longitude);

            // Estimated CO2 emissions: approx 0.00015 tonnes per tonne-km
            $totalTonnage = ($data['total_weight_kg'] ?? 1000) / 1000;
            $co2Est = round($distKm * $totalTonnage * 0.00012, 2);

            // Multi-factor Risk Calculation
            $weather = $this->weatherService->getWeather($origin->latitude, $origin->longitude);
            $risk = $this->riskService->calculate(
                $weather['available'] ? ['rain' => 0, 'wind_speed_10m' => $weather['wind_speed_kmh'] ?? 15] : null,
                ['rate' => 1.0],
                ['inflation' => 3.2],
                [['title' => 'Port shipping corridor transit active', 'description' => 'Normal operations']]
            );

            // Multi-currency calculation
            $currency = strtoupper($data['currency'] ?? 'USD');
            if (!isset(CurrencyService::SUPPORTED_CURRENCIES[$currency])) {
                $currency = 'USD';
            }

            // Determine exchange rate to USD
            if (isset($data['exchange_rate_to_usd']) && is_numeric($data['exchange_rate_to_usd']) && (float)$data['exchange_rate_to_usd'] > 0) {
                $exchangeRateToUsd = (float) $data['exchange_rate_to_usd'];
            } elseif ($currency === 'USD') {
                $exchangeRateToUsd = 1.0;
            } else {
                $exchangeRateToUsd = $this->currencyService->getRateToUsd($currency);
            }

            // Base pricing benchmarks in USD
            $baseFreightUsd = round($distKm * 2.5, 2);
            $baseInsuranceUsd = round(($data['declared_value_usd'] ?? 50000) * 0.005, 2);
            $baseDutyUsd = round(($data['declared_value_usd'] ?? 50000) * 0.02, 2);

            // Calculate cost components consistently in the shipment's selected currency:
            // amount_in_currency = usd_amount / exchangeRateToUsd
            if (isset($data['freight_cost']) && is_numeric($data['freight_cost'])) {
                $freightCost = (float) $data['freight_cost'];
            } else {
                $freightCost = ($currency === 'USD') ? $baseFreightUsd : ($exchangeRateToUsd > 0 ? round($baseFreightUsd / $exchangeRateToUsd, 2) : $baseFreightUsd);
            }

            if (isset($data['insurance_cost']) && is_numeric($data['insurance_cost'])) {
                $insuranceCost = (float) $data['insurance_cost'];
            } else {
                $insuranceCost = ($currency === 'USD') ? $baseInsuranceUsd : ($exchangeRateToUsd > 0 ? round($baseInsuranceUsd / $exchangeRateToUsd, 2) : $baseInsuranceUsd);
            }

            if (isset($data['customs_duty_cost']) && is_numeric($data['customs_duty_cost'])) {
                $dutyCost = (float) $data['customs_duty_cost'];
            } else {
                $dutyCost = ($currency === 'USD') ? $baseDutyUsd : ($exchangeRateToUsd > 0 ? round($baseDutyUsd / $exchangeRateToUsd, 2) : $baseDutyUsd);
            }

            $totalTransaction = round($freightCost + $insuranceCost + $dutyCost, 2);

            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_id' => $data['origin_id'],
                'destination_id' => $data['destination_id'],
                'distance_km' => $distKm,
                'distance_nm' => $distNm,
                'cargo_type' => $data['cargo_type'] ?? 'Consumer Electronics & Microchips',
                'total_weight_kg' => $data['total_weight_kg'] ?? 0,
                'total_volume_cbm' => $data['total_volume_cbm'] ?? 0,
                'declared_value_usd' => $data['declared_value_usd'] ?? 0,
                'currency' => $currency,
                'exchange_rate_to_usd' => $exchangeRateToUsd,
                'freight_cost' => $freightCost,
                'insurance_cost' => $insuranceCost,
                'customs_duty_cost' => $dutyCost,
                'total_transaction_amount' => $totalTransaction,
                'status' => 'CREATED',
                'expected_departure' => $data['expected_departure'],
                'expected_arrival' => $expectedArrival,
                'estimated_arrival' => $estimatedArrival,
                'is_delayed' => $delayAssessment['is_delayed'],
                'delay_hours' => $delayAssessment['delay_hours'],
                'delay_severity' => $delayAssessment['delay_severity'],
                'delay_reason' => $delayAssessment['delay_reason'],
                'risk_score' => $risk['total'],
                'risk_level' => $risk['level'],
                'risk_recommendation' => $risk['recommendation'],
                'estimated_co2_tonnes' => $co2Est,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $itemData) {
                $shipment->items()->create([
                    'item_name' => $itemData['item_name'],
                    'sku' => $itemData['sku'] ?? null,
                    'hs_code' => $itemData['hs_code'] ?? '8471.50',
                    'quantity' => $itemData['quantity'] ?? 1,
                    'package_type' => $itemData['package_type'] ?? 'PALLET',
                    'unit_weight_kg' => $itemData['unit_weight_kg'] ?? 1.0,
                    'total_weight_kg' => ($itemData['unit_weight_kg'] ?? 1.0) * ($itemData['quantity'] ?? 1),
                    'unit_price_usd' => $itemData['unit_price_usd'] ?? null,
                    'description' => $itemData['description'] ?? null,
                ]);
            }

            $this->trackingService->recordEvent($shipment, [
                'event_type' => 'CREATED',
                'status_code' => 'CREATED',
                'location_id' => $origin->id,
                'location_name' => "{$origin->name}, {$origin->city}",
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'event_time' => now(),
                'description' => 'Shipment manifest registered in CargoTrace system.',
            ], $actor);

            AuditLog::create([
                'user_id' => $actor?->id,
                'actor_role' => $actor?->role ?? 'system',
                'action' => 'SHIPMENT_CREATED',
                'entity_type' => Shipment::class,
                'entity_id' => $shipment->id,
                'new_values' => $shipment->toArray(),
                'ip_address' => request()->ip(),
            ]);

            return $shipment;
        });
    }

    public function updateStatus(Shipment $shipment, string $newStatus, array $trackingMeta = [], ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $newStatus, $trackingMeta, $actor) {
            $currentStatus = $shipment->status;

            if (!$this->canTransition($currentStatus, $newStatus)) {
                throw new InvalidArgumentException(
                    "Invalid status transition from [{$currentStatus}] to [{$newStatus}]."
                );
            }

            $locationName = $trackingMeta['location_name'] ?? ($shipment->latestTrackingEvent?->location_name ?? $shipment->origin->name);
            $lat = $trackingMeta['latitude'] ?? ($shipment->current_latitude ?? $shipment->origin->latitude);
            $lng = $trackingMeta['longitude'] ?? ($shipment->current_longitude ?? $shipment->origin->longitude);

            $eventData = [
                'event_type' => $newStatus,
                'status_code' => $newStatus,
                'location_name' => $locationName,
                'latitude' => $lat,
                'longitude' => $lng,
                'event_time' => now(),
                'description' => $trackingMeta['description'] ?? "Shipment status progressed to {$newStatus}.",
                'is_exception' => (bool) ($trackingMeta['is_exception'] ?? false),
            ];

            if (isset($trackingMeta['estimated_arrival'])) {
                $eventData['estimated_arrival'] = $trackingMeta['estimated_arrival'];
            }

            // TrackingService unifies status transition, timestamps, coordinates, notification, and single audit log
            $this->trackingService->recordEvent($shipment, $eventData, $actor);

            if (isset($trackingMeta['estimated_arrival'])) {
                $delayAssessment = $this->etaService->evaluateDelay(
                    $shipment->expected_arrival,
                    $trackingMeta['estimated_arrival']
                );
                $shipment->update($delayAssessment);
            }

            return $shipment->fresh();
        });
    }

    public function updateEta(Shipment $shipment, string $newEstimatedArrival, ?string $reason = null, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $newEstimatedArrival, $reason, $actor) {
            if ($shipment->status === 'DELIVERED' || $shipment->status === 'CANCELLED') {
                throw new InvalidArgumentException(
                    "Cannot update ETA for consignment in terminal state [{$shipment->status}]."
                );
            }

            $departureTime = $shipment->actual_departure ?? $shipment->expected_departure;
            $newEta = \Carbon\Carbon::parse($newEstimatedArrival);

            if ($departureTime && $newEta->lt(\Carbon\Carbon::parse($departureTime))) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Invalid schedule timeline: Estimated arrival (%s) cannot be earlier than departure (%s).',
                        $newEta->toDateTimeString(),
                        \Carbon\Carbon::parse($departureTime)->toDateTimeString()
                    )
                );
            }

            $oldEstimatedArrival = $shipment->estimated_arrival;
            $oldIsDelayed = $shipment->is_delayed;
            $oldDelayHours = $shipment->delay_hours;
            $oldDelaySeverity = $shipment->delay_severity;

            $delayAssessment = $this->etaService->evaluateDelay($shipment->expected_arrival, $newEta);
            if ($reason) {
                $delayAssessment['delay_reason'] = $reason . ' - ' . ($delayAssessment['delay_reason'] ?? '');
            }

            $shipment->update(array_merge([
                'estimated_arrival' => $newEta,
            ], $delayAssessment));

            if ($delayAssessment['is_delayed']) {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'title' => "Schedule Delay Alert: {$shipment->shipment_number}",
                    'message' => "Shipment ETA has changed to {$newEta->toDateTimeString()}. Reason: {$shipment->delay_reason}",
                    'type' => 'WARNING',
                ]);
            }

            // Audit Trail
            AuditLog::create([
                'user_id' => $actor?->id ?? auth()->id(),
                'actor_role' => $actor?->role ?? 'system',
                'action' => 'SHIPMENT_ETA_UPDATED',
                'entity_type' => Shipment::class,
                'entity_id' => $shipment->id,
                'old_values' => [
                    'estimated_arrival' => $oldEstimatedArrival?->toIso8601String(),
                    'is_delayed' => $oldIsDelayed,
                    'delay_hours' => $oldDelayHours,
                    'delay_severity' => $oldDelaySeverity,
                ],
                'new_values' => [
                    'estimated_arrival' => $newEta->toIso8601String(),
                    'is_delayed' => $delayAssessment['is_delayed'],
                    'delay_hours' => $delayAssessment['delay_hours'],
                    'delay_severity' => $delayAssessment['delay_severity'],
                    'delay_reason' => $delayAssessment['delay_reason'],
                ],
                'ip_address' => request()->ip() ?? '127.0.0.1',
            ]);

            return $shipment;
        });
    }
}
