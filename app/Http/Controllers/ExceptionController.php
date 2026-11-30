<?php

namespace App\Http\Controllers;

use App\Models\ShipmentException;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExceptionController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = ShipmentException::with(['shipment.carrier', 'shipment.origin', 'shipment.destination', 'reporter', 'resolver']);

        // Scope to customer's shipments if logged in as customer
        if ($user && $user->isCustomer()) {
            $customerShipmentIds = Shipment::where('customer_id', $user->id)->pluck('id');
            $query->whereIn('shipment_id', $customerShipmentIds);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $exceptions = $query->latest('id')->paginate(10)->withQueryString();

        $countQuery = ShipmentException::query();
        if ($user && $user->isCustomer()) {
            $countQuery->whereIn('shipment_id', $customerShipmentIds ?? []);
        }

        $openCount = (clone $countQuery)->where('status', 'OPEN')->count();
        $investigatingCount = (clone $countQuery)->where('status', 'INVESTIGATING')->count();
        $resolvedCount = (clone $countQuery)->where('status', 'RESOLVED')->count();

        return view('exceptions.index', compact('exceptions', 'openCount', 'investigatingCount', 'resolvedCount'));
    }
}
