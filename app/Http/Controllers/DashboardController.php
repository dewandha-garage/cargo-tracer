<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\Carrier;
use App\Models\ShipmentException;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = Shipment::query();
        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // Single aggregated SQL query for dashboard KPIs (optimizes 6 queries into 1)
        $stats = (clone $query)->selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN status = "IN_TRANSIT" THEN 1 ELSE 0 END) as in_transit,
            SUM(CASE WHEN status = "DELIVERED" THEN 1 ELSE 0 END) as delivered,
            SUM(CASE WHEN is_delayed = 1 THEN 1 ELSE 0 END) as delayed_count,
            SUM(CASE WHEN status = "DELIVERED" AND actual_arrival IS NOT NULL AND actual_arrival <= expected_arrival THEN 1 ELSE 0 END) as on_time_delivered
        ')->first();

        $totalShipments = (int) ($stats->total ?? 0);
        $inTransitCount = (int) ($stats->in_transit ?? 0);
        $deliveredCount = (int) ($stats->delivered ?? 0);
        $delayedCount = (int) ($stats->delayed_count ?? 0);
        $deliveredTotal = $deliveredCount;
        $onTimeDeliveredCount = (int) ($stats->on_time_delivered ?? 0);
        $onTimeRate = $deliveredTotal > 0 ? round(($onTimeDeliveredCount / $deliveredTotal) * 100, 1) : null;
        
        $openExceptionsQuery = ShipmentException::whereIn('status', ['OPEN', 'INVESTIGATING']);
        if ($user->isCustomer()) {
            $openExceptionsQuery->whereHas('shipment', function ($q) use ($user) {
                $q->where('customer_id', $user->id);
            });
        }
        $openExceptionsCount = $openExceptionsQuery->count();

        // Carrier breakdown computed from live database records
        $carrierStats = (clone $query)
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name', 'carriers.code', DB::raw('count(shipments.id) as count'))
            ->groupBy('carriers.name', 'carriers.code')
            ->orderByDesc('count')
            ->get();

        $totalCarrierShipments = $carrierStats->sum('count');
        $carrierBreakdown = [];
        $carrierLabels = [];
        $carrierCounts = [];

        foreach ($carrierStats as $cs) {
            $percentage = $totalCarrierShipments > 0 ? round(($cs->count / $totalCarrierShipments) * 100, 1) : 0;
            $carrierBreakdown[] = [
                'name' => $cs->name,
                'code' => $cs->code,
                'count' => (int) $cs->count,
                'percentage' => $percentage,
            ];
            $carrierLabels[] = $cs->name;
            $carrierCounts[] = (int) $cs->count;
        }

        $recentShipments = (clone $query)
            ->with(['customer', 'carrier', 'origin', 'destination', 'latestTrackingEvent'])
            ->latest('id')
            ->limit(10)
            ->get();

        return view('dashboard.index', compact(
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'openExceptionsCount',
            'onTimeRate',
            'deliveredTotal',
            'onTimeDeliveredCount',
            'carrierStats',
            'carrierBreakdown',
            'carrierLabels',
            'carrierCounts',
            'recentShipments'
        ));
    }
}
