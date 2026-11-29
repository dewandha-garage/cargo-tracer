<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shipment;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ShipmentApiController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService
    ) {}

    /**
     * GET /api/shipments
     * Pagination & Authorization: Customer only sees their shipments, Operator/Admin see all.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Shipment::with(['customer:id,name,email,company_name', 'carrier:id,name,code,type', 'origin', 'destination', 'latestTrackingEvent', 'openExceptions']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // Filters (UAS Audit P2.5)
        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                  ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('carrier_id')) {
            $query->where('carrier_id', $request->query('carrier_id'));
        }

        if ($request->filled('origin_id')) {
            $query->where('origin_id', $request->query('origin_id'));
        }

        if ($request->filled('destination_id')) {
            $query->where('destination_id', $request->query('destination_id'));
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->query('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->query('to_date'));
        }

        if ($request->filled('is_delayed')) {
            $query->where('is_delayed', filter_var($request->query('is_delayed'), FILTER_VALIDATE_BOOLEAN));
        }

        // UAS Audit P2.4: Limit pagination min 1, max 50
        $perPage = max(1, min((int) ($request->query('per_page', 10)), 50));
        $shipments = $query->latest('id')->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data' => $shipments,
        ], 200);
    }

    /**
     * POST /api/shipments (Admin, Operator, or Customer)
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            $request->merge(['customer_id' => $user->id]);
        }

        $validated = $request->validate([
            'shipment_number' => 'nullable|string|unique:shipments,shipment_number|max:50',
            'customer_id' => [
                'required',
                'exists:users,id',
                function ($attribute, $value, $fail) {
                    if (!\App\Models\User::where('id', $value)->where('role', 'customer')->exists()) {
                        $fail('The selected customer ID must belong to an active Customer.');
                    }
                }
            ],
            'carrier_id' => 'required|exists:carriers,id',
            'origin_id' => 'required|exists:locations,id',
            'destination_id' => 'required|different:origin_id|exists:locations,id',
            'cargo_type' => 'required|string|max:255',
            'total_weight_kg' => 'required|numeric|min:0.1',
            'total_volume_cbm' => 'required|numeric|min:0.01',
            'declared_value_usd' => 'nullable|numeric|min:0',
            'expected_departure' => 'required|date',
            'expected_arrival' => 'required|date|after:expected_departure',
            'estimated_arrival' => 'nullable|date',
            'notes' => 'nullable|string',
            'items' => 'nullable|array',
            'items.*.item_name' => 'required_with:items|string',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'items.*.unit_weight_kg' => 'required_with:items|numeric|min:0.01',
            'items.*.unit_price_usd' => 'nullable|numeric|min:0',
        ]);

        if ($user->isCustomer()) {
            $validated['customer_id'] = $user->id;
        }

        $items = $validated['items'] ?? [];
        unset($validated['items']);

        $shipment = $this->shipmentService->createShipment($validated, $items, $user);

        return response()->json([
            'status' => 'success',
            'message' => 'Shipment manifest registered successfully.',
            'data' => $shipment->load(['items', 'carrier', 'origin', 'destination', 'trackingEvents']),
        ], 201);
    }

    /**
     * GET /api/shipments/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $shipment = Shipment::with([
            'customer:id,name,email,company_name',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents' => fn ($q) => $q->orderBy('event_time', 'asc'),
            'exceptions',
        ])->find($id);

        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        // Authorization check
        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json(['message' => 'Forbidden: You can only view your own shipments.'], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $shipment,
        ], 200);
    }

    /**
     * PUT/PATCH /api/shipments/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            return response()->json(['message' => 'Unauthorized to modify shipment details.'], 403);
        }

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        $validated = $request->validate([
            'status' => 'nullable|in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED,CANCELLED',
            'carrier_id' => 'nullable|exists:carriers,id',
            'estimated_arrival' => 'nullable|date',
            'delay_reason' => 'nullable|string',
            'notes' => 'nullable|string',
            'tracking_meta' => 'nullable|array',
        ]);

        try {
            if (!empty($validated['status']) && $validated['status'] !== $shipment->status) {
                $shipment = $this->shipmentService->updateStatus(
                    $shipment,
                    $validated['status'],
                    $validated['tracking_meta'] ?? [],
                    $user
                );
            }

            if (!empty($validated['estimated_arrival'])) {
                $shipment = $this->shipmentService->updateEta(
                    $shipment,
                    $validated['estimated_arrival'],
                    $validated['delay_reason'] ?? null,
                    $user
                );
            }

            if (isset($validated['notes'])) {
                $shipment->update(['notes' => $validated['notes']]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Shipment updated successfully.',
                'data' => $shipment->fresh(['carrier', 'origin', 'destination', 'trackingEvents']),
            ], 200);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * DELETE /api/shipments/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized: Only administrators can delete shipment manifests.'], 403);
        }

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        $oldValues = $shipment->toArray();

        $shipment->delete();

        // Audit Trail entry for compliance
        AuditLog::create([
            'user_id' => $user->id,
            'actor_role' => $user->role,
            'action' => 'SHIPMENT_DELETED',
            'entity_type' => Shipment::class,
            'entity_id' => $id,
            'old_values' => $oldValues,
            'new_values' => ['deleted_at' => now()->toDateTimeString()],
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Shipment archived/deleted successfully.',
        ], 200);
    }

    /**
     * GET /api/shipments/{id}/tracking
     */
    public function tracking(Request $request, $id)
    {
        $user = $request->user();
        $shipment = Shipment::find($id);

        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $events = $shipment->trackingEvents()->with('user:id,name,role')->get();

        return response()->json([
            'status' => 'success',
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->status,
            'is_delayed' => $shipment->is_delayed,
            'data' => $events,
        ], 200);
    }

    /**
     * POST /api/shipments/{id}/tracking
     */
    public function addTracking(Request $request, $id)
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            return response()->json(['message' => 'Unauthorized: Customers cannot log tracking events.'], 403);
        }

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        // UAS Audit P2.1 & P2.2: Strict event type enum & coordinate boundary validation
        $validated = $request->validate([
            'event_type' => 'required|string|in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,IN_TRANSIT_CHECKPOINT,CUSTOMS_HOLD,CUSTOMS_CLEARED,ARRIVED_AT_PORT,OUT_FOR_DELIVERY,DELIVERED,EXCEPTION,CANCELLED',
            'status_code' => 'nullable|string|max:50',
            'location_name' => 'required|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'event_time' => 'nullable|date',
            'description' => 'required|string',
            'is_exception' => 'nullable|boolean',
        ]);

        try {
            $event = $this->trackingService->recordEvent($shipment, $validated, $user);

            return response()->json([
                'status' => 'success',
                'message' => 'Tracking event logged successfully.',
                'data' => $event,
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}

