<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Models\Notification;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Carbon\Carbon;

class TrackingService
{
    public function __construct(
        protected ShipmentLifecycleService $lifecycleService,
        protected EtaService $etaService
    ) {}

    /**
     * Add a chronological tracking event.
     * Validates chronological sequence, verifies lifecycle state transitions,
     * updates shipment coordinates, state, delay evaluation, and timestamps consistently in a DB transaction.
     */
    public function recordEvent(Shipment $shipment, array $data, ?User $actor = null): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $eventTime = isset($data['event_time']) ? Carbon::parse($data['event_time']) : now();

            // 1. Validate chronological order: ensure new event is not older than the most recent recorded event
            $latest = $shipment->trackingEvents()->orderByDesc('event_time')->first();
            if ($latest && $eventTime->lt(Carbon::parse($latest->event_time))) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Chronological violation: New tracking event timestamp (%s) cannot be earlier than previous event (%s).',
                        $eventTime->toDateTimeString(),
                        Carbon::parse($latest->event_time)->toDateTimeString()
                    )
                );
            }

            $eventType = strtoupper(trim($data['event_type'] ?? 'IN_TRANSIT_CHECKPOINT'));
            $statusCode = strtoupper(trim($data['status_code'] ?? $eventType));

            // Determine if this event triggers a lifecycle status update
            $targetStatus = null;
            if ($this->lifecycleService->isLifecycleStatus($eventType)) {
                $targetStatus = $eventType;
            } elseif (!empty($statusCode) && $this->lifecycleService->isLifecycleStatus($statusCode)) {
                $targetStatus = $statusCode;
            }

            $currentStatus = $shipment->status;
            $statusChanged = false;

            if ($targetStatus !== null && $targetStatus !== $currentStatus) {
                // Check if current status is terminal
                if ($this->lifecycleService->isTerminal($currentStatus)) {
                    throw new InvalidArgumentException(
                        "Terminal state violation: Consignment is already [{$currentStatus}] and cannot transition to [{$targetStatus}]."
                    );
                }

                // Check allowed state transition
                if (!$this->lifecycleService->canTransition($currentStatus, $targetStatus)) {
                    throw new InvalidArgumentException(
                        "Invalid lifecycle transition: Cannot transition consignment from [{$currentStatus}] to [{$targetStatus}]."
                    );
                }

                $statusChanged = true;
                $shipment->status = $targetStatus;

                if ($targetStatus === 'PICKED_UP' && !$shipment->actual_departure) {
                    $shipment->actual_departure = $eventTime;
                }
                if ($targetStatus === 'DELIVERED') {
                    $shipment->actual_arrival = $eventTime;
                    // Strictly evaluate delay using actual_arrival vs expected_arrival
                    $delayAssessment = $this->etaService->evaluateDelay($shipment->expected_arrival, $eventTime);
                    $shipment->is_delayed = $delayAssessment['is_delayed'];
                    $shipment->delay_hours = $delayAssessment['delay_hours'];
                    $shipment->delay_severity = $delayAssessment['delay_severity'];
                    $shipment->delay_reason = $delayAssessment['delay_reason'];
                }
            }

            // 2. Update coordinates and telemetry if provided
            if (isset($data['latitude']) && $data['latitude'] !== null) {
                $shipment->current_latitude = (float) $data['latitude'];
            }
            if (isset($data['longitude']) && $data['longitude'] !== null) {
                $shipment->current_longitude = (float) $data['longitude'];
            }
            if (isset($data['speed_knots']) && $data['speed_knots'] !== null) {
                $shipment->speed_knots = (float) $data['speed_knots'];
            }
            $shipment->last_ping_at = $eventTime;

            if (!empty($data['estimated_arrival'])) {
                $newEstimated = Carbon::parse($data['estimated_arrival']);
                $depTime = $shipment->actual_departure ?? $shipment->expected_departure;
                if ($depTime && $newEstimated->lt(Carbon::parse($depTime))) {
                    throw new InvalidArgumentException(
                        sprintf(
                            'Invalid schedule timeline: Estimated arrival (%s) cannot be earlier than departure (%s).',
                            $newEstimated->toDateTimeString(),
                            Carbon::parse($depTime)->toDateTimeString()
                        )
                    );
                }
                $shipment->estimated_arrival = $newEstimated;
                if ($shipment->status !== 'DELIVERED') {
                    $delayAssessment = $this->etaService->evaluateDelay($shipment->expected_arrival, $newEstimated);
                    $shipment->is_delayed = $delayAssessment['is_delayed'];
                    $shipment->delay_hours = $delayAssessment['delay_hours'];
                    $shipment->delay_severity = $delayAssessment['delay_severity'];
                    $shipment->delay_reason = $delayAssessment['delay_reason'];
                }
            }

            $shipment->save();

            // 3. Create TrackingEvent record
            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'user_id' => $actor?->id ?? auth()->id(),
                'location_id' => $data['location_id'] ?? null,
                'event_type' => $eventType,
                'status_code' => $shipment->status,
                'location_name' => $data['location_name'] ?? 'In-Transit Waypoint',
                'latitude' => $data['latitude'] ?? $shipment->current_latitude,
                'longitude' => $data['longitude'] ?? $shipment->current_longitude,
                'event_time' => $eventTime,
                'description' => $data['description'] ?? "Tracking checkpoint: {$eventType}.",
                'is_exception' => (bool) ($data['is_exception'] ?? false),
            ]);

            // 4. Create customer notification
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Shipment {$shipment->shipment_number} Updated",
                'message' => "Checkpoint: {$event->location_name} - {$event->description}",
                'type' => $event->is_exception ? 'EXCEPTION' : 'INFO',
            ]);

            // 5. Audit Log: Single log entry, avoid duplicate logs
            if ($statusChanged) {
                AuditLog::create([
                    'user_id' => $actor?->id ?? auth()->id(),
                    'actor_role' => $actor?->role ?? 'system',
                    'action' => 'SHIPMENT_STATUS_TRANSITION',
                    'entity_type' => Shipment::class,
                    'entity_id' => $shipment->id,
                    'old_values' => ['status' => $currentStatus],
                    'new_values' => [
                        'status' => $shipment->status,
                        'event_type' => $event->event_type,
                        'location' => $event->location_name,
                        'time' => $event->event_time->toIso8601String(),
                    ],
                    'ip_address' => request()->ip() ?? '127.0.0.1',
                ]);
            } else {
                AuditLog::create([
                    'user_id' => $actor?->id ?? auth()->id(),
                    'actor_role' => $actor?->role ?? 'system',
                    'action' => 'TRACKING_EVENT_RECORDED',
                    'entity_type' => Shipment::class,
                    'entity_id' => $shipment->id,
                    'new_values' => [
                        'event_type' => $event->event_type,
                        'location' => $event->location_name,
                        'time' => $event->event_time->toIso8601String(),
                    ],
                    'ip_address' => request()->ip() ?? '127.0.0.1',
                ]);
            }

            return $event;
        });
    }
}
