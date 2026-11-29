<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ResourceApiController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    /**
     * GET /api/carriers
     */
    public function getCarriers()
    {
        return response()->json([
            'status' => 'success',
            'data' => Carrier::where('is_active', true)->get(),
        ], 200);
    }

    /**
     * POST /api/carriers (Admin only)
     */
    public function storeCarrier(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized: Admin privileges required.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:carriers,code',
            'type' => 'required|in:AIR,SEA,GROUND,EXPRESS',
            'contact_email' => 'nullable|email',
            'contact_phone' => 'nullable|string',
        ]);

        $carrier = Carrier::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Carrier registered successfully.',
            'data' => $carrier,
        ], 201);
    }

    /**
     * GET /api/locations
     */
    public function getLocations()
    {
        return response()->json([
            'status' => 'success',
            'data' => Location::all(),
        ], 200);
    }

    /**
     * GET /api/locations/catalog (38 Provinces & Presets)
     */
    public function getLocationsCatalog()
    {
        return response()->json([
            'status' => 'success',
            'provinces' => \App\Services\IndonesianPortCatalog::PROVINCES,
            'presets' => \App\Services\IndonesianPortCatalog::PRESETS,
        ], 200);
    }

    /**
     * POST /api/locations (Admin only)
     */
    public function storeLocation(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized: Admin privileges required.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:locations,code',
            'type' => 'required|in:PORT,AIRPORT,WAREHOUSE,DISTRIBUTION_CENTER,CUSTOMS_FACILITY',
            'city' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'country_code' => 'required|string|size:2',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'timezone' => 'nullable|string|max:50',
        ]);

        $location = Location::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Location added to global registry.',
            'data' => $location,
        ], 201);
    }

    /**
     * GET /api/shipments/{id}/exceptions
     */
    public function getShipmentExceptions(Request $request, $id)
    {
        $user = $request->user();
        $shipment = Shipment::find($id);

        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $exceptions = $shipment->exceptions()->with(['reporter:id,name,role', 'resolver:id,name,role'])->get();

        return response()->json([
            'status' => 'success',
            'shipment_number' => $shipment->shipment_number,
            'data' => $exceptions,
        ], 200);
    }

    /**
     * POST /api/shipments/{id}/exceptions
     */
    public function storeShipmentException(Request $request, $id)
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            return response()->json(['message' => 'Unauthorized: Customer cannot file official exceptions.'], 403);
        }

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        $validated = $request->validate([
            'type' => 'required|in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE',
            'severity' => 'required|in:LOW,MEDIUM,HIGH,CRITICAL',
            'description' => 'required|string',
            'detected_at' => 'nullable|date',
        ]);

        try {
            $exception = $this->exceptionService->logException($shipment, $validated, $user);

            return response()->json([
                'status' => 'success',
                'message' => 'Shipment exception reported successfully.',
                'data' => $exception,
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * PATCH /api/exceptions/{id} (UAS Tahap 3: OPEN -> INVESTIGATING -> RESOLVED)
     */
    public function patchException(Request $request, $id)
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            return response()->json(['message' => 'Unauthorized: Only operators and admins can manage exceptions.'], 403);
        }

        $exception = ShipmentException::with('shipment')->find($id);
        if (!$exception) {
            return response()->json(['message' => 'Shipment exception record not found.'], 404);
        }

        // Request API harus menyertakan status yang valid
        $validated = $request->validate([
            'status' => 'required|string|in:OPEN,INVESTIGATING,RESOLVED',
            'notes' => 'nullable|string',
            'resolution_notes' => 'nullable|string',
        ]);

        try {
            if (!$this->exceptionService->canTransition($exception->status, $validated['status'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Invalid transition: Cannot transition exception from [{$exception->status}] to [{$validated['status']}].",
                ], 422);
            }

            if ($validated['status'] === 'INVESTIGATING') {
                $updated = $this->exceptionService->investigateException(
                    $exception,
                    $validated['notes'] ?? $validated['resolution_notes'] ?? null,
                    $user
                );

                return response()->json([
                    'status' => 'success',
                    'message' => 'Exception status transitioned to INVESTIGATING.',
                    'data' => $updated,
                ], 200);
            }

            if ($validated['status'] === 'RESOLVED') {
                $notes = $validated['resolution_notes'] ?? $validated['notes'] ?? 'Exception verified and resolved.';
                $resolved = $this->exceptionService->resolveException($exception, $notes, $user);

                return response()->json([
                    'status' => 'success',
                    'message' => 'Exception marked as RESOLVED.',
                    'data' => $resolved,
                ], 200);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Invalid exception status operation.',
            ], 422);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}

