@extends('layouts.app')

@section('title', 'Global Logistics & Weather News - CargoTrace')
@section('page_title', 'Global News')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-cyan-400 font-mono">Global Intelligence • Maritime & Weather News</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-white mt-1">Global Cargo & Weather News</h1>
            <p class="text-xs text-slate-400">Worldwide telemetry on maritime corridors, port congestion, extreme marine weather, and supply chain disruptions.</p>
        </div>

        <div class="flex items-center space-x-2 text-xs font-mono text-slate-400">
            <span class="px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-cyan-300 flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>FEED ACTIVE: 8 LIVE DISPATCHES</span>
            </span>
        </div>
    </div>

    <!-- Telemetry Ticker / Status Highlights -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="p-4 rounded-2xl glow-card border border-amber-500/30 flex items-center space-x-3.5">
            <div class="w-10 h-10 rounded-xl bg-amber-950/80 text-amber-400 border border-amber-800/60 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-cloud-bolt"></i>
            </div>
            <div>
                <span class="text-[10px] font-mono font-bold text-amber-400 uppercase tracking-wider block">Marine Storm Advisory</span>
                <span class="text-sm font-black text-white">Monsoon Squalls in Malacca Strait</span>
                <p class="text-[11px] text-slate-400 mt-0.5">Feeder speed limits active; gusts to 48 kts.</p>
            </div>
        </div>

        <div class="p-4 rounded-2xl glow-card border border-rose-500/30 flex items-center space-x-3.5">
            <div class="w-10 h-10 rounded-xl bg-rose-950/80 text-rose-400 border border-rose-800/60 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <span class="text-[10px] font-mono font-bold text-rose-400 uppercase tracking-wider block">Maritime Security Routing</span>
                <span class="text-sm font-black text-white">Cape of Good Hope Diversion</span>
                <p class="text-[11px] text-slate-400 mt-0.5">Semiconductor lines rerouting (+10-14d buffer).</p>
            </div>
        </div>

        <div class="p-4 rounded-2xl glow-card border border-emerald-500/30 flex items-center space-x-3.5">
            <div class="w-10 h-10 rounded-xl bg-emerald-950/80 text-emerald-400 border border-emerald-800/60 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-anchor"></i>
            </div>
            <div>
                <span class="text-[10px] font-mono font-bold text-emerald-400 uppercase tracking-wider block">Gateway Port Operations</span>
                <span class="text-sm font-black text-white">Yangshan Phase IV & Priok NLE</span>
                <p class="text-[11px] text-slate-400 mt-0.5">Automated turnaround accelerated (-18% dwell).</p>
            </div>
        </div>
    </div>

    <!-- Search & Category Filter Controls -->
    <div class="glow-card p-4 rounded-2xl flex flex-col md:flex-row items-center justify-between gap-4">
        <!-- Categories Pill Filter -->
        <div class="flex items-center space-x-1.5 overflow-x-auto w-full md:w-auto pb-1 md:pb-0 scrollbar-none">
            @php
                $categories = [
                    'all' => 'All Intelligence',
                    'weather alert' => 'Weather Alerts',
                    'maritime security' => 'Security',
                    'port operations' => 'Port Operations',
                    'infrastructure' => 'Infrastructure',
                    'air freight' => 'Air Cargo',
                    'customs & trade' => 'Customs & NLE',
                ];
            @endphp
            @foreach($categories as $key => $label)
            <a href="{{ route('intelligence.news', ['category' => $key, 'search' => $searchQuery]) }}"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition {{ $selectedCategory === $key ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-400/50' : 'bg-slate-900/60 text-slate-400 hover:text-white border border-slate-800 hover:border-slate-700' }}">
                {{ $label }}
            </a>
            @endforeach
        </div>

        <!-- Search Input -->
        <form method="GET" action="{{ route('intelligence.news') }}" class="relative w-full md:w-72 shrink-0">
            <input type="hidden" name="category" value="{{ $selectedCategory }}">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-xs"></i>
            </span>
            <input type="text" name="search" value="{{ $searchQuery }}" placeholder="Search corridor, port, cargo..."
                class="w-full pl-9 pr-4 py-2 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 transition">
        </form>
    </div>

    <!-- News Articles Feed Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($news as $item)
        <article class="glow-card p-6 rounded-2xl flex flex-col justify-between space-y-4 hover:border-cyan-500/50 transition group">
            <div class="space-y-3">
                <!-- Meta Header -->
                <div class="flex items-center justify-between text-xs font-mono">
                    <div class="flex items-center space-x-2">
                        @if($item['severity'] === 'CRITICAL')
                        <span class="px-2.5 py-0.5 rounded text-[10px] font-bold bg-rose-950/80 text-rose-400 border border-rose-800/80">
                            ● CRITICAL
                        </span>
                        @elseif($item['severity'] === 'WARNING')
                        <span class="px-2.5 py-0.5 rounded text-[10px] font-bold bg-amber-950/80 text-amber-400 border border-amber-800/80">
                            ▲ WARNING
                        </span>
                        @else
                        <span class="px-2.5 py-0.5 rounded text-[10px] font-bold bg-emerald-950/80 text-emerald-400 border border-emerald-800/80">
                            ✓ OPERATIONAL
                        </span>
                        @endif

                        <span class="text-slate-400">{{ $item['category'] }}</span>
                    </div>
                    <span class="text-slate-500 text-[11px]">{{ $item['timestamp'] }}</span>
                </div>

                <!-- Title -->
                <h3 class="text-base font-bold text-white group-hover:text-cyan-300 transition leading-snug">
                    {{ $item['title'] }}
                </h3>

                <!-- Trade Corridor Badge -->
                <div class="flex items-center space-x-1.5 text-xs text-cyan-400/90 font-mono">
                    <i class="fa-solid fa-route text-[11px]"></i>
                    <span>Corridor: {{ $item['corridor'] }}</span>
                </div>

                <!-- Summary -->
                <p class="text-xs text-slate-300 leading-relaxed">
                    {{ $item['summary'] }}
                </p>
            </div>

            <!-- Footer & Impact Metrics -->
            <div class="pt-3 border-t border-slate-800/80 space-y-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($item['key_metrics'] as $metric)
                    <span class="px-2 py-0.5 rounded-lg bg-[#070b14] border border-slate-800 text-[10px] font-mono text-slate-300">
                        {{ $metric }}
                    </span>
                    @endforeach
                </div>

                <div class="flex items-center justify-between text-[11px] font-mono text-slate-400 pt-1">
                    <span class="text-slate-500 truncate max-w-[200px]">Source: {{ $item['source'] }}</span>
                    <span class="font-bold text-amber-300">{{ $item['impact'] }}</span>
                </div>
            </div>
        </article>
        @empty
        <div class="col-span-full glow-card p-12 rounded-2xl text-center space-y-3">
            <i class="fa-solid fa-newspaper text-3xl text-slate-600"></i>
            <h3 class="text-base font-bold text-white">No Intelligence Bulletins Found</h3>
            <p class="text-xs text-slate-400">Try adjusting your search query or switching category filters.</p>
            <a href="{{ route('intelligence.news') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200 transition">
                Reset Filters
            </a>
        </div>
        @endforelse
    </div>
</div>
@endsection
