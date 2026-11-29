<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingsController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $carriers = Carrier::all();
        $locations = Location::all();

        return view('settings.index', compact('user', 'carriers', 'locations'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
        ]);

        $user->update($validated);

        return back()->with('success', 'Profile and enterprise settings updated successfully.');
    }
}

