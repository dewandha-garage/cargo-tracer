@extends('layouts.app')

@section('title', 'Operational Exceptions & Incident Resolution - CargoTrace')
@section('page_title', 'Exceptions & Holds')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-rose-400 animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-rose-400 font-mono">Incident Lifecycle Management</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-white mt-1">Operational Exceptions & Holds</h1>
            <p class="text-xs text-slate-400">Investigate customs clearance holds, weather diversions, and supply chain bottlenecks.</p>
        </div>

        <div class="flex items-center space-x-3 text-xs font-mono">
            <span class="px-3 py-1.5 rounded-xl bg-rose-950/80 border border-rose-800 text-rose-300 font-bold">
                Open: {{ $openCount }}
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-amber-950/80 border border-amber-800 text-amber-300 font-bold">
                Investigating: {{ $investigatingCount }}
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-emerald-950/80 border border-emerald-800 text-emerald-300 font-bold">
                Resolved: {{ $resolvedCount }}
            </span>
        </div>
    </div>

    <!-- Exceptions Table -->
    <div class="glow-card rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-[#0a0f1d]/90 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="px-5 py-4">Shipment #</th>
                        <th class="px-5 py-4">Exception Type</th>
                        <th class="px-5 py-4">Severity</th>
                        <th class="px-5 py-4">Incident Description</th>
                        <th class="px-5 py-4">Lifecycle Status</th>
                        <th class="px-5 py-4">Reported By</th>
                        <th class="px-5 py-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-sans">
                    @forelse($exceptions as $ex)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="px-5 py-4 font-mono font-bold text-cyan-400">
                            <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="hover:underline">
                                {{ $ex->shipment->shipment_number }}
                            </a>
                            <span class="block text-[10px] text-slate-500 font-sans font-normal">{{ $ex->shipment->origin->city }} → {{ $ex->shipment->destination->city }}</span>
                        </td>
                        <td class="px-5 py-4 font-bold text-white">
                            {{ $ex->exception_type }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded text-[10px] font-mono font-bold
                                {{ $ex->severity === 'HIGH' ? 'bg-rose-950 text-rose-300 border border-rose-800' : ($ex->severity === 'MEDIUM' ? 'bg-amber-950 text-amber-300 border border-amber-800' : 'bg-slate-900 text-slate-300 border border-slate-700') }}">
                                {{ $ex->severity }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-slate-300 max-w-sm">
                            <p class="line-clamp-2">{{ $ex->description }}</p>
                            @if($ex->resolution_notes)
                                <div class="mt-1 text-[10px] text-emerald-400 font-mono">
                                    Resolved: {{ $ex->resolution_notes }}
                                </div>
                            @endif
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-mono font-bold
                                {{ $ex->status === 'OPEN' ? 'bg-rose-950 text-rose-300 border border-rose-800' : ($ex->status === 'INVESTIGATING' ? 'bg-amber-950 text-amber-300 border border-amber-800' : 'bg-emerald-950 text-emerald-300 border border-emerald-800') }}">
                                {{ $ex->status }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-slate-400 text-[11px]">
                            <div>{{ $ex->reporter?->name ?? 'System Monitor' }}</div>
                            <span class="text-[10px] text-slate-500 font-mono">{{ $ex->created_at->format('Y-m-d H:i') }}</span>
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-400 hover:text-cyan-300 border border-slate-700 text-xs font-semibold transition">
                                Resolve / View →
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                            <i class="fa-solid fa-circle-check text-3xl mb-2 block text-emerald-500/50"></i>
                            No active exceptions recorded. All cargo moving according to plan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-slate-800/80 bg-[#0a0f1d]/60">
            {{ $exceptions->links() }}
        </div>
    </div>
</div>
@endsection
