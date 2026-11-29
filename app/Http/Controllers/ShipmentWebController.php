<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use App\Models\ShipmentException;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use App\Services\ExceptionService;
use App\Services\ExternalWeatherService;
use App\Services\DistanceService;
use App\Services\CurrencyService;
use App\Services\VoyageCostEstimator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class ShipmentWebController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService,
        protected ExceptionService $exceptionService,
        protected ExternalWeatherService $weatherService,
        protected DistanceService $distanceService,
        protected CurrencyService $currencyService,
        protected VoyageCostEstimator $voyageEstimator
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination', 'latestTrackingEvent', 'openExceptions']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($request->filled('search')) {
            $s = $request->query('search');
            $query->where(function ($q) use ($s) {
                $q->where('shipment_number', 'like', "%{$s}%")
                  ->orWhere('cargo_type', 'like', "%{$s}%");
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

        if ($request->filled('delay_status')) {
            if ($request->query('delay_status') === 'delayed') {
                $query->where('is_delayed', true);
            } elseif ($request->query('delay_status') === 'ontime') {
                $query->where('is_delayed', false);
            }
        }

        // UAS Audit P3.9: Date Range Filter
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->query('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->query('to_date'));
        }

        $sortField = in_array($request->query('sort'), ['shipment_number', 'created_at', 'expected_arrival', 'status'])
            ? $request->query('sort')
            : 'id';
        $sortDir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $shipments = $query->orderBy($sortField, $sortDir)->paginate(10)->withQueryString();
        $carriers = Carrier::where('is_active', true)->get();
        $locations = Location::all();

        return view('shipments.index', compact('shipments', 'carriers', 'locations'));
    }

    public function create()
    {
        $customers = User::where('role', 'customer')->get();
        $carriers = Carrier::where('is_active', true)->get();
        $locations = Location::all();

        return view('shipments.create', compact('customers', 'carriers', 'locations'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if ($user->isCustomer()) {
            $request->merge(['customer_id' => $user->id]);
        }

        $validated = $request->validate([
            'customer_id' => [
                'required',
                'exists:users,id',
                function ($attribute, $value, $fail) {
                    if (!User::where('id', $value)->where('role', 'customer')->exists()) {
                        $fail('The selected customer ID must belong to an active Customer user.');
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
            'currency' => 'nullable|string|max:5',
            'expected_departure' => 'required|date',
            'expected_arrival' => 'required|date|after:expected_departure',
            'estimated_arrival' => 'nullable|date',
            'notes' => 'nullable|string',
            'item_names' => 'required|array|min:1',
            'item_names.*' => 'required|string',
            'quantities' => 'required|array|min:1',
            'quantities.*' => 'required|integer|min:1',
            'unit_weights' => 'required|array|min:1',
            'unit_weights.*' => 'required|numeric|min:0.01',
            'unit_prices' => 'nullable|array',
        ]);

        if ($user->isCustomer()) {
            $validated['customer_id'] = $user->id;
        }

        $items = [];
        foreach ($validated['item_names'] as $index => $name) {
            $items[] = [
                'item_name' => $name,
                'quantity' => (int) $validated['quantities'][$index],
                'unit_weight_kg' => (float) $validated['unit_weights'][$index],
                'unit_price_usd' => isset($validated['unit_prices'][$index]) ? (float) $validated['unit_prices'][$index] : null,
                'package_type' => 'PALLET',
            ];
        }

        $shipment = $this->shipmentService->createShipment($validated, $items, Auth::user());

        return redirect()->route('shipments.show', $shipment->id)->with('success', "Shipment {$shipment->shipment_number} created successfully.");
    }

    public function show($id)
    {
        $user = Auth::user();
        $shipment = Shipment::with([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents.user',
            'exceptions.reporter',
            'exceptions.resolver',
        ])->findOrFail($id);

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            abort(403, 'You are not authorized to view this shipment.');
        }

        $latestEvent = $shipment->latestTrackingEvent;
        $currentLat = $latestEvent?->latitude ?? $shipment->origin->latitude;
        $currentLng = $latestEvent?->longitude ?? $shipment->origin->longitude;
        $currentLocName = $latestEvent?->location_name ?? $shipment->origin->name;

        $weather = $this->weatherService->getWeather((float) $currentLat, (float) $currentLng);

        $voyageEconomics = $this->voyageEstimator->estimate(
            (float) ($shipment->distance_km ?? 8500),
            (float) $shipment->total_weight_kg,
            (float) ($shipment->declared_value_usd ?? 500000),
            $shipment->carrier->type ?? 'SEA',
            $shipment->risk_level ?? 'LOW'
        );

        return view('shipments.show', compact('shipment', 'latestEvent', 'currentLat', 'currentLng', 'currentLocName', 'weather', 'voyageEconomics'));
    }

    /**
     * Official Legal Document: Bill of Lading & Commercial Invoice Print View
     */
    public function billOfLading($id)
    {
        $user = Auth::user();
        $shipment = Shipment::with([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents',
        ])->findOrFail($id);

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            abort(403);
        }

        return view('shipments.bill-of-lading', compact('shipment'));
    }

    public function addTracking(Request $request, $id)
    {
        if (Auth::user()->isCustomer()) {
            abort(403);
        }

        $shipment = Shipment::findOrFail($id);

        // UAS Audit P2.1 & P2.2: Strict event type enum & coordinate boundary validation
        $validated = $request->validate([
            'event_type' => 'required|string|in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,IN_TRANSIT_CHECKPOINT,CUSTOMS_HOLD,CUSTOMS_CLEARED,ARRIVED_AT_PORT,OUT_FOR_DELIVERY,DELIVERED,EXCEPTION,CANCELLED',
            'location_name' => 'required|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'event_time' => 'nullable|date',
            'description' => 'required|string',
            'is_exception' => 'nullable|boolean',
        ]);

        try {
            $this->trackingService->recordEvent($shipment, $validated, Auth::user());
            return back()->with('success', 'Tracking checkpoint logged successfully.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['tracking_error' => $e->getMessage()]);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        if (Auth::user()->isCustomer()) {
            abort(403);
        }

        $shipment = Shipment::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED,CANCELLED',
            'checkpoint_location' => 'nullable|string',
            'checkpoint_description' => 'nullable|string',
        ]);

        try {
            $this->shipmentService->updateStatus($shipment, $validated['status'], [
                'location_name' => $validated['checkpoint_location'] ?? null,
                'description' => $validated['checkpoint_description'] ?? null,
            ], Auth::user());

            return back()->with('success', "Status updated to {$validated['status']}.");
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['status_error' => $e->getMessage()]);
        }
    }

    public function updateEta(Request $request, $id)
    {
        if (Auth::user()->isCustomer()) {
            abort(403);
        }

        $shipment = Shipment::findOrFail($id);

        $validated = $request->validate([
            'estimated_arrival' => 'required|date',
            'delay_reason' => 'nullable|string',
        ]);

        try {
            $this->shipmentService->updateEta($shipment, $validated['estimated_arrival'], $validated['delay_reason'] ?? null, Auth::user());
            return back()->with('success', 'ETA schedule & delay recalculated.');
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['eta_error' => $e->getMessage()]);
        }
    }

    public function reportException(Request $request, $id)
    {
        if (Auth::user()->isCustomer()) {
            abort(403);
        }

        $shipment = Shipment::findOrFail($id);

        $validated = $request->validate([
            'type' => 'required|in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE',
            'severity' => 'required|in:LOW,MEDIUM,HIGH,CRITICAL',
            'description' => 'required|string',
        ]);

        $this->exceptionService->logException($shipment, $validated, Auth::user());

        return back()->with('success', 'Operational exception logged and flagged.');
    }

    public function resolveException(Request $request, $id, $exceptionId)
    {
        if (Auth::user()->isCustomer()) {
            abort(403);
        }

        $exception = ShipmentException::where('shipment_id', $id)->findOrFail($exceptionId);

        $validated = $request->validate([
            'resolution_notes' => 'required|string|min:5',
        ]);

        try {
            $this->exceptionService->resolveException($exception, $validated['resolution_notes'], Auth::user());
            return back()->with('success', 'Exception marked as RESOLVED.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['exception_error' => $e->getMessage()]);
        }
    }

    public function investigateException(Request $request, $id, $exceptionId)
    {
        if (Auth::user()->isCustomer()) {
            abort(403);
        }

        $exception = ShipmentException::where('shipment_id', $id)->findOrFail($exceptionId);

        $validated = $request->validate([
            'investigation_notes' => 'nullable|string',
        ]);

        try {
            $this->exceptionService->investigateException($exception, $validated['investigation_notes'] ?? null, Auth::user());
            return back()->with('success', 'Exception status escalated to INVESTIGATING.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['exception_error' => $e->getMessage()]);
        }
    }
}
