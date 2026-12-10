@extends('layouts.app')

@section('title', 'Global Live Cargo Fleet Radar & Multi-Currency - CargoTrace')
@section('page_title', 'Live Fleet Radar')

@section('content')
<div class="space-y-6">
    <!-- Header with Live Pulse Indicator & Currency Selector -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2.5">
                <span class="relative flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-cyan-500 shadow-lg shadow-cyan-500/50"></span>
                </span>
                <span class="text-xs uppercase tracking-wider font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 via-teal-300 to-emerald-400">
                    Academic Simulation Mode • Simulated Telemetry Stream (UAS Demo)
                </span>
            </div>
            <h2 class="text-2xl font-black tracking-tight text-white mt-1">
                Global Cargo Fleet Telemetry Radar (Simulated Stream)
            </h2>
            <p class="text-xs text-slate-400">Interactive maritime monitoring: Cargo vessel telemetry, international port/airport hubs, live Open-Meteo marine weather zones, and waypoint corridor navigation.</p>
        </div>

        <!-- Global Multi-Currency Badges -->
        <div class="flex flex-wrap items-center gap-2 bg-[#0f172a]/90 px-4 py-2.5 rounded-2xl border border-slate-700/80 shadow-lg text-xs backdrop-blur-md">
            <span class="font-bold text-slate-400 uppercase text-[10px] tracking-wider flex items-center">
                <i class="fa-solid fa-coins mr-1.5 text-amber-400"></i> Supported Currencies:
            </span>
            <span class="px-2 py-0.5 rounded-lg bg-sky-950/80 text-sky-400 font-mono font-bold text-[10px] border border-sky-800/80">USD ($)</span>
            <span class="px-2 py-0.5 rounded-lg bg-emerald-950/80 text-emerald-400 font-mono font-bold text-[10px] border border-emerald-800/80">EUR (€)</span>
            <span class="px-2 py-0.5 rounded-lg bg-purple-950/80 text-purple-400 font-mono font-bold text-[10px] border border-purple-800/80">JPY (¥)</span>
            <span class="px-2 py-0.5 rounded-lg bg-rose-950/80 text-rose-400 font-mono font-bold text-[10px] border border-rose-800/80">IDR (Rp)</span>
            <span class="px-2 py-0.5 rounded-lg bg-amber-950/80 text-amber-400 font-mono font-bold text-[10px] border border-amber-800/80">SGD (S$)</span>
            <span class="px-2 py-0.5 rounded text-[9px] font-mono bg-slate-800 text-slate-300 border border-slate-700 ml-1">Historical Transaction Rates</span>
        </div>
    </div>

    <!-- Live Map Radar Card -->
    <div class="glow-card rounded-2xl p-5 flex flex-col space-y-4">
        <!-- Live Map Telemetry Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3 bg-[#0a0f1d] border border-slate-800/90 text-white p-4 rounded-xl text-xs shadow-inner">
            <div class="flex flex-wrap items-center gap-6">
                <div>
                    <span class="text-[9px] text-slate-500 uppercase font-bold tracking-wider">Active Fleet</span>
                    <div class="font-black font-mono text-base text-cyan-400">{{ $shipments->count() }} Consignments</div>
                </div>
                <div>
                    <span class="text-[9px] text-slate-500 uppercase font-bold tracking-wider">In Transit</span>
                    <div class="font-black font-mono text-base text-emerald-400">{{ $shipments->where('status', 'IN_TRANSIT')->count() }} Active Carriers</div>
                </div>
                <div>
                    <span class="text-[9px] text-slate-500 uppercase font-bold tracking-wider">Port & Airport Hubs</span>
                    <div class="font-black font-mono text-base text-sky-400">{{ $locations->count() }} International Hubs</div>
                </div>
                <div>
                    <span class="text-[9px] text-slate-500 uppercase font-bold tracking-wider">Storm Warning</span>
                    <div class="font-black font-mono text-base text-rose-400">{{ count($stormZones) }} Oceanic Cells</div>
                </div>
                <div class="hidden sm:block">
                    <span class="text-[9px] text-amber-400 uppercase font-bold tracking-wider">Simulation Stream</span>
                    <div class="font-black font-mono text-base text-amber-300">Simulated (4.0s Poll)</div>
                </div>
            </div>
            
            <div class="flex items-center space-x-3 text-xs">
                <button type="button" onclick="pollTelemetry()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-xs font-semibold flex items-center space-x-1.5 transition">
                    <i class="fa-solid fa-arrows-rotate text-[11px] text-cyan-400"></i>
                    <span>Refresh Radar</span>
                </button>
                <div class="flex items-center space-x-1.5 text-xs text-slate-300 bg-cyan-950/60 px-3 py-1.5 rounded-lg border border-cyan-800/60 font-mono">
                    <i class="fa-solid fa-satellite-dish animate-pulse text-cyan-400"></i>
                    <span id="lastPingText">Live Radar Connected</span>
                </div>
            </div>
        </div>

        <!-- Full-width Dark Theme Map Container with Tactical Side Pane -->
        <div class="relative w-full h-[620px] rounded-xl overflow-hidden border border-slate-800/80 shadow-2xl">
            <div id="radarMap" class="w-full h-full z-10"></div>
            
            <!-- Quick View Controls (Top Right Overlay) -->
            <div class="absolute top-4 right-4 z-20 flex flex-wrap items-center gap-2">
                <button type="button" onclick="resetMapView()" class="px-3 py-2 bg-[#0f172a]/95 hover:bg-slate-800 text-slate-200 hover:text-white text-xs font-bold rounded-xl border border-slate-700 shadow-xl backdrop-blur-md flex items-center space-x-1.5 transition cursor-pointer">
                    <i class="fa-solid fa-earth-americas text-cyan-400"></i>
                    <span>Reset Global</span>
                </button>
                <button type="button" onclick="toggleHubMarkers()" id="toggleHubsBtn" class="px-3 py-2 bg-[#0f172a]/95 hover:bg-slate-800 text-slate-200 hover:text-white text-xs font-bold rounded-xl border border-slate-700 shadow-xl backdrop-blur-md flex items-center space-x-1.5 transition cursor-pointer">
                    <i class="fa-solid fa-anchor text-amber-400"></i>
                    <span id="toggleHubsText">Hide Hub Labels</span>
                </button>
                <button type="button" onclick="toggleTacticalPanel()" class="px-3 py-2 bg-gradient-to-r from-cyan-950 to-slate-900 hover:from-cyan-900 hover:to-slate-800 text-cyan-300 hover:text-white text-xs font-bold rounded-xl border border-cyan-700/80 shadow-xl backdrop-blur-md flex items-center space-x-1.5 transition cursor-pointer">
                    <i class="fa-solid fa-satellite text-cyan-400"></i>
                    <span id="tacticalBtnText">Tactical Fleet Intel</span>
                </button>
            </div>

            <!-- Tactical Right Side Pane (Collapsible Fleet Intel Panel) -->
            <div id="tacticalSidePane" class="absolute top-16 right-4 z-20 w-84 max-h-[520px] bg-[#0a0f1d]/95 backdrop-blur-lg border border-slate-700/80 rounded-2xl shadow-2xl p-4 flex flex-col text-xs text-slate-300 overflow-hidden transition-all duration-300">
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-800 shrink-0">
                    <div class="flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <h4 class="font-bold text-white uppercase text-[11px] tracking-wider font-mono">Live Tactical Fleet</h4>
                    </div>
                    <span id="tacticalVesselCount" class="px-2 py-0.5 rounded text-[9px] font-mono bg-cyan-950 text-cyan-300 border border-cyan-800">
                        {{ $shipments->where('status', 'IN_TRANSIT')->count() }} Active Transit Pings
                    </span>
                </div>

                <div class="mt-2 space-y-2 overflow-y-auto flex-1 pr-1" id="tacticalVesselList">
                    @inject('flagService', 'App\Services\CountryFlagService')
                    @foreach($shipments->where('status', 'IN_TRANSIT') as $vs)
                    <div onclick="focusShipmentOnMap({{ $vs->id }})" 
                        data-shipment-id="{{ $vs->id }}"
                        data-origin-code="{{ $vs->origin->code }}"
                        data-dest-code="{{ $vs->destination->code }}"
                        class="tactical-item p-2.5 rounded-xl bg-[#0f172a] hover:bg-slate-800/80 border border-slate-800 hover:border-cyan-500/50 cursor-pointer transition space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-cyan-400">{{ $vs->shipment_number }}</span>
                            <span class="text-[10px] text-slate-400 font-mono font-bold px-1.5 py-0.5 rounded bg-slate-800">{{ $vs->carrier->code }} ({{ $vs->carrier->type }})</span>
                        </div>
                        <div class="text-[11px] font-semibold text-white truncate">{{ $vs->cargo_type }}</div>
                        <div class="text-[10px] text-slate-400 flex items-center justify-between">
                            <span>{{ $flagService::emoji($vs->origin->country_code) }} {{ $vs->origin->city }} → {{ $flagService::emoji($vs->destination->country_code) }} {{ $vs->destination->city }}</span>
                            <span class="text-emerald-400 font-mono font-bold">{{ $vs->speed_knots ?? 18 }} kts</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Integrated Active Hub Telemetry HUD (Glassmorphism Overlay, Top-Left with Zero Zoom Collision) -->
            <div id="activeHubHudCard" class="hidden absolute top-4 left-4 z-20 w-80 max-w-[calc(100%-2rem)] rounded-2xl bg-[#0a0f1d]/95 backdrop-blur-md border border-cyan-500/70 p-3.5 shadow-2xl space-y-2.5 transition-all">
                <div class="flex items-start justify-between gap-2 border-b border-slate-800/80 pb-2">
                    <div class="flex items-start space-x-2">
                        <span id="hudHubIcon" class="text-xl leading-none mt-0.5">⚓</span>
                        <div>
                            <div class="flex items-center space-x-1.5">
                                <span id="hudHubCode" class="font-mono font-black text-cyan-400 text-sm">HUB</span>
                                <span id="hudHubFlag" class="text-sm">🌐</span>
                                <span id="hudHubType" class="px-1.5 py-0.2 rounded text-[8px] font-mono font-bold bg-cyan-950 text-cyan-300 border border-cyan-800">FACILITY</span>
                            </div>
                            <h4 id="hudHubName" class="font-bold text-white text-xs leading-tight mt-0.5 truncate max-w-[210px]">Hub Terminal Facility</h4>
                            <span id="hudHubCityCountry" class="text-[10px] text-slate-400 block truncate max-w-[210px]">Port Location</span>
                        </div>
                    </div>
                    <button type="button" onclick="clearHubFilter()" title="Close Inspection" class="w-6 h-6 rounded-lg bg-slate-800 hover:bg-rose-950 hover:text-rose-400 text-slate-400 flex items-center justify-center text-xs transition cursor-pointer shrink-0">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <!-- Live Corridor & Fleet Telemetry Counter -->
                <div class="grid grid-cols-2 gap-2 text-[10px]">
                    <div class="bg-[#070b14] p-2 rounded-xl border border-slate-800/80">
                        <span class="text-slate-500 block uppercase font-bold text-[8px]">Active Corridors</span>
                        <span id="hudConnectedCount" class="font-mono font-extrabold text-cyan-300 text-xs">0 Corridors</span>
                    </div>
                    <div class="bg-[#070b14] p-2 rounded-xl border border-slate-800/80">
                        <span class="text-slate-500 block uppercase font-bold text-[8px]">In Transit</span>
                        <span id="hudVesselCount" class="font-mono font-extrabold text-emerald-400 text-xs">0 In Transit</span>
                    </div>
                </div>

                <!-- Interactive Map Framing Buttons -->
                <div class="flex items-center space-x-2 pt-0.5">
                    <button type="button" onclick="focusActiveHubCorridor()" class="flex-1 py-1.5 rounded-xl bg-gradient-to-r from-cyan-600 to-sky-600 hover:from-cyan-500 text-white font-bold text-[11px] shadow-sm flex items-center justify-center space-x-1.5 transition cursor-pointer">
                        <i class="fa-solid fa-crosshairs text-xs"></i>
                        <span>Frame Corridor</span>
                    </button>
                    <button type="button" onclick="clearHubFilter()" class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-[11px] font-bold transition cursor-pointer">
                        Reset
                    </button>
                </div>
            </div>

            <!-- Toast Simulator Feedback Banner -->
            <div id="simulatorToast" class="hidden absolute bottom-4 left-1/2 transform -translate-x-1/2 z-30 px-4 py-2 rounded-xl bg-emerald-950/90 border border-emerald-500 text-emerald-300 text-xs font-bold shadow-2xl flex items-center space-x-2 backdrop-blur-md transition-all">
                <i class="fa-solid fa-satellite-dish animate-pulse text-emerald-400"></i>
                <span id="simulatorToastText">Waypoint progression calculated.</span>
            </div>
        </div>

        <!-- Map Legend & Storm Warning Strip -->
        <div class="flex flex-wrap items-center justify-between text-xs text-slate-400 gap-3 pt-1">
            <div class="flex flex-wrap items-center gap-5 text-xs">
                <span class="flex items-center"><span class="px-1.5 py-0.5 rounded bg-cyan-950 text-cyan-400 border border-cyan-800 mr-1.5 font-mono text-[10px]">⚓ PORT</span> Deepwater Seaport Hub</span>
                <span class="flex items-center"><span class="px-1.5 py-0.5 rounded bg-amber-950 text-amber-400 border border-amber-800 mr-1.5 font-mono text-[10px]">✈️ AIRPORT</span> Air Cargo SuperTerminal</span>
                <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-cyan-400 mr-2 shadow-sm shadow-cyan-400/50"></span> Active Waypoint Beacon Ping</span>
                <span class="flex items-center"><span class="w-3.5 h-3.5 rounded-full bg-cyan-500/30 border border-cyan-400 mr-2 inline-block"></span> Live Marine Weather Zone (Open-Meteo)</span>
                <span class="flex items-center"><span class="w-4 h-0.5 bg-gradient-to-r from-cyan-400 to-emerald-400 mr-2 inline-block"></span> Shipping Corridor</span>
            </div>
            <span class="text-[11px] text-slate-500 font-mono">&copy; OpenStreetMap contributors • Simulated Telemetry Engine (UAS Demo)</span>
        </div>
    </div>

    <!-- Multi-Currency Consignment Transaction Table (Strict Independent Horizontal Scroll Container) -->
    <div class="glow-card rounded-2xl overflow-hidden w-full">
        <div class="p-5 border-b border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-white flex items-center space-x-2">
                    <span>Multi-Currency Freight Transaction Ledger</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-cyan-950/80 text-cyan-300 border border-cyan-800/80 font-semibold">Live Forex</span>
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Commercial values, freight fees, insurance, and duties denominated in local currencies.</p>
            </div>

            <div class="flex items-center space-x-2">
                <div id="tableFilterNotice" class="hidden px-2.5 py-1 rounded-xl bg-cyan-950/80 text-cyan-300 border border-cyan-800 text-[11px] font-bold flex items-center space-x-1.5">
                    <span id="tableFilterNoticeText">Filtered</span>
                    <button type="button" onclick="clearHubFilter()" class="text-rose-400 hover:text-white ml-1">✕</button>
                </div>
                <a href="{{ route('reports.export') }}" class="px-3 py-1.5 text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white border border-slate-700 rounded-xl transition flex items-center space-x-1.5">
                    <i class="fa-solid fa-file-arrow-down text-emerald-400"></i>
                    <span>Export Ledger</span>
                </a>
                <span class="text-xs font-semibold px-3 py-1.5 bg-gradient-to-r from-cyan-950 to-emerald-950 text-cyan-300 border border-cyan-800/60 rounded-xl flex items-center">
                    <i class="fa-solid fa-globe mr-1.5 text-emerald-400"></i> Cross-Border Settlement
                </span>
            </div>
        </div>

        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300 min-w-[900px]" id="consignmentTable">
                <thead class="bg-[#0a0f1d]/90 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="px-5 py-3.5">Consignment #</th>
                        <th class="px-5 py-3.5">Trade Route</th>
                        <th class="px-5 py-3.5">Cargo Specs</th>
                        <th class="px-5 py-3.5">Carrier Line</th>
                        <th class="px-5 py-3.5">Declared Value (USD)</th>
                        <th class="px-5 py-3.5">Freight Cost</th>
                        <th class="px-5 py-3.5 font-bold text-white">Total Transaction</th>
                        <th class="px-5 py-3.5 text-right">Simulation & Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-sans">
                    @inject('currencyService', 'App\Services\CurrencyService')
                    @foreach($shipments as $s)
                    <tr class="hover:bg-slate-800/40 transition consignment-row" data-shipment-id="{{ $s->id }}" data-origin-code="{{ $s->origin->code }}" data-dest-code="{{ $s->destination->code }}">
                        <td class="px-5 py-4 font-mono font-bold text-white">
                            <a href="{{ route('shipments.show', $s->id) }}" class="text-cyan-400 hover:text-cyan-300 hover:underline">
                                {{ $s->shipment_number }}
                            </a>
                            <span class="block text-[10px] text-slate-400 font-sans mt-0.5">ID: #{{ $s->id }}</span>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <div class="font-semibold text-slate-200 flex items-center space-x-1.5">
                                <span class="hover:text-cyan-300 cursor-pointer" onclick="focusHubOnMap('{{ $s->origin->code }}')">{{ $flagService::emoji($s->origin->country_code) }} {{ $s->origin->city }} ({{ $s->origin->code }})</span>
                                <i class="fa-solid fa-arrow-right text-[10px] text-cyan-400"></i>
                                <span class="hover:text-cyan-300 cursor-pointer" onclick="focusHubOnMap('{{ $s->destination->code }}')">{{ $flagService::emoji($s->destination->country_code) }} {{ $s->destination->city }} ({{ $s->destination->code }})</span>
                            </div>
                            <span class="text-[10px] text-slate-500">{{ $s->origin->country }} to {{ $s->destination->country }}</span>
                        </td>
                        <td class="px-5 py-4">
                            <span class="font-semibold text-slate-200 block truncate max-w-xs">{{ $s->cargo_type }}</span>
                            <span class="text-[11px] text-slate-500 font-mono">{{ number_format($s->total_weight_kg) }} kg</span>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-[#0a0f1d] text-cyan-300 border border-slate-700">
                                {{ $s->carrier->code }} ({{ $s->carrier->type }})
                            </span>
                        </td>
                        <td class="px-5 py-4 font-mono font-bold text-slate-200">
                            ${{ number_format($s->declared_value_usd, 2) }}
                        </td>
                        <td class="px-5 py-4 font-mono text-cyan-300">
                            {{ $currencyService->format($s->freight_cost, $s->currency) }}
                        </td>
                        <td class="px-5 py-4 font-mono font-bold text-white whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-lg bg-cyan-950/80 text-cyan-300 border border-cyan-800/80">
                                {{ $currencyService->format($s->total_transaction_amount, $s->currency) }}
                            </span>
                            <span class="block text-[10px] text-slate-400 font-normal mt-1">
                                ≈ ${{ number_format($currencyService->convertShipmentToUsd($s), 2) }} USD
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap space-x-2">
                            @if($s->status === 'IN_TRANSIT' && !Auth::user()->isCustomer())
                                <button type="button" onclick="advanceWaypointLive({{ $s->id }})" title="Advance vessel waypoint position" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-emerald-400 hover:text-emerald-300 border border-emerald-500/30 text-xs font-bold transition inline-flex items-center space-x-1">
                                    <i class="fa-solid fa-forward-step text-[10px]"></i>
                                    <span>Advance</span>
                                </button>
                            @endif
                            <button type="button" onclick="focusShipmentOnMap({{ $s->id }})" class="px-3.5 py-1.5 rounded-xl gradient-btn text-slate-950 font-bold text-xs transition shadow-md shadow-cyan-500/20 inline-flex items-center space-x-1.5">
                                <i class="fa-solid fa-crosshairs text-[11px]"></i>
                                <span>Track Live</span>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<style>
    /* Relocate Leaflet Zoom Controls to bottom-left with glassmorphism dark theme */
    .leaflet-top.leaflet-left {
        top: auto !important;
        bottom: 24px !important;
        left: 18px !important;
    }
    .leaflet-control-zoom {
        border: 1px solid rgba(6, 182, 212, 0.4) !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.8) !important;
        border-radius: 12px !important;
        overflow: hidden !important;
    }
    .leaflet-control-zoom a {
        background-color: rgba(10, 15, 29, 0.95) !important;
        color: #38bdf8 !important;
        border-bottom: 1px solid rgba(30, 41, 59, 0.8) !important;
        backdrop-filter: blur(8px) !important;
        width: 32px !important;
        height: 32px !important;
        line-height: 32px !important;
        font-weight: 800 !important;
    }
    .leaflet-control-zoom a:hover {
        background-color: #0284c7 !important;
        color: #ffffff !important;
    }

    /* Active state for Hub Pill Buttons (High Contrast Black Text on Glowing Cyan) */
    .hub-pill-btn.active-hub {
        background: linear-gradient(135deg, #06b6d4 0%, #38bdf8 100%) !important;
        color: #020617 !important;
        border-color: #67e8f9 !important;
        box-shadow: 0 0 18px rgba(6, 182, 212, 0.5) !important;
    }
    .hub-pill-btn.active-hub span {
        color: #020617 !important;
        font-weight: 800 !important;
    }
    .hub-pill-btn.active-hub .hub-count-pill {
        background: #020617 !important;
        color: #38bdf8 !important;
        border-color: #020617 !important;
    }

    /* Custom Styling for Leaflet Hub Badges */
    .hub-custom-badge {
        background: transparent;
        border: none;
    }
    .hub-badge-inner {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 9999px;
        background: rgba(10, 15, 29, 0.92);
        backdrop-filter: blur(6px);
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 10px;
        font-weight: 800;
        white-space: nowrap;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.6);
    }
    .hub-badge-port {
        border: 1px solid rgba(6, 182, 212, 0.7);
        color: #67e8f9;
    }
    .hub-badge-port:hover {
        border-color: #38bdf8;
        transform: scale(1.12);
        box-shadow: 0 0 16px rgba(6, 182, 212, 0.6);
    }
    .hub-badge-airport {
        border: 1px solid rgba(245, 158, 11, 0.7);
        color: #fde047;
    }
    .hub-badge-airport:hover {
        border-color: #fbbf24;
        transform: scale(1.12);
        box-shadow: 0 0 16px rgba(245, 158, 11, 0.6);
    }
    .hub-count-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(6, 182, 212, 0.25);
        color: #38bdf8;
        border: 1px solid rgba(6, 182, 212, 0.5);
        border-radius: 9999px;
        padding: 0 4px;
        font-size: 9px;
        font-weight: 700;
        margin-left: 2px;
    }
</style>

<script>
    let map;
    let markers = {};
    let polylines = {};
    let hubMarkers = {};
    let stormCircles = [];
    let activeData = [];
    let locationsData = @json($locations);
    const stormZonesData = @json($stormZones);
    let currentHubFilter = null;
    let areHubsVisible = true;

    document.addEventListener("DOMContentLoaded", function() {
        // Initialize Global Radar Map centered on Indo-Pacific & Eurasia
        map = L.map('radarMap', {
            center: [22.0, 85.0],
            zoom: 3,
            minZoom: 2,
            maxZoom: 16
        });

        // Clean OpenStreetMap Layer with CSS Dark Mode Inversion (Zero API Key, Zero Watermark)
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 18
        }).addTo(map);

        // Render Active Oceanic Storm Warning Zones
        renderStormZones();

        // Render Interactive Seaport & Airport Hub Badges
        renderHubMarkers();

        // Initial Telemetry Poll
        pollTelemetry();
        setInterval(pollTelemetry, 4000);

        // Ensure Leaflet tiles fill viewport smoothly
        setTimeout(() => {
            if (map) map.invalidateSize();
        }, 200);
    });

    function toggleTacticalPanel() {
        const panel = document.getElementById('tacticalSidePane');
        panel.classList.toggle('hidden');
    }

    function toggleHubMarkers() {
        areHubsVisible = !areHubsVisible;
        const btnText = document.getElementById('toggleHubsText');
        const btn = document.getElementById('toggleHubsBtn');

        for (const code in hubMarkers) {
            if (areHubsVisible) {
                map.addLayer(hubMarkers[code]);
            } else {
                map.removeLayer(hubMarkers[code]);
            }
        }

        if (areHubsVisible) {
            btnText.innerText = 'Hide Hub Labels';
            btn.classList.remove('bg-slate-800');
        } else {
            btnText.innerText = 'Show Hub Labels';
            btn.classList.add('bg-slate-800');
        }
    }

    function renderStormZones() {
        stormZonesData.forEach(storm => {
            const circle = L.circle([storm.lat, storm.lng], {
                radius: storm.radius_km * 1000,
                color: storm.color,
                fillColor: storm.color,
                fillOpacity: 0.18,
                weight: 1.5,
                dashArray: '4, 6'
            }).addTo(map);

            circle.bindPopup(`
                <div class="font-sans text-xs p-1.5 text-slate-800" style="min-width: 220px;">
                    <div class="font-bold text-slate-900 border-b border-slate-200 pb-1 flex items-center justify-between gap-2">
                        <span><i class="fa-solid fa-water text-cyan-600 mr-1"></i> ${storm.name}</span>
                        <span class="px-1.5 py-0.5 rounded text-[9px] bg-slate-900 text-cyan-300 font-mono">${storm.severity}</span>
                    </div>
                    <div class="mt-1.5 text-[9px] font-mono text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded border border-emerald-300 inline-block font-bold">
                        ${storm.is_live ? 'LIVE METEO • OPEN-METEO' : 'CACHED MARINE TELEMETRY'}
                    </div>
                    <div class="mt-1.5 text-[11px] text-slate-700">Wind: <b>${storm.wind_kts} kts</b> | Swell: <b>${storm.wave_height_m}m</b></div>
                    <div class="text-[11px] text-slate-600 mt-0.5">Condition: <b>${storm.condition ?? 'Marine Atmosphere'}</b></div>
                    <div class="text-[10px] text-slate-500 mt-1">Corridors: ${storm.affected_corridors}</div>
                </div>
            `);

            stormCircles.push(circle);
        });
    }

    function renderHubMarkers() {
        locationsData.forEach(loc => {
            const isPort = loc.type === 'PORT';
            const iconSymbol = isPort ? '⚓' : '✈️';
            const badgeClass = isPort ? 'hub-badge-port' : 'hub-badge-airport';
            const typeLabel = isPort ? 'Deepwater Seaport Terminal' : 'International Air Cargo Apron';

            const activeCount = (loc.active_outbound || 0) + (loc.active_inbound || 0);
            const countPill = activeCount > 0 ? `<span class="hub-count-pill">${activeCount}</span>` : '';

            const badgeHtml = `
                <div class="hub-badge-inner ${badgeClass}" onclick="filterFleetByHub('${loc.code}')">
                    <span>${iconSymbol}</span>
                    <span>${loc.flag || '🌐'}</span>
                    <span>${loc.code}</span>
                    <span style="font-family: system-ui, sans-serif; font-weight: 600; opacity: 0.9;">${loc.city}</span>
                    ${countPill}
                </div>
            `;

            const hubIcon = L.divIcon({
                className: 'hub-custom-badge',
                html: badgeHtml,
                iconSize: [null, null],
                iconAnchor: [35, 12]
            });

            const marker = L.marker([loc.latitude, loc.longitude], { icon: hubIcon }).addTo(map);

            const popupContent = `
                <div class="font-sans text-xs space-y-2 p-1.5 text-slate-100" style="min-width: 250px;">
                    <div class="border-b border-slate-700 pb-1.5 flex items-center justify-between">
                        <div class="flex items-center space-x-1.5 font-bold text-white">
                            <span class="text-base">${iconSymbol}</span>
                            <span class="text-sm font-mono text-cyan-400">${loc.code}</span>
                            <span>${loc.flag}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[9px] font-mono font-bold ${isPort ? 'bg-cyan-950 text-cyan-300 border border-cyan-800' : 'bg-amber-950 text-amber-300 border border-amber-800'}">
                            ${loc.type}
                        </span>
                    </div>

                    <div>
                        <div class="font-bold text-white text-xs">${loc.name}</div>
                        <div class="text-[11px] text-slate-400">${loc.city}, ${loc.country} • TZ: ${loc.timezone || 'UTC'}</div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 bg-[#0a0f1d] p-2 rounded-lg border border-slate-800 text-[10px]">
                        <div>
                            <span class="text-slate-500 block uppercase font-bold text-[8px]">Outbound Fleet</span>
                            <span class="font-mono font-extrabold text-emerald-400 text-xs">${loc.active_outbound || 0} Vessels/Jets</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block uppercase font-bold text-[8px]">Inbound Cargo</span>
                            <span class="font-mono font-extrabold text-cyan-400 text-xs">${loc.active_inbound || 0} Inbound</span>
                        </div>
                    </div>

                    <div class="text-[10px] text-slate-300 flex items-center space-x-1 bg-slate-800/60 p-1.5 rounded-lg border border-slate-700/60">
                        <i class="fa-solid fa-cloud-sun text-amber-400 mr-1"></i>
                        <span>Coordinates: <b>${Number(loc.latitude).toFixed(2)}°, ${Number(loc.longitude).toFixed(2)}°</b></span>
                    </div>

                    <div class="pt-1 space-y-1.5">
                        <button type="button" onclick="filterFleetByHub('${loc.code}')" class="w-full py-1.5 bg-gradient-to-r from-cyan-600 to-sky-600 hover:from-cyan-500 hover:to-sky-500 text-white font-bold rounded-lg text-[10px] transition flex items-center justify-center space-x-1 shadow-md">
                            <i class="fa-solid fa-filter"></i>
                            <span>Filter Corridors via this Hub</span>
                        </button>
                        <a href="/locations" class="block w-full py-1 text-center bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 rounded-lg font-bold text-[10px] transition">
                            View Berth Infrastructure Specs →
                        </a>
                    </div>
                </div>
            `;

            marker.bindPopup(popupContent);
            hubMarkers[loc.code] = marker;
        });
    }

    let currentHubCategory = 'ALL';
    let currentConnectedBounds = null;

    function switchHubCategory(cat) {
        currentHubCategory = cat;

        // Update tab buttons
        document.querySelectorAll('.hub-tab-btn').forEach(btn => {
            btn.classList.remove('bg-cyan-500', 'text-slate-950', 'shadow-sm');
            btn.classList.add('bg-[#0f172a]', 'text-slate-300');
        });
        const activeTab = document.getElementById(`tabHub_${cat}`);
        if (activeTab) {
            activeTab.classList.remove('bg-[#0f172a]', 'text-slate-300');
            activeTab.classList.add('bg-cyan-500', 'text-slate-950', 'shadow-sm');
        }

        // Show/Hide hub chips
        document.querySelectorAll('#hubChipsContainer .hub-pill-btn').forEach(chip => {
            const chipType = chip.getAttribute('data-hub-type');
            if (cat === 'ALL' || chipType === cat) {
                chip.style.display = '';
            } else {
                chip.style.display = 'none';
            }
        });
    }

    function resetMapView() {
        clearHubFilter();
        if (map) {
            map.flyTo([22.0, 85.0], 3, { animate: true, duration: 1.0 });
        }
    }

    function focusHubOnMap(hubCode) {
        const marker = hubMarkers[hubCode];
        const loc = locationsData.find(l => l.code === hubCode);
        if (marker && loc && map) {
            map.flyTo([loc.latitude, loc.longitude], 5.5, { animate: true, duration: 0.9 });
            setTimeout(() => {
                marker.openPopup();
            }, 850);
        }
    }

    function focusActiveHubCorridor() {
        if (currentConnectedBounds && currentConnectedBounds.isValid()) {
            map.fitBounds(currentConnectedBounds, { padding: [60, 60], maxZoom: 6, animate: true, duration: 1.0 });
        } else if (currentHubFilter) {
            focusHubOnMap(currentHubFilter);
        }
    }

    function applyHubCorridorStyles(hubCode) {
        currentConnectedBounds = L.latLngBounds();
        let connectedCount = 0;
        let inTransitVessels = 0;

        activeData.forEach(s => {
            const isOrigin = (s.origin && s.origin.code === hubCode);
            const isDest = (s.destination && s.destination.code === hubCode);
            const isConnected = isOrigin || isDest;

            if (isConnected) {
                connectedCount++;
                if (s.status === 'IN_TRANSIT') inTransitVessels++;

                if (polylines[s.id]) {
                    polylines[s.id].setStyle({
                        opacity: 1.0,
                        weight: 5.0,
                        color: '#00f0ff',
                        dashArray: '8, 8'
                    });
                    polylines[s.id].bringToFront();
                    currentConnectedBounds.extend(polylines[s.id].getBounds());
                }
                if (markers[s.id]) {
                    markers[s.id].setOpacity(1.0);
                }
            } else {
                if (polylines[s.id]) {
                    polylines[s.id].setStyle({
                        opacity: 0.35,
                        weight: 2.0,
                        color: '#0369a1',
                        dashArray: null
                    });
                }
                if (markers[s.id]) {
                    markers[s.id].setOpacity(0.35);
                }
            }
        });

        // Update HUD Counters
        const countSpan = document.getElementById('hudConnectedCount');
        if (countSpan) countSpan.innerText = `${connectedCount} Corridors`;

        const vesselSpan = document.getElementById('hudVesselCount');
        if (vesselSpan) vesselSpan.innerText = `${inTransitVessels} Vessels`;

        return { connectedCount, inTransitVessels, bounds: currentConnectedBounds };
    }

    function filterFleetByHub(hubCode) {
        currentHubFilter = hubCode;
        const loc = locationsData.find(l => l.code === hubCode);

        // Update HUD Card
        const hudCard = document.getElementById('activeHubHudCard');
        if (hudCard && loc) {
            document.getElementById('hudHubIcon').innerText = loc.type === 'PORT' ? '⚓' : '✈️';
            document.getElementById('hudHubCode').innerText = loc.code;
            document.getElementById('hudHubFlag').innerText = loc.flag || '🌐';
            document.getElementById('hudHubType').innerText = loc.type === 'PORT' ? 'SEAPORT' : 'AIR CARGO';
            document.getElementById('hudHubName').innerText = loc.name;
            document.getElementById('hudHubCityCountry').innerText = `${loc.city}, ${loc.country}`;
            hudCard.classList.remove('hidden');
        }

        // Highlight Pill Button
        document.querySelectorAll('#hubChipsContainer .hub-pill-btn').forEach(btn => {
            btn.classList.remove('active-hub');
        });
        const activeBtn = document.getElementById(`btnHub_${hubCode}`);
        if (activeBtn) {
            activeBtn.classList.add('active-hub');
            activeBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        }

        // Filter Table Rows
        document.querySelectorAll('.consignment-row').forEach(row => {
            const orig = row.getAttribute('data-origin-code');
            const dest = row.getAttribute('data-dest-code');
            row.style.display = (orig === hubCode || dest === hubCode) ? '' : 'none';
        });

        // Filter Tactical Fleet Panel
        let tacticalMatchCount = 0;
        document.querySelectorAll('#tacticalVesselList .tactical-item').forEach(item => {
            const orig = item.getAttribute('data-origin-code');
            const dest = item.getAttribute('data-dest-code');
            if (orig === hubCode || dest === hubCode) {
                item.style.display = '';
                item.classList.add('border-cyan-500', 'bg-cyan-950/40');
                tacticalMatchCount++;
            } else {
                item.style.display = 'none';
                item.classList.remove('border-cyan-500', 'bg-cyan-950/40');
            }
        });
        const countBadge = document.getElementById('tacticalVesselCount');
        if (countBadge) countBadge.innerText = `${tacticalMatchCount} Hub Vessels`;

        // Apply Radiant Corridors & Framing
        const result = applyHubCorridorStyles(hubCode);

        if (result.bounds.isValid()) {
            map.fitBounds(result.bounds, { padding: [70, 70], maxZoom: 6, animate: true, duration: 1.0 });
        } else if (loc) {
            map.flyTo([loc.latitude, loc.longitude], 4.5, { animate: true, duration: 1.0 });
        }

        if (hubMarkers[hubCode]) {
            setTimeout(() => {
                hubMarkers[hubCode].openPopup();
            }, 850);
        }
    }

    function clearHubFilter() {
        currentHubFilter = null;
        currentConnectedBounds = null;

        // Hide HUD Card
        const hudCard = document.getElementById('activeHubHudCard');
        if (hudCard) hudCard.classList.add('hidden');

        // Reset Pill buttons
        document.querySelectorAll('#hubChipsContainer .hub-pill-btn').forEach(btn => {
            btn.classList.remove('active-hub');
        });

        // Show all table rows
        document.querySelectorAll('.consignment-row').forEach(row => {
            row.style.display = '';
        });

        // Show all tactical fleet items
        document.querySelectorAll('#tacticalVesselList .tactical-item').forEach(item => {
            item.style.display = '';
            item.classList.remove('border-cyan-500', 'bg-cyan-950/40');
        });
        const countBadge = document.getElementById('tacticalVesselCount');
        if (countBadge) countBadge.innerText = `${activeData.filter(s => s.status === 'IN_TRANSIT').length} Active Vessels / Jets`;

        // Restore map polylines & markers
        activeData.forEach(s => {
            if (polylines[s.id]) {
                polylines[s.id].setStyle({
                    color: s.is_delayed ? '#f43f5e' : '#06b6d4',
                    weight: 2.5,
                    opacity: 0.85,
                    dashArray: '6, 8'
                });
            }
            if (markers[s.id]) {
                markers[s.id].setOpacity(1.0);
            }
        });

        if (map) {
            map.flyTo([22.0, 85.0], 3, { animate: true, duration: 1.0 });
            map.closePopup();
        }
    }

    function pollTelemetry() {
        fetch("{{ route('tracking.poll.fleet') }}")
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    activeData = res.data;
                    updateRadarMarkers(res.data);
                    document.getElementById('lastPingText').innerText = 'Ping: ' + new Date().toLocaleTimeString();

                    if (res.locations) {
                        locationsData = res.locations;
                    }
                }
            })
            .catch(err => console.error("Telemetry radar error:", err));
    }

    function updateRadarMarkers(shipments) {
        shipments.forEach(s => {
            const id = s.id;
            const t = s.telemetry;

            if (!polylines[id]) {
                const routePoints = [
                    [s.origin.lat, s.origin.lng],
                    [t.latitude, t.longitude],
                    [s.destination.lat, s.destination.lng]
                ];

                polylines[id] = L.polyline(routePoints, {
                    color: s.is_delayed ? '#f43f5e' : '#06b6d4',
                    weight: 2.5,
                    dashArray: '6, 8',
                    opacity: 0.85
                }).addTo(map);
            }

            const isAir = s.carrier_type === 'AIR';
            const beaconColor = s.is_delayed ? '#f43f5e' : (isAir ? '#38bdf8' : '#00f0ff');
            const haloColor = s.is_delayed ? 'rgba(244,63,94,0.35)' : (isAir ? 'rgba(56,189,248,0.35)' : 'rgba(0,240,255,0.35)');

            // High-Tech Radar Waypoint Point Marker (Replaced literal boat/plane with clean telemetry waypoint beacon)
            const iconHtml = `
                <div class="relative flex items-center justify-center cursor-pointer select-none group">
                    <!-- Dynamic Radar Pulse Ring -->
                    <div class="absolute w-7 h-7 rounded-full animate-ping opacity-75" style="background-color: ${haloColor};"></div>
                    <!-- Radial Glow Halo -->
                    <div class="absolute w-5 h-5 rounded-full blur-[2px]" style="background-color: ${haloColor};"></div>
                    <!-- Center Telemetry Beacon Point -->
                    <div class="relative w-3.5 h-3.5 rounded-full border-2 border-white shadow-[0_0_12px_${beaconColor}] flex items-center justify-center transition-transform group-hover:scale-125" style="background-color: ${beaconColor};">
                        <div class="w-1 h-1 rounded-full bg-white"></div>
                    </div>
                </div>
            `;

            const vesselIcon = L.divIcon({
                className: 'radar-waypoint-marker',
                html: iconHtml,
                iconSize: [28, 28],
                iconAnchor: [14, 14]
            });

            let stormBadgeHtml = '';
            if (s.storm_impact) {
                stormBadgeHtml = `
                    <div class="bg-rose-950/80 border border-rose-800 text-rose-300 p-1.5 rounded-lg text-[10px] font-bold mt-1 flex items-center space-x-1.5">
                        <i class="fa-solid fa-triangle-exclamation text-rose-400"></i>
                        <span>Intercepting: ${s.storm_impact.name} (${s.storm_impact.wind_kts} kts)</span>
                    </div>
                `;
            }

            let advanceBtnHtml = '';
            if (s.status === 'IN_TRANSIT') {
                advanceBtnHtml = `
                    <button type="button" onclick="advanceWaypointLive(${s.id})" class="mt-2 w-full py-1.5 bg-emerald-600 hover:bg-emerald-500 text-slate-950 font-bold rounded-lg text-[10px] transition flex items-center justify-center space-x-1">
                        <i class="fa-solid fa-forward-step"></i>
                        <span>Simulate Waypoint Advance (+150 NM)</span>
                    </button>
                `;
            }

            const popupContent = `
                <div class="font-sans text-xs space-y-1.5 p-1 text-slate-100" style="min-width: 250px;">
                    <div class="font-black text-white border-b border-slate-700 pb-1 flex items-center justify-between">
                        <span class="font-mono text-cyan-400 font-bold">${s.shipment_number}</span>
                        <span class="px-2 py-0.5 rounded text-[9px] font-bold ${s.is_delayed ? 'bg-rose-950 text-rose-300 border border-rose-800' : 'bg-emerald-950 text-emerald-300 border border-emerald-800'}">${s.status}</span>
                    </div>
                    <div class="font-bold text-slate-200">${s.cargo_type}</div>
                    <div class="text-[11px] text-slate-400">Route: <b>${s.origin.flag} ${s.origin.city} (${s.origin.name ? s.origin.name.split('(')[0].trim() : ''}) → ${s.destination.flag} ${s.destination.city}</b></div>
                    <div class="text-[11px] text-cyan-300 font-mono">Telemetry: ${t.status_label}</div>
                    <div class="text-[11px] text-slate-300">Heading: <b>${t.heading_degrees}°</b> | Speed: <b>${t.speed_knots} kts</b></div>
                    ${stormBadgeHtml}
                    <div class="mt-2 pt-1.5 border-t border-slate-700 font-mono font-bold text-slate-200 flex items-center justify-between">
                        <span>Transaction:</span>
                        <span class="text-cyan-400">${s.total_transaction_formatted}</span>
                    </div>
                    ${advanceBtnHtml}
                    <a href="/shipments/${s.id}" class="mt-1.5 block w-full py-1 text-center bg-cyan-600 hover:bg-cyan-500 text-white rounded-lg font-bold text-[11px] transition">
                        Open Consignment Detail →
                    </a>
                </div>
            `;

            if (markers[id]) {
                markers[id].setLatLng([t.latitude, t.longitude]);
                markers[id].setIcon(vesselIcon);
                markers[id].getPopup().setContent(popupContent);

                if (polylines[id]) {
                    polylines[id].setLatLngs([
                        [s.origin.lat, s.origin.lng],
                        [t.latitude, t.longitude],
                        [s.destination.lat, s.destination.lng]
                    ]);
                }
            } else {
                markers[id] = L.marker([t.latitude, t.longitude], { icon: vesselIcon })
                    .addTo(map)
                    .bindPopup(popupContent);
            }
        });

        // Maintain highlighted hub corridors after telemetry refresh
        if (currentHubFilter) {
            applyHubCorridorStyles(currentHubFilter);
        }
    }

    // Smooth real-time visual glide between 4s server polls for active IN_TRANSIT / PICKED_UP shipments
    setInterval(() => {
        if (!activeData || !activeData.length) return;
        activeData.forEach(s => {
            if (s.status !== 'IN_TRANSIT' && s.status !== 'PICKED_UP') return;
            const marker = markers[s.id];
            if (!marker || !s.origin || !s.destination || !s.telemetry) return;

            const cur = marker.getLatLng();
            const dLat = s.destination.lat - s.origin.lat;
            const dLng = s.destination.lng - s.origin.lng;
            const stepScale = s.carrier_type === 'AIR' ? 0.0012 : 0.0005;

            const nextLat = cur.lat + dLat * stepScale;
            const nextLng = cur.lng + dLng * stepScale;

            // Only advance if not past destination
            const distToDest = Math.hypot(s.destination.lat - nextLat, s.destination.lng - nextLng);
            const totalDist = Math.hypot(dLat, dLng);
            if (totalDist > 0 && distToDest > totalDist * 0.02) {
                marker.setLatLng([nextLat, nextLng]);
                if (polylines[s.id]) {
                    polylines[s.id].setLatLngs([
                        [s.origin.lat, s.origin.lng],
                        [nextLat, nextLng],
                        [s.destination.lat, s.destination.lng]
                    ]);
                }
            }
        });
    }, 250);

    function advanceWaypointLive(id) {
        fetch(`/tracking/advance-waypoint/${id}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                showToast(res.message);
                pollTelemetry();
                setTimeout(() => focusShipmentOnMap(id), 500);
            } else {
                alert(res.message || 'Error advancing waypoint');
            }
        })
        .catch(err => {
            console.error('Waypoint simulator error:', err);
            alert('Failed to execute waypoint progression');
        });
    }

    function showToast(msg) {
        const toast = document.getElementById('simulatorToast');
        const text = document.getElementById('simulatorToastText');
        if (toast && text) {
            text.innerText = msg;
            toast.classList.remove('hidden');
            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3500);
        }
    }

    function focusShipmentOnMap(id) {
        document.getElementById('radarMap').scrollIntoView({ behavior: 'smooth', block: 'center' });

        const item = activeData.find(x => x.id === id);
        if (item && item.telemetry && markers[id]) {
            map.flyTo([item.telemetry.latitude, item.telemetry.longitude], 6, {
                animate: true,
                duration: 1.5
            });
            setTimeout(() => {
                markers[id].openPopup();
            }, 1600);
        }
    }
</script>
@endpush
