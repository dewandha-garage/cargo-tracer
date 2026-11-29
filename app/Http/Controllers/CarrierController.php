<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Shipment;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    public function index()
    {
        $carriers = Carrier::withCount([
            'shipments as active_shipments_count' => function ($q) {
                $q->where('status', 'IN_TRANSIT');
            },
            'shipments as total_shipments_count'
        ])->get();

        return view('carriers.index', compact('carriers'));
    }

    public function update(Request $request, $id)
    {
        $carrier = Carrier::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
        ]);

        $carrier->update([
            'name' => $validated['name'],
            'contact_email' => $validated['contact_email'] ?? $carrier->contact_email,
            'contact_phone' => $validated['contact_phone'] ?? $carrier->contact_phone,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $carrier->is_active,
        ]);

        return back()->with('success', "Carrier {$carrier->name} updated successfully.");
    }
}
