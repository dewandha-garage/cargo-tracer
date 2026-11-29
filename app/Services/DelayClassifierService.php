<?php

namespace App\Services;

use App\Models\ScenarioConfig;
use App\Models\Shipment;
use Carbon\Carbon;

class DelayClassifierService
{
    /**
     * Deterministically classify delay severity based on active scenario configuration thresholds.
     *
     * @param mixed $expectedArrival
     * @param mixed $estimatedArrival
     * @param int|null $lowThreshold
     * @param int|null $highThreshold
     * @return array
     */
    public function assess($expectedArrival, $estimatedArrival, ?int $lowThreshold = null, ?int $highThreshold = null): array
    {
        if (!$lowThreshold || !$highThreshold) {
            $scenario = ScenarioConfig::getActive();
            $lowThreshold = $scenario->low_threshold_hours ?? 6;
            $highThreshold = $scenario->high_threshold_hours ?? 24;
        }

        if (!$estimatedArrival) {
            return [
                'delayed' => false,
                'delay_hours' => 0.0,
                'severity' => 'NONE',
                'threshold_low' => $lowThreshold,
                'threshold_high' => $highThreshold,
                'reason' => 'Awaiting telemetry fix; estimated arrival pending.',
            ];
        }

        $expected = Carbon::parse($expectedArrival);
        $estimated = Carbon::parse($estimatedArrival);

        $diffHours = round(($estimated->getTimestamp() - $expected->getTimestamp()) / 3600, 1);

        if ($diffHours <= 0) {
            return [
                'delayed' => false,
                'delay_hours' => 0.0,
                'severity' => 'NONE',
                'threshold_low' => $lowThreshold,
                'threshold_high' => $highThreshold,
                'reason' => 'Arrival on schedule (0h variance).',
            ];
        }

        if ($diffHours <= $lowThreshold) {
            $severity = 'LOW';
        } elseif ($diffHours <= $highThreshold) {
            $severity = 'MEDIUM';
        } else {
            $severity = 'HIGH';
        }

        return [
            'delayed' => true,
            'delay_hours' => $diffHours,
            'severity' => $severity,
            'threshold_low' => $lowThreshold,
            'threshold_high' => $highThreshold,
            'reason' => "Arrival exceeds planned schedule by +{$diffHours}h (Severity {$severity}: Low ≤{$lowThreshold}h, Med ≤{$highThreshold}h).",
        ];
    }

    /**
     * Recalculate delay status for all shipments using active scenario thresholds.
     * Consistently evaluates DELIVERED shipments using actual_arrival.
     */
    public function recalculateAllShipments(): int
    {
        $scenario = ScenarioConfig::getActive();
        $shipments = Shipment::all();
        $updatedCount = 0;

        foreach ($shipments as $s) {
            $comparisonTime = ($s->status === 'DELIVERED' && $s->actual_arrival)
                ? $s->actual_arrival
                : ($s->estimated_arrival ?? $s->expected_arrival);

            $assessment = $this->assess(
                $s->expected_arrival,
                $comparisonTime,
                $scenario->low_threshold_hours,
                $scenario->high_threshold_hours
            );

            $s->update([
                'is_delayed' => $assessment['delayed'],
                'delay_hours' => (int) round($assessment['delay_hours']),
                'delay_severity' => $assessment['severity'],
                'delay_reason' => $assessment['reason'],
            ]);

            $updatedCount++;
        }

        return $updatedCount;
    }
}
