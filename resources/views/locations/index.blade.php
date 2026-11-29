@extends('layouts.app')

@section('title', 'Port Hubs & Terminal Infrastructure - CargoTrace')
@section('page_title', 'Port Hubs & Terminals')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 font-mono">Global World Port Index</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-white mt-1">Port Hubs & Terminal Facilities</h1>
            <p class="text-xs text-slate-400">Deepwater container berths, airport cargo aprons, and customs inspection terminals.</p>
        </div>

        <div class="flex items-center space-x-3">
            <span class="px-3.5 py-1.5 rounded-xl bg-emerald-950/80 border border-emerald-800 text-emerald-300 font-mono font-bold text-xs">
                Total Hubs: {{ $locations->count() }}
            </span>
        </div>
    </div>

    <!-- Locations Table -->
    <div class="glow-card rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-[#0a0f1d]/90 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="px-5 py-4">Country & Flag</th>
                        <th class="px-5 py-4">Terminal / Port Name</th>
                        <th class="px-5 py-4">UN/LOCODE</th>
                        <th class="px-5 py-4">Facility Type</th>
                        <th class="px-5 py-4">GPS Coordinates</th>
                        <th class="px-5 py-4">Active Outbound</th>
                        <th class="px-5 py-4 text-right">Active Inbound</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-sans">
                    @inject('flagService', 'App\Services\CountryFlagService')
                    @foreach($locations as $loc)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="text-xl mr-2">{{ $flagService::emoji($loc->country_code) }}</span>
                            <span class="font-bold text-white">{{ $loc->country }}</span>
                        </td>
                        <td class="px-5 py-4 font-semibold text-slate-200">
                            {{ $loc->name }}
                            <span class="block text-[11px] text-slate-400">{{ $loc->city }}</span>
                        </td>
                        <td class="px-5 py-4 font-mono font-bold text-cyan-400">
                            {{ $loc->code }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-mono font-bold {{ $loc->type === 'AIRPORT' ? 'bg-cyan-950 text-cyan-300 border border-cyan-800' : 'bg-emerald-950 text-emerald-300 border border-emerald-800' }}">
                                {{ $loc->type ?? 'SEAPORT' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 font-mono text-[11px] text-slate-400">
                            {{ number_format($loc->latitude, 4) }}°, {{ number_format($loc->longitude, 4) }}°
                        </td>
                        <td class="px-5 py-4 font-mono font-bold text-emerald-400">
                            {{ $loc->outbound_count }} Vessels
                        </td>
                        <td class="px-5 py-4 font-mono font-bold text-cyan-400 text-right">
                            {{ $loc->inbound_count }} Vessels
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
