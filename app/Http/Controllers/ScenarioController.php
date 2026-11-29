<?php

namespace App\Http\Controllers;

use App\Models\ScenarioConfig;
use App\Models\Shipment;
use App\Models\User;
use App\Models\AuditLog;
use App\Services\DelayClassifierService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ScenarioController extends Controller
{
    public function __construct(
        protected DelayClassifierService $delayClassifier
    ) {}

    /**
     * Display Scenario & Group Delay Tuning Control Room
     */
    public function index()
    {
        $user = Auth::user();
        if ($user->isCustomer()) {
            abort(403, 'Unauthorized access to Scenario tuning.');
        }

        $scenario = ScenarioConfig::getActive();
        $presets = ScenarioConfig::getPresets();
        $users = User::orderBy('role')->orderBy('name')->get();
        $delayedShipmentsCount = Shipment::where('is_delayed', true)->count();
        $totalShipmentsCount = Shipment::count();

        return view('scenario.index', compact(
            'scenario',
            'presets',
            'users',
            'delayedShipmentsCount',
            'totalShipmentsCount'
        ));
    }

    /**
     * Update active scenario thresholds (Preset Switch or Custom Tuning)
     */
    public function update(Request $request)
    {
        $user = Auth::user();
        if (!$user->isAdmin()) {
            abort(403, 'Only Administrators may tune scenario parameters.');
        }

        $scenario = ScenarioConfig::getActive();
        $oldValues = $scenario->toArray();

        if ($request->filled('preset')) {
            $presets = ScenarioConfig::getPresets();
            $code = $request->input('preset');

            if (!isset($presets[$code])) {
                return back()->with('error', 'Unknown scenario preset.');
            }

            $p = $presets[$code];
            $scenario->update([
                'group_code' => $p['group_code'],
                'route_corridor' => $p['route_corridor'],
                'low_threshold_hours' => $p['low_threshold_hours'],
                'high_threshold_hours' => $p['high_threshold_hours'],
                'primary_exception' => $p['primary_exception'],
                'kpi_focus' => $p['kpi_focus'],
            ]);

            $message = "Switched to Group Preset [{$code}] ({$p['low_threshold_hours']}h / {$p['high_threshold_hours']}h).";
        } else {
            $validated = $request->validate([
                'group_code' => 'required|string|max:32',
                'route_corridor' => 'required|string|max:180',
                'low_threshold_hours' => 'required|integer|min:1|max:168',
                'high_threshold_hours' => 'required|integer|gt:low_threshold_hours|max:720',
                'primary_exception' => 'required|string|max:48',
                'kpi_focus' => 'nullable|string|max:120',
            ]);

            $scenario->update([
                'group_code' => strtoupper($validated['group_code']),
                'route_corridor' => $validated['route_corridor'],
                'low_threshold_hours' => $validated['low_threshold_hours'],
                'high_threshold_hours' => $validated['high_threshold_hours'],
                'primary_exception' => $validated['primary_exception'],
                'kpi_focus' => $validated['kpi_focus'] ?? $scenario->kpi_focus,
            ]);

            $message = "Scenario parameters updated (Low: {$scenario->low_threshold_hours}h, High: {$scenario->high_threshold_hours}h).";
        }

        // Recalculate delays across all active shipments
        $recalculated = $this->delayClassifier->recalculateAllShipments();

        // Audit Trail
        AuditLog::create([
            'user_id' => $user->id,
            'actor_role' => $user->role,
            'action' => 'SCENARIO_CONFIG_UPDATED',
            'entity_type' => ScenarioConfig::class,
            'entity_id' => $scenario->id,
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'old_values' => $oldValues,
            'new_values' => $scenario->toArray(),
        ]);

        return redirect()->route('scenario.index')->with('success', "{$message} Evaluated {$recalculated} active consignments.");
    }

    /**
     * Reset to default scenario configuration
     */
    public function reset(Request $request)
    {
        $user = Auth::user();
        if (!$user->isAdmin()) {
            abort(403);
        }

        $presets = ScenarioConfig::getPresets();
        $def = $presets['DEFAULT'];

        $scenario = ScenarioConfig::getActive();
        $scenario->update($def);

        $recalculated = $this->delayClassifier->recalculateAllShipments();

        AuditLog::create([
            'user_id' => $user->id,
            'actor_role' => $user->role,
            'action' => 'SCENARIO_CONFIG_RESET',
            'entity_type' => ScenarioConfig::class,
            'entity_id' => $scenario->id,
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'old_values' => [],
            'new_values' => $def,
        ]);

        return redirect()->route('scenario.index')->with('success', "Scenario reset to DEFAULT preset (6h/24h). {$recalculated} consignments re-assessed.");
    }

    /**
     * Quick Add User Account
     */
    public function storeUser(Request $request)
    {
        $user = Auth::user();
        if (!$user->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email|max:180',
            'role' => 'required|in:admin,operator,customer',
            'company_name' => 'nullable|string|max:180',
            'password' => 'required|string|min:6',
        ]);

        $newUser = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'company_name' => $validated['company_name'] ?? 'Global Partner Corp',
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'actor_role' => $user->role,
            'action' => 'USER_CREATED',
            'entity_type' => User::class,
            'entity_id' => $newUser->id,
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'old_values' => [],
            'new_values' => ['email' => $newUser->email, 'role' => $newUser->role],
        ]);

        return redirect()->route('scenario.index')->with('success', "User account [{$newUser->name} ({$newUser->role})] created successfully.");
    }
}
