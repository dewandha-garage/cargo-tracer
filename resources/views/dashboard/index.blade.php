@extends('layouts.app')

@section('title', 'Operations Dashboard - CargoTrace')
@section('page_title', 'Dashboard')

@section('content')
<div class="space-y-6 max-w-full">

    <!-- Solid Welcome Banner -->
    <div class="p-3.5 rounded-2xl bg-[#0a0f1d] border border-slate-800 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center space-x-3">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-cyan-500 to-emerald-500 text-slate-950 flex items-center justify-center font-black text-xs shrink-0 shadow-sm">
                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
            </div>
            <div>
                <div class="flex items-center space-x-2">
                    <span class="text-xs font-bold text-white">Welcome back, {{ Auth::user()->name }}!</span>
                    <span class="px-2 py-0.5 rounded text-[9px] font-mono font-bold uppercase {{ Auth::user()->isAdmin() ? 'bg-purple-950/80 text-purple-300 border border-purple-700/80' : (Auth::user()->isOperator() ? 'bg-cyan-950/80 text-cyan-300 border border-cyan-700/80' : 'bg-emerald-950/80 text-emerald-300 border border-emerald-700/80') }}">
                        {{ Auth::user()->role }}
                    </span>
                </div>
                <p class="text-[11px] text-slate-400">All live telemetry streams and logistics pipelines active.</p>
            </div>
        </div>
        <div class="flex items-center space-x-2 text-[11px] font-mono text-slate-400 self-end sm:self-center">
            <span class="flex items-center space-x-1.5 px-2.5 py-1 rounded-lg bg-emerald-950/40 text-emerald-400 border border-emerald-800/40">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>SECURE SESSION ACTIVE</span>
            </span>
        </div>
    </div>

    <!-- Role-Aware Welcome & Action Header -->
    @if(Auth::user()->isCustomer())
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 rounded-2xl glow-card border border-emerald-500/30 bg-gradient-to-r from-emerald-950/40 via-[#0a0f1d] to-[#0a0f1d]">
        <div class="space-y-1">
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-emerald-400">Client Logistics Self-Service Portal</span>
            </div>
            <h2 class="text-xl font-black text-white">Welcome, {{ Auth::user()->name }} @if(Auth::user()->company_name) • <span class="text-emerald-400 font-mono">{{ Auth::user()->company_name }}</span>@endif</h2>
            <p class="text-xs text-slate-400">Live telemetry of your electronics cargo, maritime corridors, and clearance documentation.</p>
        </div>
        <div class="flex items-center space-x-2.5 shrink-0">
            <a href="{{ route('shipments.create') }}" class="px-4 py-2.5 rounded-xl gradient-btn text-slate-950 font-bold text-xs shadow-lg shadow-cyan-500/20 transition flex items-center space-x-2">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>New Consignment</span>
            </a>
            <a href="{{ route('shipments.index') }}" class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs border border-slate-700 transition flex items-center space-x-1.5">
                <i class="fa-solid fa-box-archive text-xs"></i>
                <span>My Consignments</span>
            </a>
            <a href="{{ route('tracking.radar') }}" class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 font-bold text-xs border border-slate-700 transition flex items-center space-x-1.5">
                <i class="fa-solid fa-crosshairs text-xs"></i>
                <span>Radar View</span>
            </a>
        </div>
    </div>
    @else
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 rounded-2xl glow-card border {{ Auth::user()->isAdmin() ? 'border-purple-500/30 bg-gradient-to-r from-purple-950/40' : 'border-cyan-500/30 bg-gradient-to-r from-cyan-950/40' }} via-[#0a0f1d] to-[#0a0f1d]">
        <div class="space-y-1">
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full {{ Auth::user()->isAdmin() ? 'bg-purple-400' : 'bg-cyan-400' }} animate-pulse"></span>
                <span class="text-[10px] font-mono font-bold uppercase tracking-wider {{ Auth::user()->isAdmin() ? 'text-purple-300' : 'text-cyan-400' }}">
                    {{ Auth::user()->isAdmin() ? 'HQ Global Logistics Controller' : 'Central Dispatch Operations' }}
                </span>
            </div>
            <h2 class="text-xl font-black text-white">{{ Auth::user()->isAdmin() ? 'Enterprise Logistics Command Center' : 'Live Fleet Operations Terminal' }}</h2>
            <p class="text-xs text-slate-400">Active telemetry stream across 16 maritime ports, airport hubs, and storm transit cells.</p>
        </div>
        <div class="flex items-center space-x-2.5 shrink-0">
            @if(Auth::user()->isAdmin())
            <a href="{{ route('scenario.index') }}" class="px-3.5 py-2.5 rounded-xl bg-purple-950/80 hover:bg-purple-900 text-purple-200 font-bold text-xs border border-purple-700 transition flex items-center space-x-1.5">
                <i class="fa-solid fa-sliders text-xs"></i>
                <span>Scenario Tuning</span>
            </a>
            @endif
            <a href="{{ route('shipments.create') }}" class="px-4 py-2.5 rounded-xl gradient-btn text-slate-950 font-bold text-xs shadow-lg shadow-cyan-500/20 transition flex items-center space-x-2">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Dispatch Consignment</span>
            </a>
        </div>
    </div>
    @endif

    <!-- 5 Top Metric Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
        <!-- 1. Total Shipments -->
        <div class="glow-card p-4 rounded-2xl flex items-center space-x-3.5">
            <div class="w-11 h-11 rounded-xl bg-sky-950/80 text-sky-400 border border-sky-800/60 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
            <div>
                <span class="text-[11px] font-semibold text-slate-400 block leading-tight">Total Shipments</span>
                <span class="text-2xl font-black text-white font-mono mt-0.5">{{ $totalShipments }}</span>
            </div>
        </div>

        <!-- 2. In Transit -->
        <div class="glow-card p-4 rounded-2xl flex items-center space-x-3.5">
            <div class="w-11 h-11 rounded-xl bg-cyan-950/80 text-cyan-400 border border-cyan-800/60 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-truck-fast"></i>
            </div>
            <div>
                <span class="text-[11px] font-semibold text-slate-400 block leading-tight">In Transit</span>
                <span class="text-2xl font-black text-cyan-300 font-mono mt-0.5">{{ $inTransitCount }}</span>
            </div>
        </div>

        <!-- 3. Delivered -->
        <div class="glow-card p-4 rounded-2xl flex items-center space-x-3.5">
            <div class="w-11 h-11 rounded-xl bg-emerald-950/80 text-emerald-400 border border-emerald-800/60 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <span class="text-[11px] font-semibold text-slate-400 block leading-tight">Delivered</span>
                <span class="text-2xl font-black text-emerald-400 font-mono mt-0.5">{{ $deliveredCount }}</span>
            </div>
        </div>

        <!-- 4. Delayed -->
        <div class="glow-card p-4 rounded-2xl flex items-center space-x-3.5">
            <div class="w-11 h-11 rounded-xl bg-amber-950/80 text-amber-400 border border-amber-800/60 flex items-center justify-center text-lg shrink-0">
                <i class="fa-regular fa-clock"></i>
            </div>
            <div>
                <span class="text-[11px] font-semibold text-slate-400 block leading-tight">Delayed</span>
                <span class="text-2xl font-black text-amber-400 font-mono mt-0.5">{{ $delayedCount }}</span>
            </div>
        </div>

        <!-- 5. Open Exceptions -->
        <div class="glow-card p-4 rounded-2xl flex items-center space-x-3.5 col-span-2 sm:col-span-1">
            <div class="w-11 h-11 rounded-xl bg-rose-950/80 text-rose-400 border border-rose-800/60 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <span class="text-[11px] font-semibold text-slate-400 block leading-tight">Open Exceptions</span>
                <span class="text-2xl font-black text-rose-400 font-mono mt-0.5">{{ $openExceptionsCount }}</span>
            </div>
        </div>
    </div>

    <!-- 3 Middle Visual Panels -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        
        <!-- Panel 1: Shipments by Status (Bar Chart) -->
        <div class="lg:col-span-5 glow-card p-5 rounded-2xl flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-white">Shipments by Status</h3>
                    <span class="text-[10px] text-cyan-400 font-mono">Live DB</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-0.5">Overview of active supply chain status</p>
                <div class="flex flex-wrap items-center gap-3 text-[10px] text-slate-400 mt-2 font-medium">
                    <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-sm bg-cyan-400 mr-1 shadow-sm"></span> In Transit</span>
                    <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500 mr-1 shadow-sm"></span> Delivered</span>
                    <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-sm bg-amber-400 mr-1 shadow-sm"></span> Delayed</span>
                    <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-sm bg-rose-500 mr-1 shadow-sm"></span> Exceptions</span>
                </div>
            </div>

            <div class="h-44 relative mt-3">
                <canvas id="statusBarChart"></canvas>
            </div>

            <div class="mt-2 pt-2 border-t border-slate-800/80 flex items-center justify-end">
                <div class="bg-cyan-950/80 text-cyan-300 border border-cyan-800/60 px-3 py-1 rounded-lg text-xs font-bold font-mono">
                    {{ $totalShipments }} Total Shipments
                </div>
            </div>
        </div>

        <!-- Panel 2: Delivery Rate by Carrier (Donut Chart) -->
        <div class="lg:col-span-4 glow-card p-5 rounded-2xl flex flex-col justify-between">
            <div>
                <h3 class="text-sm font-bold text-white">Carrier Volume & On-Time Performance</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">On-time delivery performance across active carriers</p>
            </div>

            <div class="flex items-center justify-center my-2 relative h-40">
                <canvas id="carrierDonutChart"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                    <span class="text-xl font-black text-white font-mono">{{ $onTimeRate !== null ? $onTimeRate . '%' : 'N/A' }}</span>
                    <span class="text-[9px] {{ $onTimeRate !== null ? 'text-emerald-400' : 'text-slate-400' }} uppercase font-bold tracking-wider">
                        {{ $onTimeRate !== null ? 'On-Time' : 'No Deliveries' }}
                    </span>
                </div>
            </div>

            <div class="space-y-1.5 text-xs text-slate-300">
                @php
                    $palette = ['#06b6d4', '#f59e0b', '#10b981', '#a855f7', '#ec4899', '#3b82f6'];
                @endphp
                @forelse($carrierBreakdown as $idx => $cb)
                <div class="flex items-center justify-between">
                    <span class="flex items-center">
                        <span class="w-2.5 h-2.5 rounded-full mr-1.5 shadow-sm" style="background-color: {{ $palette[$idx % count($palette)] }}"></span>
                        {{ $cb['name'] }}
                    </span>
                    <span class="font-mono font-bold text-white">{{ $cb['percentage'] }}% <span class="text-[10px] text-slate-500">({{ $cb['count'] }})</span></span>
                </div>
                @empty
                <div class="text-center text-xs text-slate-500 py-3">
                    No active carrier consignments recorded.
                </div>
                @endforelse
            </div>
        </div>

        <!-- Panel 3: Shipment Mini Map Widget -->
        <div class="lg:col-span-3 glow-card p-5 rounded-2xl flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-white">Shipment Map</h3>
                    <a href="{{ route('tracking.radar') }}" class="text-[10px] text-cyan-400 font-bold hover:underline">Full Radar →</a>
                </div>
                <p class="text-[11px] text-slate-400 mt-0.5">Real-time corridors and hub pins</p>
            </div>

            <div id="miniMap" class="w-full h-44 rounded-xl border border-slate-700/80 my-2 shadow-inner"></div>

            <div class="flex items-center justify-between text-[10px] text-slate-400 font-mono">
                <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-emerald-500 mr-1"></span> A: Origin</span>
                <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-cyan-400 mr-1"></span> B: Transit</span>
                <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-amber-400 mr-1"></span> C: Destination</span>
            </div>
        </div>
    </div>

    <!-- Recent Shipments Table -->
    <div class="glow-card rounded-2xl overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-white">Recent Shipments</h3>
                <p class="text-[11px] text-slate-400">Latest active consignments and logistics checkpoints</p>
            </div>
            
            <div class="flex items-center space-x-2">
                <a href="{{ route('shipments.index') }}" class="px-3 py-1.5 text-xs font-bold bg-slate-800 border border-slate-700/80 rounded-xl text-slate-300 hover:text-white hover:bg-slate-700 flex items-center space-x-1.5 transition">
                    <i class="fa-solid fa-filter text-[10px] text-cyan-400"></i>
                    <span>Filter Directory</span>
                </a>
                <a href="{{ route('reports.export') }}" class="px-3 py-1.5 text-xs font-bold gradient-btn text-slate-950 rounded-xl flex items-center space-x-1.5 transition">
                    <i class="fa-solid fa-download text-[10px]"></i>
                    <span>Export CSV</span>
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-900/90 text-slate-400 uppercase tracking-wider text-[10px] border-b border-slate-800 font-bold">
                    <tr>
                        <th class="px-5 py-3">Shipment No.</th>
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Origin</th>
                        <th class="px-5 py-3">Destination</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">ETA</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80 font-sans">
                    @forelse($recentShipments as $s)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="px-5 py-3.5 font-bold text-cyan-400 font-mono">
                            <a href="{{ route('shipments.show', $s->id) }}" class="hover:underline">
                                {{ $s->shipment_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3.5 font-semibold text-white">
                            {{ $s->customer->name ?? 'Consignee Client' }}
                        </td>
                        <td class="px-5 py-3.5 text-slate-300">
                            {{ $s->origin->city }}, {{ $s->origin->country_code }}
                        </td>
                        <td class="px-5 py-3.5 text-slate-300">
                            {{ $s->destination->city }}, {{ $s->destination->country_code }}
                        </td>
                        <td class="px-5 py-3.5">
                            @if($s->is_delayed)
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-950/80 text-amber-300 border border-amber-800/60">Delayed</span>
                            @elseif($s->status === 'IN_TRANSIT')
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-cyan-950/80 text-cyan-300 border border-cyan-800/60">In Transit</span>
                            @elseif($s->status === 'DELIVERED')
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-950/80 text-emerald-300 border border-emerald-800/60">Delivered</span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700">{{ $s->status }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 font-mono text-slate-400">
                            {{ $s->estimated_arrival ? $s->estimated_arrival->format('Y-m-d') : $s->expected_arrival->format('Y-m-d') }}
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <a href="{{ route('shipments.show', $s->id) }}" class="inline-block px-3 py-1 bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-500 hover:to-cyan-500 text-white font-bold rounded-lg text-[11px] shadow-sm transition">
                                View / Track
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-8 text-center text-slate-500">No shipments found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // 1. Status Bar Chart (Cyan, Emerald, Amber, Rose)
    const ctxBar = document.getElementById('statusBarChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: ['In Transit', 'Delivered', 'Delayed', 'Exceptions'],
            datasets: [{
                data: [{{ $inTransitCount }}, {{ $deliveredCount }}, {{ $delayedCount }}, {{ $openExceptionsCount }}],
                backgroundColor: ['#06b6d4', '#10b981', '#f59e0b', '#f43f5e'],
                borderRadius: 6,
                barThickness: 28,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(51, 65, 85, 0.4)' }, ticks: { color: '#94a3b8' } },
                x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
            }
        }
    });

    // 2. Carrier Donut Chart (Dynamic from DB)
    const ctxDonut = document.getElementById('carrierDonutChart').getContext('2d');
    const dynamicCarrierLabels = {!! json_encode($carrierLabels) !!};
    const dynamicCarrierCounts = {!! json_encode($carrierCounts) !!};
    const hasCarrierData = dynamicCarrierCounts.length > 0;

    new Chart(ctxDonut, {
        type: 'doughnut',
        data: {
            labels: hasCarrierData ? dynamicCarrierLabels : ['No Consignments'],
            datasets: [{
                data: hasCarrierData ? dynamicCarrierCounts : [1],
                backgroundColor: hasCarrierData 
                    ? ['#06b6d4', '#f59e0b', '#10b981', '#a855f7', '#ec4899', '#3b82f6']
                    : ['#1e293b'],
                borderWidth: 0,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '76%',
            plugins: { legend: { display: false } }
        }
    });

    // 3. Mini Map Leaflet with A, B, C Pins
    document.addEventListener("DOMContentLoaded", function() {
        const miniMap = L.map('miniMap', { zoomControl: false }).setView([15.0, 105.0], 3);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: ''
        }).addTo(miniMap);

        const nodeA = [22.58, 114.28]; // Shenzhen
        const nodeB = [1.26, 103.82];  // Singapore
        const nodeC = [-6.10, 106.88]; // Jakarta

        L.polyline([nodeA, nodeB, nodeC], { color: '#06b6d4', weight: 3.5, opacity: 0.9 }).addTo(miniMap);

        const pinA = L.divIcon({ html: "<div class='w-5 h-5 rounded-md bg-emerald-500 text-slate-950 font-black text-[10px] flex items-center justify-center shadow-lg shadow-emerald-500/50'>A</div>", className: '', iconSize: [20, 20], iconAnchor: [10, 10] });
        const pinB = L.divIcon({ html: "<div class='w-5 h-5 rounded-md bg-cyan-400 text-slate-950 font-black text-[10px] flex items-center justify-center shadow-lg shadow-cyan-400/50'>B</div>", className: '', iconSize: [20, 20], iconAnchor: [10, 10] });
        const pinC = L.divIcon({ html: "<div class='w-5 h-5 rounded-md bg-amber-400 text-slate-950 font-black text-[10px] flex items-center justify-center shadow-lg shadow-amber-400/50'>C</div>", className: '', iconSize: [20, 20], iconAnchor: [10, 10] });

        L.marker(nodeA, { icon: pinA }).addTo(miniMap);
        L.marker(nodeB, { icon: pinB }).addTo(miniMap);
        L.marker(nodeC, { icon: pinC }).addTo(miniMap);
    });
</script>
@endpush
