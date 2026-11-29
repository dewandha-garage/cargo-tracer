<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\CurrencyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportsController extends Controller
{
    public function __construct(
        protected CurrencyService $currencyService
    ) {}

    /**
     * Unified query builder for report index and CSV export.
     * Enforces identical filters and customer isolation.
     */
    protected function buildReportQuery(Request $request, $user)
    {
        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination', 'exceptions']);

        // Strict customer data isolation
        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->query('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->query('date_to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return $query;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = $this->buildReportQuery($request, $user);

        $shipments = $query->latest('id')->paginate(15)->withQueryString();

        return view('reports.index', compact('shipments'));
    }

    /**
     * Export CSV Report (Strictly aligned with index filters & customer scope)
     */
    public function exportCsv(Request $request)
    {
        $user = Auth::user();
        $query = $this->buildReportQuery($request, $user);

        $shipments = $query->latest('id')->get();

        $fileName = 'CargoTrace_Report_' . date('Ymd_His') . '.csv';

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$fileName}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = [
            'Shipment Number',
            'Customer',
            'Origin',
            'Destination',
            'Carrier',
            'Cargo Type',
            'Weight (KG)',
            'Status',
            'Declared USD',
            'Currency',
            'Total Transaction',
            'Delayed',
            'Delay Hours',
            'Expected Departure',
            'Expected Arrival',
            'Actual Arrival'
        ];

        $callback = function () use ($shipments, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($shipments as $s) {
                fputcsv($file, [
                    $s->shipment_number,
                    $s->customer->name ?? '',
                    $s->origin->name ?? '',
                    $s->destination->name ?? '',
                    $s->carrier->name ?? '',
                    $s->cargo_type,
                    $s->total_weight_kg,
                    $s->status,
                    $s->declared_value_usd,
                    $s->currency,
                    $s->total_transaction_amount,
                    $s->is_delayed ? 'YES' : 'NO',
                    $s->delay_hours,
                    $s->expected_departure?->toIso8601String() ?? '',
                    $s->expected_arrival?->toIso8601String() ?? '',
                    $s->actual_arrival?->toIso8601String() ?? '',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
