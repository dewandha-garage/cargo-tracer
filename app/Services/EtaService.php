<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\ScenarioConfig;
use App\Models\Shipment;

class EtaService
{
    protected DelayClassifierService $delayClassifier;

    public function __construct(?DelayClassifierService $delayClassifier = null)
    {
        $this->delayClassifier = $delayClassifier ?? new DelayClassifierService();
    }

    /**
     * Unified delay assessment across all system services using active Scenario thresholds (UAS Audit P1.3)
     */
    public function evaluateDelay(Carbon|string $expectedArrival, Carbon|string|null $estimatedArrival): array
    {
        if (!$estimatedArrival) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => 'NONE',
                'delay_reason' => null,
            ];
        }

        $scenario = ScenarioConfig::getActive();
        $assessment = $this->delayClassifier->assess(
            $expectedArrival,
            $estimatedArrival,
            $scenario->low_threshold_hours,
            $scenario->high_threshold_hours
        );

        return [
            'is_delayed' => $assessment['delayed'],
            'delay_hours' => (int) round($assessment['delay_hours']),
            'delay_severity' => $assessment['severity'],
            'delay_reason' => $assessment['reason'],
        ];
    }

    /**
     * Evaluate delay for a shipment entity, strictly using actual_arrival for DELIVERED consignments.
     */
    public function evaluateShipment(Shipment $shipment): array
    {
        $comparisonTime = ($shipment->status === 'DELIVERED' && $shipment->actual_arrival)
            ? $shipment->actual_arrival
            : ($shipment->estimated_arrival ?? $shipment->expected_arrival);

        return $this->evaluateDelay($shipment->expected_arrival, $comparisonTime);
    }
}
