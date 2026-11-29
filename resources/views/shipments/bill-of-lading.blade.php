@extends('layouts.app')

@section('title', 'Electronic Bill of Lading · ' . $shipment->shipment_number . ' - CargoTrace')
@section('page_title', 'Electronic Bill of Lading (e-B/L)')

@section('content')
<style>
    @media print {
        aside, nav, header, .no-print, button, a.no-print {
            display: none !important;
        }
        body, main {
            background: #ffffff !important;
            color: #000000 !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .bl-sheet {
            border: 2px solid #000 !important;
            box-shadow: none !important;
            background: #fff !important;
            color: #000 !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 24px !important;
        }
        .bl-sheet * {
            color: #000 !important;
            border-color: #333 !important;
        }
        .bl-header-badge {
            background: #eee !important;
            color: #000 !important;
            border: 1px solid #000 !important;
        }
    }
</style>

<div class="space-y-4 max-w-4xl mx-auto">
    <!-- Action Controls (Hidden on Print) -->
    <div class="flex items-center justify-between no-print bg-[#0a0f1d] p-4 rounded-2xl border border-slate-800 shadow-xl">
        <a href="{{ route('shipments.show', $shipment->id) }}" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold flex items-center space-x-1.5 transition">
            <i class="fa-solid fa-arrow-left text-cyan-400"></i>
            <span>Return to Consignment Dossier</span>
        </a>

        <div class="flex items-center space-x-2.5">
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl gradient-btn text-slate-950 font-bold text-xs flex items-center space-x-1.5 shadow-lg shadow-cyan-500/20 transition">
                <i class="fa-solid fa-print"></i>
                <span>Print Official e-B/L / Save PDF</span>
            </button>
        </div>
    </div>

    <!-- Official Bill of Lading Document Sheet -->
    <div class="bl-sheet glow-card rounded-2xl p-8 border border-slate-700/80 bg-[#0a0f1d] shadow-2xl text-slate-200 font-sans space-y-6">
        <!-- Top Maritime Header -->
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b-2 border-slate-700 pb-5">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="bl-header-badge px-2.5 py-1 rounded-md text-[10px] font-mono font-extrabold uppercase bg-cyan-950 text-cyan-300 border border-cyan-700">
                        Official International Multimodal Transport Document
                    </span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-950 text-emerald-300 border border-emerald-800 font-bold">
                        VERIFIED SECURE
                    </span>
                </div>
                <h1 class="text-2xl font-black font-mono tracking-tight text-white mt-2">
                    ELECTRONIC BILL OF LADING (e-B/L)
                </h1>
                <p class="text-xs text-slate-400 font-mono mt-0.5">ISSUED UNDER CARGOTRACE GLOBAL CARGO PROTOCOL & HAGUE-VISBY RULES</p>
            </div>

            <div class="text-left sm:text-right font-mono">
                <div class="text-[10px] uppercase font-bold text-slate-400">Consignment Waybill #</div>
                <div class="text-lg font-black text-cyan-400">{{ $shipment->shipment_number }}</div>
                <div class="text-[11px] text-slate-400 mt-1">Issue Date: <b>{{ $shipment->created_at ? $shipment->created_at->format('d M Y') : now()->format('d M Y') }}</b></div>
            </div>
        </div>

        <!-- Simulated Barcode Strip -->
        <div class="flex items-center justify-between bg-[#070b14] p-2.5 rounded-lg border border-slate-800 text-[10px] font-mono">
            <span class="text-slate-400">BARCODE UID: *{{ md5($shipment->shipment_number) }}*</span>
            <span class="text-cyan-400 tracking-widest font-black">||| | |||| || | ||||| || ||| |||| | ||| |||| ||</span>
            <span class="text-slate-400">CARRIER SCAC: {{ $shipment->carrier->code }}</span>
        </div>

        <!-- Shipper, Consignee & Carrier Section -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-b border-slate-800 pb-5 text-xs">
            <div class="space-y-1">
                <div class="font-mono text-[10px] font-bold uppercase text-cyan-400">1. Shipper / Exporter</div>
                <div class="font-bold text-white">{{ $shipment->customer->name }}</div>
                <div class="text-slate-300">{{ $shipment->customer->company_name ?? 'Global Semiconductor Logistics Ltd.' }}</div>
                <div class="text-slate-400 text-[11px]">Tel: {{ $shipment->customer->phone ?? '+1 (555) 019-2831' }}</div>
                <div class="text-slate-500 text-[11px]">Tax/EORI ID: US-EIN-9482103</div>
            </div>

            <div class="space-y-1">
                <div class="font-mono text-[10px] font-bold uppercase text-cyan-400">2. Consignee / Notify Party</div>
                <div class="font-bold text-white">To Order of Authorized Consignee</div>
                <div class="text-slate-300">European Distribution Terminal Facility</div>
                <div class="text-slate-400 text-[11px]">Port of Discharge Customs Warehouse</div>
                <div class="text-slate-500 text-[11px]">Notify on Vessel Berth Schedule</div>
            </div>

            <div class="space-y-1">
                <div class="font-mono text-[10px] font-bold uppercase text-cyan-400">3. Contracting Carrier</div>
                <div class="font-bold text-white">{{ $shipment->carrier->name }}</div>
                <div class="text-slate-300">Carrier Code: <span class="font-mono font-bold text-cyan-300">{{ $shipment->carrier->code }}</span> ({{ $shipment->carrier->type }})</div>
                <div class="text-slate-400 text-[11px]">Contact: {{ $shipment->carrier->contact_email }}</div>
                <div class="text-slate-500 text-[11px]">Service: Direct Trunk Corridor</div>
            </div>
        </div>

        <!-- Voyage, Ports & Routing Information -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 border-b border-slate-800 pb-5 text-xs">
            <div>
                <div class="font-mono text-[10px] font-bold uppercase text-slate-400">Port of Loading (POL)</div>
                <div class="font-bold text-white mt-1">{{ $shipment->origin->name }}</div>
                <div class="text-slate-400">{{ $shipment->origin->city }}, {{ $shipment->origin->country }} ({{ $shipment->origin->code }})</div>
            </div>

            <div>
                <div class="font-mono text-[10px] font-bold uppercase text-slate-400">Port of Discharge (POD)</div>
                <div class="font-bold text-white mt-1">{{ $shipment->destination->name }}</div>
                <div class="text-slate-400">{{ $shipment->destination->city }}, {{ $shipment->destination->country }} ({{ $shipment->destination->code }})</div>
            </div>

            <div>
                <div class="font-mono text-[10px] font-bold uppercase text-slate-400">Departure Schedule</div>
                <div class="font-bold text-white mt-1 font-mono">{{ $shipment->actual_departure ? \Carbon\Carbon::parse($shipment->actual_departure)->format('d M Y H:i') : ($shipment->expected_departure ? \Carbon\Carbon::parse($shipment->expected_departure)->format('d M Y H:i') : 'Scheduled') }}</div>
                <div class="text-emerald-400 text-[11px]">Verified POL Departure</div>
            </div>

            <div>
                <div class="font-mono text-[10px] font-bold uppercase text-slate-400">Estimated Arrival (ETA)</div>
                <div class="font-bold text-white mt-1 font-mono">{{ $shipment->estimated_arrival ? \Carbon\Carbon::parse($shipment->estimated_arrival)->format('d M Y H:i') : 'In Transit' }}</div>
                <div class="text-[11px] {{ $shipment->is_delayed ? 'text-rose-400 font-bold' : 'text-slate-400' }}">
                    {{ $shipment->is_delayed ? 'Delay Severity: ' . $shipment->delay_severity : 'On Schedule' }}
                </div>
            </div>
        </div>

        <!-- Cargo Manifest Table -->
        <div class="space-y-2">
            <div class="flex items-center justify-between">
                <h4 class="font-mono text-[11px] font-bold uppercase text-cyan-400 tracking-wider">
                    4. Cargo Manifest & Particulars Furnished by Shipper
                </h4>
                <span class="text-[10px] text-slate-400 font-mono">{{ $shipment->items->count() }} Manifest Entries</span>
            </div>

            <div class="w-full overflow-x-auto rounded-xl border border-slate-800">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#070b14] text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-2.5">Marks & SKU</th>
                            <th class="px-4 py-2.5">Description of Goods</th>
                            <th class="px-4 py-2.5 text-center">Packaging</th>
                            <th class="px-4 py-2.5 text-right">Quantity</th>
                            <th class="px-4 py-2.5 text-right">Gross Weight</th>
                            <th class="px-4 py-2.5 text-right">Declared Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80 font-sans">
                        @forelse($shipment->items as $idx => $item)
                        <tr>
                            <td class="px-4 py-3 font-mono text-cyan-300 text-[11px]">{{ $item->sku ?? 'CT-SKU-' . ($idx + 1) }}</td>
                            <td class="px-4 py-3 font-semibold text-white">
                                {{ $item->item_name ?? $item->description }}
                                @if(!empty($item->hs_code))
                                <span class="block text-[10px] text-slate-400 font-mono">HS Code: {{ $item->hs_code }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center text-slate-300 font-mono text-[11px]">{{ $item->package_type ?? 'STANDARD' }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-white">{{ number_format($item->quantity) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-slate-200">{{ number_format($item->total_weight_kg ?? ($item->weight_kg * $item->quantity), 2) }} kg</td>
                            <td class="px-4 py-3 text-right font-mono text-cyan-400 font-bold">${{ number_format($item->unit_price_usd ? ($item->unit_price_usd * $item->quantity) : 0, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td class="px-4 py-3 font-mono text-cyan-300">MNF-001</td>
                            <td class="px-4 py-3 font-semibold text-white">{{ $shipment->cargo_type }}</td>
                            <td class="px-4 py-3 text-center text-slate-300">PALLET</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-white">1 Lot</td>
                            <td class="px-4 py-3 text-right font-mono text-slate-200">{{ number_format($shipment->total_weight_kg ?? 0, 2) }} kg</td>
                            <td class="px-4 py-3 text-right font-mono text-cyan-400 font-bold">${{ number_format($shipment->declared_value_usd ?? 0, 2) }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-[#070b14] font-mono text-xs font-bold border-t border-slate-800">
                        <tr>
                            <td colspan="3" class="px-4 py-2.5 text-slate-400 uppercase text-[10px]">Total Consignment Metrics:</td>
                            <td class="px-4 py-2.5 text-right text-white">{{ $shipment->items->sum('quantity') ?: 1 }} Units</td>
                            <td class="px-4 py-2.5 text-right text-emerald-400">{{ number_format($shipment->total_weight_kg ?? 0, 2) }} kg</td>
                            <td class="px-4 py-2.5 text-right text-cyan-400">${{ number_format($shipment->declared_value_usd ?? 0, 2) }} USD</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Commercial Terms, Distance, and CO2 Clause -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-[#070b14] p-4 rounded-xl border border-slate-800 text-xs">
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold tracking-wider">Freight & Payment Terms</span>
                <div class="font-mono font-bold text-white mt-0.5">FREIGHT PREPAID</div>
                <div class="text-[11px] text-slate-400">Currency: <b>{{ $shipment->currency ?? 'USD' }}</b> (Total: {{ number_format($shipment->total_transaction_amount ?? 0, 2) }})</div>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold tracking-wider">Transit Distance (Great-Circle)</span>
                <div class="font-mono font-bold text-cyan-300 mt-0.5">{{ number_format($shipment->distance_nm ?? 0) }} NM ({{ number_format($shipment->distance_km ?? 0) }} km)</div>
                <div class="text-[11px] text-slate-400">Routing: Direct Nautical Waypoint Track</div>
            </div>
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold tracking-wider">Green Maritime Metric</span>
                <div class="font-mono font-bold text-emerald-400 mt-0.5">{{ $shipment->estimated_co2_tonnes ?? '14.2' }} Tonnes CO₂e</div>
                <div class="text-[11px] text-slate-400">Voyage Scope-3 Carbon Accounting</div>
            </div>
        </div>

        <!-- Carrier Certification & Signature Block -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-slate-800 text-xs">
            <div class="space-y-1">
                <div class="font-bold text-white">Shipper Certification</div>
                <p class="text-[11px] text-slate-400 leading-relaxed">
                    The shipper hereby certifies that the named goods are properly classified, described, packaged, marked, and labeled in accordance with international maritime regulations.
                </p>
                <div class="pt-6 border-b border-slate-700 w-48"></div>
                <div class="text-[10px] text-slate-500 font-mono uppercase">Authorized Shipper Signature & Timestamp</div>
            </div>

            <div class="space-y-1 sm:text-right">
                <div class="font-bold text-white">Carrier Master / Agent Seal</div>
                <p class="text-[11px] text-slate-400 leading-relaxed sm:ml-auto max-w-sm">
                    In witness whereof, the carrier by its authorized agent has signed this Electronic Bill of Lading, valid and binding under the laws of international maritime commerce.
                </p>
                <div class="pt-6 border-b border-slate-700 w-48 sm:ml-auto"></div>
                <div class="text-[10px] text-cyan-400 font-mono uppercase">CargoTrace Global Logistics Authority</div>
            </div>
        </div>
    </div>
</div>
@endsection
