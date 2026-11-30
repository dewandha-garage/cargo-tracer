@extends('layouts.app')

@section('title', 'Global Marine & Port Weather - CargoTrace')
@section('page_title', 'Global Weather')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-cyan-400 font-mono">Global Intelligence • Meteorological Telemetry</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-white mt-1">Global Marine & Port Weather</h1>
            <p class="text-xs text-slate-400">Live atmospheric conditions, sea swell, and wind telemetry across major international gateway terminals.</p>
        </div>

        <div class="flex items-center space-x-2 text-xs font-mono text-slate-400">
            <span class="px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-cyan-300 flex items-center space-x-2">
                <i class="fa-solid fa-satellite-dish text-cyan-400"></i>
                <span>OPEN-METEO ENGINE ONLINE</span>
            </span>
        </div>
    </div>

    <!-- Summary Metrics -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="glow-card p-4 rounded-2xl flex items-center space-x-3.5">
            <div class="w-10 h-10 rounded-xl bg-sky-950/80 text-sky-400 border border-sky-800/60 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-anchor"></i>
            </div>
            <div>
                <span class="text-[10px] font-mono font-bold text-slate-400 uppercase tracking-wider block">Monitored Hubs</span>
                <span class="text-xl font-black text-white font-mono mt-0.5">{{ count($hubs) }} Ports</span>
            </div>
        </div>

        <div class="glow-card p-4 rounded-2xl flex items-center space-x-3.5">
            <div class="w-10 h-10 rounded-xl bg-cyan-950/80 text-cyan-400 border border-cyan-800/60 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-wind"></i>
            </div>
            <div>
                <span class="text-[10px] font-mono font-bold text-slate-400 uppercase tracking-wider block">Wind Telemetry</span>
                <span class="text-xl font-black text-cyan-300 font-mono mt-0.5">10–52 km/h</span>
            </div>
        </div>

        <div class="glow-card p-4 rounded-2xl flex items-center space-x-3.5">
            <div class="w-10 h-10 rounded-xl bg-emerald-950/80 text-emerald-400 border border-emerald-800/60 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-compass"></i>
            </div>
            <div>
                <span class="text-[10px] font-mono font-bold text-slate-400 uppercase tracking-wider block">Sea State Status</span>
                <span class="text-xl font-black text-emerald-400 font-mono mt-0.5">Optimal</span>
            </div>
        </div>

        <div class="glow-card p-4 rounded-2xl flex items-center space-x-3.5">
            <div class="w-10 h-10 rounded-xl bg-purple-950/80 text-purple-400 border border-purple-800/60 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div>
                <span class="text-[10px] font-mono font-bold text-slate-400 uppercase tracking-wider block">Refresh Interval</span>
                <span class="text-xl font-black text-purple-300 font-mono mt-0.5">15 Minutes</span>
            </div>
        </div>
    </div>

    <!-- Filter & Search Controls -->
    <div class="glow-card p-4 rounded-2xl flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="flex items-center space-x-1.5 overflow-x-auto w-full md:w-auto pb-1 md:pb-0 scrollbar-none">
            @php
                $regions = [
                    'all' => 'All Global Hubs',
                    'southeast_asia' => 'Southeast Asia (ASEAN)',
                    'east_asia' => 'East Asia (China/JP/KR)',
                    'europe' => 'Europe',
                    'north_america' => 'North America',
                    'middle_east' => 'Middle East',
                ];
            @endphp
            @foreach($regions as $rKey => $rLabel)
            <a href="{{ route('intelligence.weather', ['region' => $rKey, 'search' => $searchQuery]) }}"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition {{ $selectedRegion === $rKey ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-400/50' : 'bg-slate-900/60 text-slate-400 hover:text-white border border-slate-800 hover:border-slate-700' }}">
                {{ $rLabel }}
            </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('intelligence.weather') }}" class="relative w-full md:w-72 shrink-0">
            <input type="hidden" name="region" value="{{ $selectedRegion }}">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-xs"></i>
            </span>
            <input type="text" name="search" value="{{ $searchQuery }}" placeholder="Search port, country, code..."
                class="w-full pl-9 pr-4 py-2 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 transition">
        </form>
    </div>

    <!-- Ports Weather Grid (3 Columns) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($hubs as $hub)
        @php
            $wx = $hub['weather'] ?? [];
            $temp = $wx['temperature_c'] ?? 28;
            $humidity = $wx['humidity_pct'] ?? 75;
            $wind = $wx['wind_speed_kmh'] ?? 16;
            $condition = $wx['condition'] ?? 'Mainly Clear';
        @endphp
        <div class="glow-card p-5 rounded-2xl flex flex-col justify-between space-y-4 hover:border-cyan-500/50 transition group">
            <div class="space-y-3">
                <!-- Port Name & Country -->
                <div class="flex items-start justify-between">
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="text-base">{{ $hub['flag'] ?? '🌐' }}</span>
                            <span class="text-xs font-mono font-bold text-cyan-400 uppercase tracking-wider">{{ $hub['code'] }}</span>
                        </div>
                        <h3 class="text-base font-bold text-white group-hover:text-cyan-300 transition mt-0.5">
                            {{ $hub['name'] }}
                        </h3>
                        <span class="text-[11px] text-slate-400">{{ $hub['country'] }}</span>
                    </div>

                    <!-- Sea Status Pill -->
                    @if($hub['sea_status'] === 'OPTIMAL')
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-950/80 text-emerald-400 border border-emerald-800/80">
                        ● {{ $hub['sea_status'] }}
                    </span>
                    @elseif($hub['sea_status'] === 'MODERATE SWELL')
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-950/80 text-amber-400 border border-amber-800/80">
                        ▲ {{ $hub['sea_status'] }}
                    </span>
                    @else
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-950/80 text-rose-400 border border-rose-800/80">
                        ✖ {{ $hub['sea_status'] }}
                    </span>
                    @endif
                </div>

                <!-- Role description -->
                <p class="text-[11px] text-slate-400 leading-tight">
                    {{ $hub['role'] }}
                </p>

                <!-- Weather Stats Card -->
                <div class="p-3.5 rounded-xl bg-[#0a0f1d] border border-slate-800/80 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-lg bg-sky-950/60 text-sky-400 flex items-center justify-center text-lg">
                            @if(str_contains(strtolower($condition), 'rain') || str_contains(strtolower($condition), 'shower'))
                                <i class="fa-solid fa-cloud-showers-heavy"></i>
                            @elseif(str_contains(strtolower($condition), 'thunder') || str_contains(strtolower($condition), 'storm'))
                                <i class="fa-solid fa-cloud-bolt"></i>
                            @elseif(str_contains(strtolower($condition), 'fog'))
                                <i class="fa-solid fa-smog"></i>
                            @elseif(str_contains(strtolower($condition), 'cloud'))
                                <i class="fa-solid fa-cloud-sun"></i>
                            @else
                                <i class="fa-solid fa-sun"></i>
                            @endif
                        </div>
                        <div>
                            <span class="text-2xl font-black text-white font-mono leading-none">{{ round($temp) }}°C</span>
                            <span class="text-[11px] text-slate-400 block mt-0.5">{{ $condition }}</span>
                        </div>
                    </div>

                    <div class="text-right text-[11px] font-mono space-y-1">
                        <div class="text-slate-400 flex items-center justify-end space-x-1">
                            <i class="fa-solid fa-droplet text-cyan-400 text-[10px]"></i>
                            <span>{{ $humidity }}%</span>
                        </div>
                        <div class="text-slate-400 flex items-center justify-end space-x-1">
                            <i class="fa-solid fa-wind text-slate-400 text-[10px]"></i>
                            <span>{{ $wind }} km/h</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Footer -->
            <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-[10px] font-mono text-slate-500">
                <span title="Coordinates">{{ number_format($hub['latitude'], 4) }}, {{ number_format($hub['longitude'], 4) }}</span>
                <span class="text-cyan-400">Wave: {{ $hub['wave_state'] }}</span>
            </div>
        </div>
        @empty
        <div class="col-span-full glow-card p-12 rounded-2xl text-center space-y-3">
            <i class="fa-solid fa-cloud-sun-rain text-3xl text-slate-600"></i>
            <h3 class="text-base font-bold text-white">No Monitored Hubs Found</h3>
            <p class="text-xs text-slate-400">Try clearing your search query or selecting All Global Hubs.</p>
            <a href="{{ route('intelligence.weather') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200 transition">
                Reset Filters
            </a>
        </div>
        @endforelse
    </div>
</div>
@endsection
