@extends('layouts.app')

@section('title', 'Carriers & Fleet Operations - CargoTrace')
@section('page_title', 'Carriers & Fleet')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-cyan-400 font-mono">Maritime & Avionics Lines</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-white mt-1">Carriers & Fleet Operations</h1>
            <p class="text-xs text-slate-400">Authorized international freight carriers, fleet asset types, and service level agreements.</p>
        </div>

        <div class="flex items-center space-x-3">
            <span class="px-3.5 py-1.5 rounded-xl bg-cyan-950/80 border border-cyan-800 text-cyan-300 font-mono font-bold text-xs">
                Active Carriers: {{ $carriers->count() }}
            </span>
        </div>
    </div>

    <!-- Carriers Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($carriers as $carrier)
        <div class="glow-card rounded-2xl p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="w-12 h-12 rounded-xl bg-[#0a0f1d] border border-slate-700/80 flex items-center justify-center text-cyan-400 text-xl shadow-md">
                        @if($carrier->type === 'AIR')
                            <i class="fa-solid fa-plane-departure text-cyan-400"></i>
                        @else
                            <i class="fa-solid fa-ship text-emerald-400"></i>
                        @endif
                    </div>
                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-mono font-bold {{ $carrier->type === 'AIR' ? 'bg-cyan-950 text-cyan-300 border border-cyan-800' : 'bg-emerald-950 text-emerald-300 border border-emerald-800' }}">
                        {{ $carrier->type }} FREIGHT
                    </span>
                </div>

                <h3 class="text-base font-bold text-white">{{ $carrier->name }}</h3>
                <span class="text-xs font-mono text-cyan-400 font-semibold block mb-2">Line Code: {{ $carrier->code }}</span>

                <div class="space-y-1.5 text-xs text-slate-400 pt-2 border-t border-slate-800">
                    <div class="flex items-center justify-between">
                        <span>Contact Dispatch:</span>
                        <span class="text-slate-200 font-mono">{{ $carrier->contact_email ?? 'dispatch@carrier.com' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Customer Hotline:</span>
                        <span class="text-slate-200 font-mono">{{ $carrier->contact_phone ?? '+1 (800) CARRIER' }}</span>
                    </div>
                </div>
            </div>

            <div class="mt-5 pt-3 border-t border-slate-800 flex items-center justify-between text-xs font-mono">
                <div>
                    <span class="text-[10px] text-slate-500 uppercase font-bold block">In Transit</span>
                    <span class="font-bold text-emerald-400 text-sm">{{ $carrier->active_shipments_count }} Consignments</span>
                </div>
                <div class="text-right">
                    <span class="text-[10px] text-slate-500 uppercase font-bold block">Lifetime Volume</span>
                    <span class="font-bold text-white text-sm">{{ $carrier->total_shipments_count }} Manifests</span>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection
