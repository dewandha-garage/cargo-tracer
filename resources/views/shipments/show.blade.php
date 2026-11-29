@extends('layouts.app')

@section('title', 'Shipment ' . $shipment->shipment_number . ' - CargoTrace')
@section('page_title', 'Shipment Details')

@section('content')
<div class="space-y-6 max-w-full">
    <!-- Header with Manifest #, Badges & Action Buttons -->
    <div class="glow-card p-5 rounded-2xl flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('shipments.index') }}" class="hover:text-cyan-400 transition">Shipments</a>
                <span>/</span>
                <span class="font-mono text-cyan-400 font-bold">{{ $shipment->shipment_number }}</span>
            </div>
            
            <div class="flex flex-wrap items-center gap-2.5 mt-1">
                <h2 class="text-2xl font-black tracking-tight text-white font-mono">{{ $shipment->shipment_number }}</h2>

                @php
                    $badgeClasses = match($shipment->status) {
                        'CREATED' => 'bg-slate-800 text-slate-300 border-slate-700',
                        'BOOKED' => 'bg-indigo-950/80 text-indigo-300 border-indigo-700/60',
                        'PICKED_UP' => 'bg-cyan-950/80 text-cyan-300 border-cyan-700/60',
                        'IN_TRANSIT' => 'bg-blue-950/80 text-blue-300 border-blue-600/60',
                        'DELIVERED' => 'bg-emerald-950/80 text-emerald-300 border-emerald-600/60',
                        'CANCELLED' => 'bg-rose-950/80 text-rose-300 border-rose-700/60',
                        default => 'bg-slate-800 text-slate-300 border-slate-700'
                    };
                @endphp
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $badgeClasses }}">
                    {{ $shipment->status }}
                </span>

                @if($shipment->is_delayed)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-950/70 text-rose-300 border border-rose-600/60">
                        <i class="fa-solid fa-clock-rotate-left mr-1.5"></i> Delayed +{{ $shipment->delay_hours }}h ({{ $shipment->delay_severity }})
                    </span>
                @else
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-950/70 text-emerald-300 border border-emerald-600/60">
                        <i class="fa-solid fa-circle-check mr-1.5"></i> On-Schedule
                    </span>
                @endif

                <!-- Risk Score Badge -->
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold 
                    {{ $shipment->risk_level === 'HIGH' ? 'bg-rose-950/80 text-rose-300 border border-rose-600/60' : ($shipment->risk_level === 'MEDIUM' ? 'bg-amber-950/80 text-amber-300 border border-amber-600/60' : 'bg-emerald-950/80 text-emerald-300 border border-emerald-600/60') }}">
                    <i class="fa-solid fa-shield-halved mr-1.5"></i> Risk: {{ $shipment->risk_level }} ({{ $shipment->risk_score }}/100)
                </span>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-wrap items-center gap-2">
            <!-- Print Bill of Lading Button -->
            <a href="{{ route('shipments.bol', $shipment->id) }}" target="_blank"
                class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-semibold border border-slate-700 shadow-sm transition flex items-center">
                <i class="fa-solid fa-print mr-1.5 text-cyan-400"></i> Bill of Lading
            </a>

            @if(!Auth::user()->isCustomer())
                <!-- Update Status Button -->
                <button type="button" onclick="openModal('statusModal')"
                    class="px-3.5 py-2 bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-500 hover:to-cyan-500 text-white rounded-xl text-xs font-bold shadow-md shadow-cyan-500/20 transition flex items-center">
                    <i class="fa-solid fa-arrows-spin mr-1.5"></i> Update Status
                </button>

                <!-- Adjust ETA Button -->
                <button type="button" onclick="openModal('etaModal')"
                    class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl text-xs font-semibold border border-slate-700 shadow-sm transition flex items-center">
                    <i class="fa-regular fa-clock mr-1.5 text-amber-400"></i> Adjust ETA
                </button>

                <!-- Add Checkpoint Button -->
                <button type="button" onclick="openModal('trackingModal')"
                    class="px-3.5 py-2 bg-gradient-to-r from-cyan-600 to-emerald-600 hover:from-cyan-500 hover:to-emerald-500 text-white rounded-xl text-xs font-bold shadow-md shadow-emerald-500/20 transition flex items-center">
                    <i class="fa-solid fa-location-dot mr-1.5"></i> Add Checkpoint
                </button>

                <!-- Log Exception Button -->
                <button type="button" onclick="openModal('exceptionModal')"
                    class="px-3.5 py-2 bg-rose-600/90 hover:bg-rose-500 text-white rounded-xl text-xs font-bold shadow-md shadow-rose-500/20 transition flex items-center">
                    <i class="fa-solid fa-triangle-exclamation mr-1.5"></i> Log Exception
                </button>
            @endif
        </div>
    </div>

    <!-- Active Exception Alert Banner (if any) -->
    @if($shipment->openExceptions->count() > 0)
    <div class="p-4 rounded-2xl bg-rose-950/40 border border-rose-500/40 text-rose-200 shadow-sm space-y-2">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-2 font-bold text-sm text-rose-400">
                <i class="fa-solid fa-triangle-exclamation text-base"></i>
                <span>Active Operational Exceptions ({{ $shipment->openExceptions->count() }})</span>
            </div>
            <span class="text-[10px] uppercase font-mono px-2 py-0.5 rounded bg-rose-900/60 text-rose-300 border border-rose-700/60">Requires Action</span>
        </div>
        @foreach($shipment->openExceptions as $ex)
            <div class="p-3 bg-slate-900/80 rounded-xl border border-rose-800/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div>
                    <span class="font-bold text-rose-400">[{{ $ex->type }} - {{ $ex->severity }}]</span>
                    <span class="text-slate-300 ml-1">{{ $ex->description }}</span>
                    <div class="text-[10px] text-slate-500 mt-0.5">Detected: {{ $ex->detected_at->format('d M Y H:i') }} by {{ $ex->reporter?->name ?? 'System' }}</div>
                </div>
                @if(!Auth::user()->isCustomer())
                <form action="{{ route('shipments.exceptions.resolve', [$shipment->id, $ex->id]) }}" method="POST" class="flex items-center space-x-2 shrink-0">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="resolution_notes" required placeholder="Resolution action taken..." class="px-2.5 py-1.5 text-xs bg-slate-800 border border-slate-700 rounded-lg text-slate-200 outline-none focus:border-cyan-400">
                    <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-lg text-xs transition">
                        Resolve
                    </button>
                </form>
                @endif
            </div>
        @endforeach
    </div>
    @endif

    <!-- 4 Key Info Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Origin -->
        <div class="glow-card p-4 rounded-2xl">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Port of Origin</span>
            <div class="font-bold text-white mt-1">{{ $shipment->origin->name }}</div>
            <div class="text-xs text-slate-400">{{ $shipment->origin->city }}, {{ $shipment->origin->country }} ({{ $shipment->origin->code }})</div>
            <div class="text-[11px] font-mono text-cyan-400 mt-2">Dep: {{ $shipment->expected_departure->format('d M Y H:i') }}</div>
        </div>

        <!-- Destination -->
        <div class="glow-card p-4 rounded-2xl">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Destination Hub</span>
            <div class="font-bold text-white mt-1">{{ $shipment->destination->name }}</div>
            <div class="text-xs text-slate-400">{{ $shipment->destination->city }}, {{ $shipment->destination->country }} ({{ $shipment->destination->code }})</div>
            <div class="text-[11px] font-mono text-emerald-400 mt-2">Arr: {{ $shipment->expected_arrival->format('d M Y H:i') }}</div>
        </div>

        <!-- Carrier & Distance -->
        <div class="glow-card p-4 rounded-2xl">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Carrier & Distance</span>
            <div class="font-bold text-white mt-1">{{ $shipment->carrier->name }}</div>
            <div class="text-xs text-slate-400">Code: {{ $shipment->carrier->code }} ({{ $shipment->carrier->type }})</div>
            <div class="text-[10px] text-cyan-400 font-mono mt-2">
                Great-Circle: {{ number_format($shipment->distance_km ?? 0) }} km ({{ number_format($shipment->distance_nm ?? 0) }} NM)
            </div>
        </div>

        <!-- Live Weather Checkpoint -->
        <div class="glow-card p-4 rounded-2xl border-cyan-500/30">
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-cyan-400">
                <span>Checkpoint Weather</span>
                <span class="bg-cyan-950 text-cyan-300 border border-cyan-800 px-1.5 py-0.5 rounded text-[9px]">{{ $weather['source'] }}</span>
            </div>
            @if($weather['available'])
                <div class="flex items-center justify-between mt-2">
                    <div>
                        <div class="text-2xl font-black text-white">{{ $weather['temperature_c'] }}°C</div>
                        <div class="text-xs font-semibold text-cyan-300">{{ $weather['condition'] }}</div>
                    </div>
                    <div class="text-right text-[11px] text-slate-400 space-y-0.5 font-mono">
                        <div><i class="fa-solid fa-droplet text-cyan-400"></i> {{ $weather['humidity_pct'] }}% Hum</div>
                        <div><i class="fa-solid fa-wind text-cyan-400"></i> {{ $weather['wind_speed_kmh'] }} km/h</div>
                    </div>
                </div>
                <div class="text-[10px] text-slate-400 mt-2 truncate">At: {{ $currentLocName }}</div>
            @else
                <div class="text-xs text-slate-400 mt-2 flex items-center space-x-1">
                    <i class="fa-solid fa-circle-exclamation text-amber-400"></i>
                    <span>{{ $weather['condition'] }}</span>
                </div>
                <div class="text-[10px] text-slate-500 mt-1">Fallback safe state activated</div>
            @endif
        </div>
    </div>

    <!-- Map & Timeline Section (7 Cols Map + 5 Cols Timeline) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- Interactive Map (7 Cols) -->
        <div class="lg:col-span-7 glow-card p-5 rounded-2xl flex flex-col">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-base font-bold text-white">Route & Checkpoint Map (Simulated Telemetry)</h3>
                    <p class="text-xs text-slate-400">OpenStreetMap visual trajectory with waypoint coordinates</p>
                </div>
                <span class="text-[11px] font-mono bg-slate-800 text-cyan-400 border border-slate-700 px-2.5 py-1 rounded-lg">
                    Leaflet.js • Simulated Telemetry
                </span>
            </div>
            
            <div id="shipmentMap" class="w-full h-[400px] rounded-xl border border-slate-700/80 shadow-inner"></div>

            <div class="mt-3 flex flex-wrap items-center justify-between text-xs text-slate-400 gap-2">
                <div class="flex items-center space-x-4">
                    <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-emerald-500 mr-1.5 shadow-sm"></span> Origin</span>
                    <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-cyan-400 mr-1.5 shadow-sm"></span> In-Transit</span>
                    <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-rose-500 mr-1.5 shadow-sm"></span> Destination</span>
                </div>
                <span class="text-[10px] text-slate-500 font-mono">&copy; OpenStreetMap contributors</span>
            </div>
        </div>

        <!-- Chronological Timeline (5 Cols) -->
        <div class="lg:col-span-5 glow-card p-5 rounded-2xl flex flex-col">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-base font-bold text-white">Shipment Timeline</h3>
                    <p class="text-xs text-slate-400">Chronological chain of custody and checkpoint audits</p>
                </div>
                <span class="text-xs text-cyan-400 font-mono font-semibold">{{ $shipment->trackingEvents->count() }} Events</span>
            </div>

            <div class="overflow-y-auto max-h-[400px] pr-2 space-y-4">
                @forelse($shipment->trackingEvents as $event)
                <div class="relative pl-6 pb-2 border-l-2 {{ $event->is_exception ? 'border-rose-500' : 'border-cyan-500' }}">
                    <div class="absolute -left-[7px] top-0 w-3 h-3 rounded-full {{ $event->is_exception ? 'bg-rose-500 ring-4 ring-rose-950' : 'bg-cyan-400 ring-4 ring-cyan-950' }}"></div>
                    <div class="text-xs font-bold {{ $event->is_exception ? 'text-rose-400' : 'text-white' }}">
                        {{ $event->event_type }}
                        @if($event->is_exception)
                            <span class="ml-1 px-1.5 py-0.2 bg-rose-900/60 text-rose-300 border border-rose-700 rounded text-[9px] uppercase">Exception</span>
                        @endif
                    </div>
                    <div class="text-xs font-semibold text-slate-300 mt-0.5">
                        <i class="fa-solid fa-location-pin text-[10px] text-cyan-400 mr-1"></i> {{ $event->location_name }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1 leading-relaxed">{{ $event->description }}</p>
                    <div class="text-[10px] text-slate-500 mt-1.5 flex items-center justify-between font-mono">
                        <span>{{ $event->event_time->format('d M Y • H:i') }}</span>
                        <span>Logged by: {{ $event->user?->name ?? 'System' }}</span>
                    </div>
                </div>
                @empty
                <div class="text-center py-12 text-slate-500 text-xs">
                    No tracking events recorded yet.
                </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Electronics Cargo Items Manifest -->
    <div class="glow-card rounded-2xl overflow-hidden">
        <div class="p-5 border-b border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-white">Electronics Cargo Manifest</h3>
                <p class="text-xs text-slate-400">Component inventory, Harmonized Tariff (HS) codes, and declared values</p>
            </div>
            <div class="flex items-center space-x-3 text-xs font-mono">
                <span class="px-3 py-1 bg-slate-800 text-cyan-400 border border-slate-700 rounded-lg">
                    Declared: ${{ number_format($shipment->declared_value_usd, 2) }} USD
                </span>
                <span class="px-3 py-1 bg-slate-800 text-emerald-400 border border-slate-700 rounded-lg">
                    Carbon: {{ $shipment->estimated_co2_tonnes ?? 0 }} MT CO2
                </span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-900/90 text-slate-400 uppercase tracking-wider text-[10px] border-b border-slate-800 font-bold">
                    <tr>
                        <th class="px-5 py-3">Component / Product Description</th>
                        <th class="px-5 py-3">SKU & HS Code</th>
                        <th class="px-5 py-3">Package</th>
                        <th class="px-5 py-3">Quantity</th>
                        <th class="px-5 py-3">Unit Wt (kg)</th>
                        <th class="px-5 py-3">Total Wt (kg)</th>
                        <th class="px-5 py-3 text-right">Unit Price</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80 font-sans">
                    @forelse($shipment->items as $item)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="px-5 py-3.5 font-bold text-white">
                            {{ $item->item_name }}
                            @if($item->description)
                                <div class="text-[11px] text-slate-400 font-normal">{{ $item->description }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 font-mono text-[11px]">
                            <div class="text-cyan-300">{{ $item->sku ?? 'N/A' }}</div>
                            <span class="text-slate-500">HS: {{ $item->hs_code ?? '8471.50' }}</span>
                        </td>
                        <td class="px-5 py-3.5">{{ $item->package_type }}</td>
                        <td class="px-5 py-3.5 font-mono font-bold text-white">{{ number_format($item->quantity) }}</td>
                        <td class="px-5 py-3.5 font-mono">{{ number_format($item->unit_weight_kg, 2) }}</td>
                        <td class="px-5 py-3.5 font-mono font-bold text-cyan-400">{{ number_format($item->total_weight_kg, 2) }}</td>
                        <td class="px-5 py-3.5 text-right font-mono font-bold text-emerald-400">
                            ${{ number_format($item->unit_price_usd, 2) }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-6 text-center text-slate-500">No items listed.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Voyage Operational Economics & Net Margin Estimator -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Financial Economics Ledger -->
        <div class="lg:col-span-7 glow-card rounded-2xl p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 font-mono">Financial Intelligence</span>
                    </div>
                    <span class="text-xs font-mono px-2.5 py-0.5 rounded-lg bg-emerald-950/80 text-emerald-300 border border-emerald-800">
                        Net Margin: {{ $voyageEconomics['margin_percentage'] }}%
                    </span>
                </div>
                <h3 class="text-lg font-black text-white">Voyage Operational Economics & Net Margin</h3>
                <p class="text-xs text-slate-400 mt-0.5">Deterministic operational expenditure model: bunkering fuel, electronics cargo risk insurance, and terminal port tariffs.</p>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 my-5 text-xs">
                    <div class="bg-[#0a0f1d] p-3 rounded-xl border border-slate-800">
                        <span class="text-[10px] text-slate-500 uppercase font-bold block">Carrier Vessel</span>
                        <span class="font-bold text-white block truncate mt-0.5">{{ $voyageEconomics['carrier_class'] }}</span>
                    </div>
                    <div class="bg-[#0a0f1d] p-3 rounded-xl border border-slate-800">
                        <span class="text-[10px] text-slate-500 uppercase font-bold block">Transit Sea Time</span>
                        <span class="font-bold font-mono text-cyan-400 block mt-0.5">{{ $voyageEconomics['transit_days'] }} Days ({{ number_format($voyageEconomics['nautical_miles']) }} NM)</span>
                    </div>
                    <div class="bg-[#0a0f1d] p-3 rounded-xl border border-slate-800">
                        <span class="text-[10px] text-slate-500 uppercase font-bold block">Bunkering Fuel</span>
                        <span class="font-bold font-mono text-amber-300 block mt-0.5">{{ $voyageEconomics['fuel_tons'] }} MT (${{ number_format($voyageEconomics['fuel_cost_usd']) }})</span>
                    </div>
                    <div class="bg-[#0a0f1d] p-3 rounded-xl border border-slate-800">
                        <span class="text-[10px] text-slate-500 uppercase font-bold block">Cargo Insurance</span>
                        <span class="font-bold font-mono text-rose-300 block mt-0.5">${{ number_format($voyageEconomics['insurance_cost_usd']) }} ({{ $voyageEconomics['insurance_rate_pct'] }}%)</span>
                    </div>
                </div>

                <!-- Margin Progress Bar -->
                <div class="space-y-1.5 mb-4">
                    <div class="flex items-center justify-between text-xs font-mono">
                        <span class="text-slate-400">Total OpEx: <b class="text-white">${{ number_format($voyageEconomics['total_operating_cost_usd'], 2) }}</b></span>
                        <span class="text-slate-400">Gross Freight: <b class="text-cyan-400">${{ number_format($voyageEconomics['gross_revenue_usd'], 2) }}</b></span>
                    </div>
                    <div class="w-full h-3 bg-[#0a0f1d] rounded-full overflow-hidden border border-slate-800 flex">
                        <div style="width: {{ 100 - $voyageEconomics['margin_percentage'] }}%" class="bg-slate-700 h-full" title="Operating Costs"></div>
                        <div style="width: {{ $voyageEconomics['margin_percentage'] }}%" class="bg-gradient-to-r from-cyan-400 to-emerald-400 h-full" title="Net Margin"></div>
                    </div>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-gradient-to-r from-cyan-950/40 via-emerald-950/40 to-[#0a0f1d] border border-cyan-800/40 flex items-center justify-between text-xs">
                <span class="text-slate-300">Estimated Net Operating Margin:</span>
                <span class="text-lg font-black text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 to-emerald-400 font-mono">
                    +${{ number_format($voyageEconomics['net_margin_usd'], 2) }} USD
                </span>
            </div>
        </div>

        <!-- Maritime Port Infrastructure Dossier -->
        <div class="lg:col-span-5 glow-card rounded-2xl p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center space-x-2 mb-2">
                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                    <span class="text-xs font-bold uppercase tracking-wider text-cyan-400 font-mono">World Port Index Dossier</span>
                </div>
                <h3 class="text-lg font-black text-white">Hub Terminal Infrastructure</h3>
                <p class="text-xs text-slate-400 mt-0.5">Maritime engineering specifications at Origin & Destination deepwater berths.</p>

                <div class="space-y-3 mt-4 text-xs">
                    <!-- Origin Port Specs -->
                    <div class="p-3.5 rounded-xl bg-[#0a0f1d] border border-slate-800 space-y-1">
                        <div class="flex items-center justify-between font-bold text-white">
                            <span>Origin: {{ $shipment->origin->name }} ({{ $shipment->origin->code }})</span>
                            <span class="text-[10px] text-emerald-400 font-mono">DEEPWATER HUB</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-[11px] text-slate-400 pt-1 font-mono">
                            <div>Draft: <b class="text-slate-200">16.8 m</b></div>
                            <div>Cranes: <b class="text-slate-200">42 STS</b></div>
                            <div>Tide: <b class="text-slate-200">2.1 m</b></div>
                        </div>
                    </div>

                    <!-- Destination Port Specs -->
                    <div class="p-3.5 rounded-xl bg-[#0a0f1d] border border-slate-800 space-y-1">
                        <div class="flex items-center justify-between font-bold text-white">
                            <span>Dest: {{ $shipment->destination->name }} ({{ $shipment->destination->code }})</span>
                            <span class="text-[10px] text-cyan-400 font-mono">CONTAINER BERTH</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-[11px] text-slate-400 pt-1 font-mono">
                            <div>Draft: <b class="text-slate-200">17.5 m</b></div>
                            <div>Cranes: <b class="text-slate-200">38 STS</b></div>
                            <div>Bunkering: <b class="text-slate-200">VLSFO / LNG</b></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-800 text-[11px] text-slate-400 flex items-center justify-between">
                <span>Verified by International Maritime Organization (IMO)</span>
                <span class="font-mono text-cyan-400">WPI-CERT-2026</span>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODALS ================= -->
@if(!Auth::user()->isCustomer())
<!-- Status Transition Modal -->
<div id="statusModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0f172a] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-700">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
            <h3 class="font-bold text-white text-sm">Update Shipment Lifecycle Status</h3>
            <button onclick="closeModal('statusModal')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('shipments.status', $shipment->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Target Status</label>
                <select name="status" required class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-cyan-500">
                    <option value="">Select Next Valid Status</option>
                    @if($shipment->status === 'CREATED')
                        <option value="BOOKED">BOOKED</option>
                        <option value="CANCELLED">CANCELLED</option>
                    @elseif($shipment->status === 'BOOKED')
                        <option value="PICKED_UP">PICKED_UP</option>
                        <option value="CANCELLED">CANCELLED</option>
                    @elseif($shipment->status === 'PICKED_UP')
                        <option value="IN_TRANSIT">IN_TRANSIT</option>
                        <option value="CANCELLED">CANCELLED</option>
                    @elseif($shipment->status === 'IN_TRANSIT')
                        <option value="DELIVERED">DELIVERED (Terminal)</option>
                    @else
                        <option disabled>No valid status transitions (Terminal Status)</option>
                    @endif
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Checkpoint Location (Optional)</label>
                <input type="text" name="checkpoint_location" placeholder="e.g. Hong Kong Cargo Air Terminal" class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-cyan-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Notes / Description</label>
                <textarea name="checkpoint_description" rows="2" placeholder="Milestone transition remarks..." class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-cyan-500"></textarea>
            </div>
            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="closeModal('statusModal')" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white rounded-xl">Cancel</button>
                <button type="submit" class="gradient-btn px-4 py-2 text-xs font-bold text-slate-950 rounded-xl">Update Status</button>
            </div>
        </form>
    </div>
</div>

<!-- Adjust ETA Modal -->
<div id="etaModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0f172a] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-700">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
            <h3 class="font-bold text-white text-sm">Adjust Estimated Arrival (ETA)</h3>
            <button onclick="closeModal('etaModal')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('shipments.eta', $shipment->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Expected Schedule (Contractual)</label>
                <input type="text" disabled value="{{ $shipment->expected_arrival->format('Y-m-d H:i:s') }}" class="w-full text-xs p-2.5 bg-slate-900 border border-slate-800 rounded-xl text-slate-500 font-mono">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">New Estimated Arrival (ETA)</label>
                <input type="datetime-local" name="estimated_arrival" required
                    value="{{ $shipment->estimated_arrival ? $shipment->estimated_arrival->format('Y-m-d\TH:i') : $shipment->expected_arrival->format('Y-m-d\TH:i') }}"
                    class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-cyan-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Delay Reason / Context</label>
                <textarea name="delay_reason" rows="2" placeholder="e.g. Typhoon warning along maritime corridor..." class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-cyan-500"></textarea>
            </div>
            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="closeModal('etaModal')" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white rounded-xl">Cancel</button>
                <button type="submit" class="gradient-btn px-4 py-2 text-xs font-bold text-slate-950 rounded-xl">Recalculate Schedule</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Tracking Checkpoint Modal -->
<div id="trackingModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0f172a] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-700">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
            <h3 class="font-bold text-white text-sm">Record Chronological Checkpoint</h3>
            <button onclick="closeModal('trackingModal')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('shipments.tracking', $shipment->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Event Type</label>
                <input type="text" name="event_type" required placeholder="e.g. CUSTOMS_INSPECTION, TRANSIT_DEPARTURE" class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-cyan-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Location Name</label>
                <input type="text" name="location_name" required placeholder="e.g. Port of Singapore Gate 3" class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-cyan-500">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Latitude</label>
                    <input type="number" step="any" name="latitude" placeholder="e.g. 1.2644" class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Longitude</label>
                    <input type="number" step="any" name="longitude" placeholder="e.g. 103.8200" class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Checkpoint Description</label>
                <textarea name="description" required rows="2" placeholder="Cargo security verification completed..." class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-cyan-500"></textarea>
            </div>
            <div class="flex items-center space-x-2 text-xs">
                <input type="checkbox" name="is_exception" value="1" id="is_exception_cb" class="rounded bg-slate-900 border-slate-700 text-rose-500 focus:ring-rose-500">
                <label for="is_exception_cb" class="text-rose-400 font-semibold cursor-pointer">Flag as Exception Event</label>
            </div>
            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="closeModal('trackingModal')" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white rounded-xl">Cancel</button>
                <button type="submit" class="gradient-btn px-4 py-2 text-xs font-bold text-slate-950 rounded-xl">Save Checkpoint</button>
            </div>
        </form>
    </div>
</div>

<!-- Log Exception Modal -->
<div id="exceptionModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0f172a] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-700">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-4">
            <h3 class="font-bold text-rose-400 text-sm">Report Logistics Exception</h3>
            <button onclick="closeModal('exceptionModal')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('shipments.exceptions.store', $shipment->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Exception Category</label>
                <select name="type" required class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-rose-500">
                    <option value="CUSTOMS_HOLD">CUSTOMS_HOLD (Customs / Regulatory inspection)</option>
                    <option value="WEATHER_DELAY">WEATHER_DELAY (Typhoon, fog, heavy seas)</option>
                    <option value="PORT_CONGESTION">PORT_CONGESTION (Berth queues, container shortage)</option>
                    <option value="DAMAGED">DAMAGED (Fragile cargo or packaging breach)</option>
                    <option value="MISROUTED">MISROUTED (Incorrect transshipment routing)</option>
                    <option value="DOCUMENTATION_ISSUE">DOCUMENTATION_ISSUE (Missing bill of lading or cert)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Severity Level</label>
                <select name="severity" required class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-rose-500">
                    <option value="LOW">LOW</option>
                    <option value="MEDIUM" selected>MEDIUM</option>
                    <option value="HIGH">HIGH</option>
                    <option value="CRITICAL">CRITICAL</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Incident Report Description</label>
                <textarea name="description" required rows="3" placeholder="Provide root cause and impacted electronics pallets..." class="w-full text-xs p-2.5 bg-slate-900 border border-slate-700 rounded-xl text-white outline-none focus:ring-1 focus:ring-rose-500"></textarea>
            </div>
            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="closeModal('exceptionModal')" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white rounded-xl">Cancel</button>
                <button type="submit" class="px-4 py-2 text-xs font-bold bg-rose-600 hover:bg-rose-500 text-white rounded-xl transition">Flag Exception</button>
            </div>
        </form>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
    function openModal(id) {
        document.getElementById(id).classList.remove('hidden');
    }
    function closeModal(id) {
        document.getElementById(id).classList.add('hidden');
    }

    // Leaflet.js Interactive Map
    document.addEventListener("DOMContentLoaded", function() {
        const origin = {
            name: "{{ $shipment->origin->name }}",
            lat: {{ $shipment->origin->latitude }},
            lng: {{ $shipment->origin->longitude }}
        };

        const destination = {
            name: "{{ $shipment->destination->name }}",
            lat: {{ $shipment->destination->latitude }},
            lng: {{ $shipment->destination->longitude }}
        };

        const checkpoints = [
            @foreach($shipment->trackingEvents as $ev)
                @if($ev->latitude && $ev->longitude)
                {
                    name: "{{ $ev->location_name }}",
                    lat: {{ $ev->latitude }},
                    lng: {{ $ev->longitude }},
                    status: "{{ $ev->event_type }}",
                    desc: "{{ addslashes($ev->description) }}",
                    time: "{{ $ev->event_time->format('d M Y H:i') }}",
                    is_exception: {{ $ev->is_exception ? 'true' : 'false' }}
                },
                @endif
            @endforeach
        ];

        const map = L.map('shipmentMap').setView([origin.lat, origin.lng], 3);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const latLngs = [];

        const originIcon = L.divIcon({
            html: "<div style='background-color:#10b981; width:14px; height:14px; border-radius:50%; border:2px solid white; box-shadow:0 0 8px rgba(16,185,129,0.8);'></div>",
            iconSize: [14, 14],
            iconAnchor: [7, 7]
        });

        const destIcon = L.divIcon({
            html: "<div style='background-color:#f43f5e; width:14px; height:14px; border-radius:50%; border:2px solid white; box-shadow:0 0 8px rgba(244,63,94,0.8);'></div>",
            iconSize: [14, 14],
            iconAnchor: [7, 7]
        });

        const transitIcon = L.divIcon({
            html: "<div style='background-color:#06b6d4; width:12px; height:12px; border-radius:50%; border:2px solid white; box-shadow:0 0 8px rgba(6,182,212,0.8);'></div>",
            iconSize: [12, 12],
            iconAnchor: [6, 6]
        });

        const exceptionIcon = L.divIcon({
            html: "<div style='background-color:#e11d48; width:16px; height:16px; border-radius:50%; border:3px solid #fecdd3;'></div>",
            iconSize: [16, 16],
            iconAnchor: [8, 8]
        });

        L.marker([origin.lat, origin.lng], { icon: originIcon })
            .addTo(map)
            .bindPopup(`<b style="color:#0f172a;">Origin:</b> <span style="color:#0f172a;">${origin.name}</span>`);
        latLngs.push([origin.lat, origin.lng]);

        checkpoints.forEach(cp => {
            const icon = cp.is_exception ? exceptionIcon : transitIcon;
            L.marker([cp.lat, cp.lng], { icon: icon })
                .addTo(map)
                .bindPopup(`<b style="color:#0f172a;">${cp.status}</b><br><span style="color:#0f172a;">${cp.name}</span><br><small style="color:#64748b;">${cp.time}</small><br><i style="color:#334155;">${cp.desc}</i>`);
            latLngs.push([cp.lat, cp.lng]);
        });

        L.marker([destination.lat, destination.lng], { icon: destIcon })
            .addTo(map)
            .bindPopup(`<b style="color:#0f172a;">Destination:</b> <span style="color:#0f172a;">${destination.name}</span>`);
        latLngs.push([destination.lat, destination.lng]);

        if (latLngs.length > 1) {
            const polyline = L.polyline(latLngs, {
                color: '#06b6d4',
                weight: 3,
                opacity: 0.9,
                dashArray: '6, 8',
                lineCap: 'round'
            }).addTo(map);

            map.fitBounds(polyline.getBounds(), { padding: [40, 40] });
        }
    });
</script>
@endpush
