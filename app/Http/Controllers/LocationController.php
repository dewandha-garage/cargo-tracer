<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\CountryFlagService;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index()
    {
        $locations = Location::withCount([
            'originShipments as outbound_count' => function ($q) {
                $q->where('status', 'IN_TRANSIT');
            },
            'destinationShipments as inbound_count' => function ($q) {
                $q->where('status', 'IN_TRANSIT');
            }
        ])->get();

        return view('locations.index', compact('locations'));
    }

    public function update(Request $request, $id)
    {
        $location = Location::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'city' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $location->update($validated);

        return back()->with('success', "Location {$location->name} updated successfully.");
    }
}
