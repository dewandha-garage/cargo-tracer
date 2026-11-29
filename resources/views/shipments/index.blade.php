@extends('layouts.app')

@section('title', 'Shipments Directory - CargoTrace')
@section('page_title', 'Shipments')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full {{ Auth::user()->isCustomer() ? 'bg-emerald-400' : 'bg-cyan-400' }} animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider {{ Auth::user()->isCustomer() ? 'text-emerald-400' : 'text-cyan-400' }} font-mono">
                    {{ Auth::user()->isCustomer() ? 'Client Consignment Portal' : 'Consignment Manifests' }}
                </span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-white mt-1">
                {{ Auth::user()->isCustomer() ? 'My Electronics Consignments' : 'Electronics Shipments Directory' }}
            </h1>
            <p class="text-xs text-slate-400">Filterable consignments, automated delay indicators, and transit state tracking.</p>
        </div>

        <div class="flex items-center space-x-2">
            @if(!Auth::user()->isCustomer())
                <a href="{{ route('reports.export') }}" class="inline-flex items-center px-3.5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white font-semibold text-xs rounded-xl border border-slate-700 transition">
                    <i class="fa-solid fa-file-csv mr-2 text-cyan-400"></i> Export CSV
                </a>
            @else
                <a href="{{ route('tracking.radar') }}" class="inline-flex items-center px-3.5 py-2.5 bg-slate-800 hover:bg-slate-700 text-cyan-300 font-semibold text-xs rounded-xl border border-slate-700 transition">
                    <i class="fa-solid fa-crosshairs mr-2 text-xs"></i> Live Radar
                </a>
            @endif
            <a href="{{ route('shipments.create') }}" class="inline-flex items-center px-4 py-2.5 gradient-btn text-slate-950 font-bold text-xs rounded-xl shadow-lg shadow-cyan-500/20 transition">
                <i class="fa-solid fa-plus mr-2 text-xs"></i> New Consignment
            </a>
        </div>
    </div>

    <!-- Search & Filter Controls (Slide 10 & UAS P3.9 Date Range) -->
    <div class="glow-card p-5 rounded-2xl">
        <form method="GET" action="{{ route('shipments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-7 gap-3">
            <!-- Search Text -->
            <div class="xl:col-span-2">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Search Consignment</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Search by manifest #, cargo..."
                        class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-[#0a0f1d] border border-slate-700/80 text-white placeholder-slate-500 focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none transition">
                </div>
            </div>

            <!-- Status Filter -->
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Status</label>
                <select name="status" class="w-full px-3 py-2 text-xs rounded-xl bg-[#0a0f1d] border border-slate-700/80 text-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none transition">
                    <option value="">All Statuses</option>
                    @foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED'] as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Carrier Filter -->
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Carrier</label>
                <select name="carrier_id" class="w-full px-3 py-2 text-xs rounded-xl bg-[#0a0f1d] border border-slate-700/80 text-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none transition">
                    <option value="">All Carriers</option>
                    @foreach($carriers as $c)
                        <option value="{{ $c->id }}" {{ request('carrier_id') == $c->id ? 'selected' : '' }}>{{ $c->code }} - {{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Date From (P3.9) -->
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">From Date</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}"
                    class="w-full px-3 py-2 text-xs rounded-xl bg-[#0a0f1d] border border-slate-700/80 text-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none transition">
            </div>

            <!-- Date To (P3.9) -->
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">To Date</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}"
                    class="w-full px-3 py-2 text-xs rounded-xl bg-[#0a0f1d] border border-slate-700/80 text-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none transition">
            </div>

            <!-- Submit / Reset -->
            <div class="flex items-end space-x-2">
                <button type="submit" class="flex-1 py-2 px-3 gradient-btn text-slate-950 font-bold text-xs rounded-xl shadow-md transition">
                    Filter
                </button>
                <a href="{{ route('shipments.index') }}" class="py-2 px-3 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-300 font-semibold text-xs rounded-xl transition text-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Shipments Table -->
    <div class="glow-card rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-[#0a0f1d]/90 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="px-6 py-4">Shipment #</th>
                        <th class="px-6 py-4">Customer / Consignee</th>
                        <th class="px-6 py-4">Cargo Specs</th>
                        <th class="px-6 py-4">Routing Hubs</th>
                        <th class="px-6 py-4">Carrier</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Schedule & Health</th>
                        <th class="px-6 py-4 text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-sans">
                    @forelse($shipments as $s)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="px-6 py-4 font-mono font-bold text-white">
                            <a href="{{ route('shipments.show', $s->id) }}" class="text-cyan-400 hover:text-cyan-300 hover:underline">
                                {{ $s->shipment_number }}
                            </a>
                            <span class="block text-[10px] text-slate-500 font-sans mt-0.5 font-normal">ID: #{{ $s->id }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-slate-200">{{ $s->customer->company_name ?? $s->customer->name }}</div>
                            <div class="text-[11px] text-slate-400">{{ $s->customer->email }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="font-medium text-slate-200 block truncate max-w-xs">{{ $s->cargo_type }}</span>
                            <span class="text-[11px] text-slate-500 font-mono">{{ number_format($s->total_weight_kg) }} kg • {{ $s->total_volume_cbm }} CBM</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-xs font-semibold text-slate-200">
                                {{ $s->origin->city }} ({{ $s->origin->code }})
                                <i class="fa-solid fa-arrow-right text-[10px] mx-1 text-cyan-400"></i>
                                {{ $s->destination->city }} ({{ $s->destination->code }})
                            </div>
                            <span class="text-[10px] text-slate-400">{{ $s->origin->country }} to {{ $s->destination->country }}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-[#0a0f1d] text-cyan-300 border border-slate-700">
                                {{ $s->carrier->code }} ({{ $s->carrier->type }})
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @php
                                $badgeClasses = match($s->status) {
                                    'CREATED' => 'bg-slate-900 text-slate-300 border-slate-700',
                                    'BOOKED' => 'bg-indigo-950/80 text-indigo-300 border-indigo-800',
                                    'PICKED_UP' => 'bg-cyan-950/80 text-cyan-300 border-cyan-800',
                                    'IN_TRANSIT' => 'bg-sky-950/80 text-sky-300 border-sky-800',
                                    'DELIVERED' => 'bg-emerald-950/80 text-emerald-300 border-emerald-800',
                                    'CANCELLED' => 'bg-rose-950/80 text-rose-300 border-rose-800',
                                    default => 'bg-slate-900 text-slate-300 border-slate-700'
                                };
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-mono font-bold border {{ $badgeClasses }}">
                                {{ $s->status }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($s->is_delayed)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-rose-950/80 text-rose-300 border border-rose-800/80">
                                    <i class="fa-solid fa-clock-rotate-left mr-1"></i> +{{ $s->delay_hours }}h ({{ $s->delay_severity }})
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-emerald-950/80 text-emerald-300 border border-emerald-800/80">
                                    <i class="fa-solid fa-check mr-1 text-[9px]"></i> On-Schedule
                                </span>
                            @endif

                            @if($s->openExceptions->count() > 0)
                                <span class="block mt-1 text-[10px] text-rose-400 font-semibold">
                                    <i class="fa-solid fa-triangle-exclamation mr-0.5"></i> {{ $s->openExceptions->count() }} active exception
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            <a href="{{ route('shipments.show', $s->id) }}" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-400 hover:text-cyan-300 border border-slate-700 text-xs font-semibold transition">
                                View <i class="fa-solid fa-arrow-right ml-1.5 text-[10px]"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-slate-500">
                            <i class="fa-solid fa-inbox text-3xl mb-2 block text-slate-600"></i>
                            No shipments matching your filter criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Links -->
        <div class="px-6 py-4 border-t border-slate-800/80 bg-[#0a0f1d]/60">
            {{ $shipments->links() }}
        </div>
    </div>
</div>
@endsection
