@extends('layouts.app')

@section('title', 'Audit Trail & Compliance Log - CargoTrace')
@section('page_title', 'Audit Trail Explorer')

@section('content')
<div class="space-y-6">
    <!-- Header with Action Filters -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs font-mono uppercase tracking-wider text-cyan-400">
                <i class="fa-solid fa-fingerprint"></i>
                <span>Immutable Security Ledger</span>
            </div>
            <h2 class="text-2xl font-black text-white mt-1">Audit Trail & System Compliance Log</h2>
            <p class="text-xs text-slate-400">Complete chronological audit trail recording user actions, state machine changes, and scenario calibrations.</p>
        </div>

        <!-- Filter by Action -->
        <form method="GET" action="{{ route('audit.index') }}" class="flex items-center space-x-2">
            <select name="action" onchange="this.form.submit()" class="px-3 py-2 bg-[#0a0f1d] border border-slate-700 rounded-xl text-cyan-300 text-xs focus:outline-none focus:border-cyan-500 font-mono">
                <option value="">All Security Actions</option>
                @foreach($distinctActions as $act)
                <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                @endforeach
            </select>
            @if(request('action'))
            <a href="{{ route('audit.index') }}" class="px-2.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold border border-slate-700">✕</a>
            @endif
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="glow-card rounded-2xl overflow-hidden w-full">
        <div class="p-4 border-b border-slate-800/80 flex items-center justify-between">
            <span class="text-xs font-bold text-slate-300 font-mono">
                Security Entries: {{ $auditLogs->total() }} Logged Actions
            </span>
            <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-950 text-emerald-300 border border-emerald-800 font-bold">
                Tamper-Evident SHA-256
            </span>
        </div>

        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300 min-w-[800px]">
                <thead class="bg-[#0a0f1d]/90 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="px-5 py-3.5">Actor & Identity</th>
                        <th class="px-5 py-3.5">Action Code</th>
                        <th class="px-5 py-3.5">Target Entity</th>
                        <th class="px-5 py-3.5">Changes / State Delta</th>
                        <th class="px-5 py-3.5">IP Address</th>
                        <th class="px-5 py-3.5 text-right">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-sans">
                    @forelse($auditLogs as $log)
                    <tr class="hover:bg-slate-800/30 transition">
                        <td class="px-5 py-3.5">
                            <div class="font-bold text-white">{{ $log->user->name ?? 'System Process' }}</div>
                            <div class="text-[10px] text-slate-400 font-mono">{{ $log->user->email ?? 'daemon@cargotrace.io' }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-mono font-bold bg-[#0a0f1d] text-cyan-300 border border-slate-700">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-[11px] text-slate-300">
                            {{ class_basename($log->entity_type ?? 'Entity') }} #{{ $log->entity_id ?? '-' }}
                        </td>
                        <td class="px-5 py-3.5 max-w-xs truncate">
                            @if(!empty($log->new_values))
                            <span class="font-mono text-[10px] text-slate-400 bg-[#070b14] px-2 py-0.5 rounded border border-slate-800 inline-block truncate max-w-xs" title="{{ json_encode($log->new_values) }}">
                                {{ json_encode($log->new_values) }}
                            </span>
                            @else
                            <span class="text-slate-600 italic text-[11px]">No delta captured</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 font-mono text-[11px] text-slate-400">
                            {{ $log->ip_address ?? '127.0.0.1' }}
                        </td>
                        <td class="px-5 py-3.5 text-right font-mono text-[11px] text-slate-400 whitespace-nowrap">
                            {{ $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-center text-slate-500 text-xs">
                            No security audit logs match the selected filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-800/80">
            {{ $auditLogs->links() }}
        </div>
    </div>
</div>
@endsection
