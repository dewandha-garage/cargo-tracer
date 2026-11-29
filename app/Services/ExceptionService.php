<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Models\Notification;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ExceptionService
{
    /**
     * Allowed status transitions for exceptions:
     * OPEN -> INVESTIGATING, RESOLVED
     * INVESTIGATING -> RESOLVED
     * RESOLVED -> (terminal, cannot transition back)
     */
    public const ALLOWED_TRANSITIONS = [
        'OPEN' => ['INVESTIGATING', 'RESOLVED'],
        'INVESTIGATING' => ['RESOLVED'],
        'RESOLVED' => [],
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
        return $status === 'RESOLVED';
    }

    /**
     * Report an operational exception for a shipment.
     */
    public function logException(Shipment $shipment, array $data, ?User $actor = null): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $allowedTypes = [
                'CUSTOMS_HOLD',
                'WEATHER_DELAY',
                'PORT_CONGESTION',
                'DAMAGED',
                'MISROUTED',
                'DOCUMENTATION_ISSUE',
            ];

            if (!in_array($data['type'], $allowedTypes, true)) {
                throw new InvalidArgumentException("Invalid exception type: {$data['type']}");
            }

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'reported_by' => $actor?->id,
                'type' => $data['type'],
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => 'OPEN',
                'description' => $data['description'],
                'detected_at' => $data['detected_at'] ?? now(),
            ]);

            // Notify Customer
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Operational Exception on {$shipment->shipment_number}",
                'message' => "Issue detected: [{$exception->type}] {$exception->description}",
                'type' => 'EXCEPTION',
            ]);

            // Audit
            AuditLog::create([
                'user_id' => $actor?->id,
                'actor_role' => $actor?->role ?? 'system',
                'action' => 'EXCEPTION_REPORTED',
                'entity_type' => ShipmentException::class,
                'entity_id' => $exception->id,
                'new_values' => $exception->toArray(),
                'ip_address' => request()->ip(),
            ]);

            return $exception;
        });
    }

    /**
     * Transition exception: OPEN -> INVESTIGATING
     */
    public function investigateException(ShipmentException $exception, ?string $notes = null, ?User $actor = null): ShipmentException
    {
        return DB::transaction(function () use ($exception, $notes, $actor) {
            if (!$this->canTransition($exception->status, 'INVESTIGATING')) {
                throw new InvalidArgumentException(
                    "Invalid transition: Cannot transition exception from [{$exception->status}] to [INVESTIGATING]."
                );
            }

            $old = $exception->toArray();

            $description = $exception->description;
            if ($notes) {
                $description .= " [Investigation Note: {$notes}]";
            }

            $exception->update([
                'status' => 'INVESTIGATING',
                'description' => $description,
            ]);

            $shipment = $exception->shipment ?? Shipment::find($exception->shipment_id);

            // Notify Customer
            if ($shipment) {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $exception->shipment_id,
                    'title' => "Exception Under Investigation: {$shipment->shipment_number}",
                    'message' => "Dispatch ops is currently investigating: [{$exception->type}] {$exception->description}",
                    'type' => 'WARNING',
                ]);
            }

            // Audit
            AuditLog::create([
                'user_id' => $actor?->id,
                'actor_role' => $actor?->role ?? 'system',
                'action' => 'EXCEPTION_INVESTIGATING',
                'entity_type' => ShipmentException::class,
                'entity_id' => $exception->id,
                'old_values' => $old,
                'new_values' => $exception->fresh()->toArray(),
                'ip_address' => request()->ip(),
            ]);

            return $exception;
        });
    }

    /**
     * Resolve an exception: OPEN or INVESTIGATING -> RESOLVED
     */
    public function resolveException(ShipmentException $exception, string $resolutionNotes, ?User $actor = null): ShipmentException
    {
        return DB::transaction(function () use ($exception, $resolutionNotes, $actor) {
            if (!$this->canTransition($exception->status, 'RESOLVED')) {
                throw new InvalidArgumentException(
                    "Invalid transition: Cannot transition exception from [{$exception->status}] to [RESOLVED]."
                );
            }

            $old = $exception->toArray();

            $exception->update([
                'status' => 'RESOLVED',
                'resolution_notes' => $resolutionNotes,
                'resolved_by' => $actor?->id,
                'resolved_at' => now(),
            ]);

            $shipment = $exception->shipment ?? Shipment::find($exception->shipment_id);

            // Notify Customer
            if ($shipment) {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $exception->shipment_id,
                    'title' => "Exception Resolved on {$shipment->shipment_number}",
                    'message' => "Exception [{$exception->type}] has been resolved: {$resolutionNotes}",
                    'type' => 'INFO',
                ]);
            }

            // Audit
            AuditLog::create([
                'user_id' => $actor?->id,
                'actor_role' => $actor?->role ?? 'system',
                'action' => 'EXCEPTION_RESOLVED',
                'entity_type' => ShipmentException::class,
                'entity_id' => $exception->id,
                'old_values' => $old,
                'new_values' => $exception->fresh()->toArray(),
                'ip_address' => request()->ip(),
            ]);

            return $exception;
        });
    }
}
