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
        if (Auth::user() && Auth::user()->isCustomer()) {
            abort(403, 'Customer role is restricted from exception management.');
        }

        $query = ShipmentException::with(['shipment.carrier', 'shipment.origin', 'shipment.destination', 'reporter', 'resolver']);

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $exceptions = $query->latest('id')->paginate(10)->withQueryString();

        $openCount = ShipmentException::where('status', 'OPEN')->count();
        $investigatingCount = ShipmentException::where('status', 'INVESTIGATING')->count();
        $resolvedCount = ShipmentException::where('status', 'RESOLVED')->count();

        return view('exceptions.index', compact('exceptions', 'openCount', 'investigatingCount', 'resolvedCount'));
    }
}
