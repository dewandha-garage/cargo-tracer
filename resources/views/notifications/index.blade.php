@extends('layouts.app')

@section('title', 'Notification Center - CargoTrace')
@section('page_title', 'System Alerts & Notifications')

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs font-mono uppercase tracking-wider text-cyan-400">
                <i class="fa-solid fa-bell animate-pulse"></i>
                <span>Telemetry In-App Alerts</span>
            </div>
            <h2 class="text-2xl font-black text-white mt-1">Notification Center</h2>
            <p class="text-xs text-slate-400">Operational exception flags, customs notices, high-sea hazard advisories, and milestone triggers.</p>
        </div>

        <div class="flex items-center space-x-2.5">
            <a href="{{ route('notifications.index', ['filter' => request('filter') === 'unread' ? null : 'unread']) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition border {{ request('filter') === 'unread' ? 'bg-cyan-500 text-slate-950 border-cyan-400' : 'bg-slate-800 text-slate-300 hover:text-white border-slate-700' }}">
                {{ request('filter') === 'unread' ? 'Show All' : 'Unread Only (' . $unreadCount . ')' }}
            </a>
            @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.markAllRead') }}">
                @csrf
                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-emerald-400 hover:text-emerald-300 border border-emerald-500/30 text-xs font-bold transition flex items-center space-x-1">
                    <i class="fa-solid fa-check-double text-[11px]"></i>
                    <span>Mark All Read</span>
                </button>
            </form>
            @endif
        </div>
    </div>

    <!-- Notifications List -->
    <div class="glow-card rounded-2xl p-5 space-y-3">
        @forelse($notifications as $n)
        @php
            $isUnread = !$n->is_read;
            $typeIcon = match($n->type) {
                'EXCEPTION' => 'fa-solid fa-triangle-exclamation text-rose-400',
                'STATUS_UPDATE' => 'fa-solid fa-circle-check text-emerald-400',
                'HAZARD' => 'fa-solid fa-cloud-bolt text-amber-400',
                default => 'fa-solid fa-info text-cyan-400'
            };
        @endphp
        <div class="p-4 rounded-xl border transition flex flex-col sm:flex-row sm:items-start justify-between gap-3 {{ $isUnread ? 'bg-[#0f1d35] border-cyan-500/40 shadow-sm' : 'bg-[#0a0f1d] border-slate-800/80 hover:border-slate-700' }}">
            <div class="flex items-start space-x-3.5">
                <div class="w-9 h-9 rounded-xl bg-[#070b14] border border-slate-800 flex items-center justify-center shrink-0 text-sm mt-0.5">
                    <i class="{{ $typeIcon }}"></i>
                </div>
                <div class="space-y-1">
                    <div class="flex items-center space-x-2">
                        <h4 class="font-bold text-white text-sm">{{ $n->title }}</h4>
                        @if($isUnread)
                        <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-300 leading-relaxed">{{ $n->message }}</p>
                    <div class="flex items-center space-x-3 text-[10px] text-slate-400 font-mono pt-1">
                        <span><i class="fa-regular fa-clock mr-1"></i> {{ $n->created_at ? $n->created_at->diffForHumans() : 'Just now' }}</span>
                        @if($n->shipment)
                        <span>•</span>
                        <a href="{{ route('shipments.show', $n->shipment_id) }}" class="text-cyan-400 hover:underline">
                            Consignment: {{ $n->shipment->shipment_number }}
                        </a>
                        @endif
                    </div>
                </div>
            </div>

            @if($isUnread)
            <form method="POST" action="{{ route('notifications.read', $n->id) }}" class="shrink-0">
                @csrf
                <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-[11px] font-semibold transition">
                    Mark Read
                </button>
            </form>
            @endif
        </div>
        @empty
        <div class="text-center py-12 text-slate-500 text-xs">
            <i class="fa-regular fa-bell-slash text-3xl mb-2 text-slate-600 block"></i>
            No notifications recorded in your queue.
        </div>
        @endforelse

        <div class="pt-3">
            {{ $notifications->links() }}
        </div>
    </div>
</div>
@endsection
