<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use InvalidArgumentException;

class ShipmentLifecycleService
{
    /**
     * Unidirectional state progression & cancellation rules:
     * CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED (Terminal)
     * CANCELLED is allowed from CREATED, BOOKED, PICKED_UP, IN_TRANSIT (Terminal)
     */
    public const ALLOWED_TRANSITIONS = [
        'CREATED' => ['BOOKED', 'CANCELLED'],
        'BOOKED' => ['PICKED_UP', 'CANCELLED'],
        'PICKED_UP' => ['IN_TRANSIT', 'CANCELLED'],
        'IN_TRANSIT' => ['DELIVERED', 'CANCELLED'],
        'DELIVERED' => [],
        'CANCELLED' => [],
    ];

    public function allowedNextStatuses(string $currentStatus): array
    {
        return self::ALLOWED_TRANSITIONS[$currentStatus] ?? [];
    }

    public function canTransition(string $currentStatus, string $nextStatus): bool
    {
        return in_array($nextStatus, $this->allowedNextStatuses($currentStatus), true);
    }

    public function isTerminal(string $status): bool
    {
        return in_array($status, ['DELIVERED', 'CANCELLED'], true);
    }

    public function isLifecycleStatus(string $status): bool
    {
        return array_key_exists($status, self::ALLOWED_TRANSITIONS);
    }

    /**
     * Append a tracking checkpoint with strict chronological and lifecycle validation.
     * Delegates to TrackingService for unified recording, telemetry, notification, and audit.
     */
    public function appendTrackingEvent(Shipment $shipment, array $data, ?User $actor = null): TrackingEvent
    {
        return app(TrackingService::class)->recordEvent($shipment, $data, $actor);
    }
}
