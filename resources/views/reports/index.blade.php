@extends('layouts.app')

@section('title', 'Certified Reports & Customs Manifest - CargoTrace')
@section('page_title', 'Reports')

@section('content')
<div class="space-y-6">
    <!-- Filter & Export Action Bar -->
    <div class="glow-card p-6 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 font-mono">Customs & Compliance</span>
            </div>
            <h2 class="text-xl font-black text-white mt-1">Shipping Manifest & Audit Reports</h2>
            <p class="text-xs text-slate-400">Generate certified freight movement manifests and export raw ledger data for customs inspection.</p>
        </div>

        <div class="flex items-center space-x-3">
            <a href="{{ route('reports.export', request()->query()) }}" class="px-4 py-2.5 gradient-btn text-slate-950 rounded-xl text-xs font-bold shadow-lg shadow-cyan-500/20 flex items-center space-x-2 transition">
                <i class="fa-solid fa-file-csv text-sm"></i>
                <span>Download Certified CSV</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="glow-card p-4 rounded-2xl">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Date From</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-cyan-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Date To</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-cyan-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Status</label>
                <select name="status" class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-cyan-500">
                    <option value="">All Statuses</option>
                    <option value="CREATED" {{ request('status') === 'CREATED' ? 'selected' : '' }}>CREATED</option>
                    <option value="BOOKED" {{ request('status') === 'BOOKED' ? 'selected' : '' }}>BOOKED</option>
                    <option value="PICKED_UP" {{ request('status') === 'PICKED_UP' ? 'selected' : '' }}>PICKED_UP</option>
                    <option value="IN_TRANSIT" {{ request('status') === 'IN_TRANSIT' ? 'selected' : '' }}>IN_TRANSIT</option>
                    <option value="DELIVERED" {{ request('status') === 'DELIVERED' ? 'selected' : '' }}>DELIVERED</option>
                    <option value="CANCELLED" {{ request('status') === 'CANCELLED' ? 'selected' : '' }}>CANCELLED</option>
                </select>
            </div>
            <div class="flex items-center space-x-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-xs rounded-xl transition flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-filter text-xs"></i>
                    <span>Apply Filter</span>
                </button>
                @if(request()->hasAny(['date_from', 'date_to', 'status']))
                <a href="{{ route('reports.index') }}" class="px-3 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">
                    Reset
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Quick Metrics Summary Bar -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="glow-card p-4 rounded-xl border border-slate-800">
            <span class="text-[10px] uppercase font-bold text-slate-400 block">Total Matched</span>
            <span class="text-xl font-black text-white font-mono mt-0.5 block">{{ $shipments->total() }}</span>
        </div>
        <div class="glow-card p-4 rounded-xl border border-slate-800">
            <span class="text-[10px] uppercase font-bold text-slate-400 block">In Transit</span>
            <span class="text-xl font-black text-cyan-400 font-mono mt-0.5 block">{{ $shipments->where('status', 'IN_TRANSIT')->count() }} Active</span>
        </div>
        <div class="glow-card p-4 rounded-xl border border-slate-800">
            <span class="text-[10px] uppercase font-bold text-slate-400 block">Delayed Consignments</span>
            <span class="text-xl font-black text-rose-400 font-mono mt-0.5 block">{{ $shipments->where('is_delayed', true)->count() }}</span>
        </div>
        <div class="glow-card p-4 rounded-xl border border-slate-800">
            <span class="text-[10px] uppercase font-bold text-slate-400 block">Delivered Consignments</span>
            <span class="text-xl font-black text-emerald-400 font-mono mt-0.5 block">{{ $shipments->where('status', 'DELIVERED')->count() }} Closed</span>
        </div>
    </div>

    <!-- Reports Data Table -->
    <div class="glow-card rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-[#0a0f1d]/90 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="px-5 py-3.5">Shipment Ref</th>
                        <th class="px-5 py-3.5">Consignee</th>
                        <th class="px-5 py-3.5">Trade Corridor</th>
                        <th class="px-5 py-3.5">Carrier Line</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Transaction Amount</th>
                        <th class="px-5 py-3.5 text-right">Audit Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-sans">
                    @inject('currencyService', 'App\Services\CurrencyService')
                    @foreach($shipments as $s)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="px-5 py-3.5 font-mono font-bold text-white">
                            <a href="{{ route('shipments.show', $s->id) }}" class="text-cyan-400 hover:text-cyan-300 hover:underline">
                                {{ $s->shipment_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3.5 font-medium text-slate-200">{{ $s->customer->name }}</td>
                        <td class="px-5 py-3.5 text-slate-300 font-medium">
                            {{ $s->origin->city }} 
                            <i class="fa-solid fa-arrow-right text-[10px] mx-1 text-cyan-400"></i>
                            {{ $s->destination->city }}
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-[#0a0f1d] border border-slate-700 text-slate-300">
                                {{ $s->carrier->name }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-mono font-bold {{ $s->is_delayed ? 'bg-rose-950/80 text-rose-300 border border-rose-800' : 'bg-emerald-950/80 text-emerald-300 border border-emerald-800' }}">
                                {{ $s->status }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 font-mono font-bold text-cyan-300">
                            {{ $currencyService->format($s->total_transaction_amount, $s->currency) }}
                        </td>
                        <td class="px-5 py-3.5 text-right font-mono text-[11px] text-slate-500">
                            {{ $s->created_at->format('Y-m-d H:i') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-800/80 bg-[#0a0f1d]/60">
            {{ $shipments->links() }}
        </div>
    </div>
</div>
@endsection
