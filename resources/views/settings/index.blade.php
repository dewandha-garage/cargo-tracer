@extends('layouts.app')

@section('title', 'Platform Settings & Delay Engine - CargoTrace')
@section('page_title', 'Settings')

@section('content')
<div class="max-w-4xl space-y-6">
    <!-- User Profile Settings Card -->
    <div class="glow-card p-6 sm:p-7 rounded-2xl">
        <div class="flex items-center space-x-2 mb-1">
            <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
            <span class="text-xs font-bold uppercase tracking-wider text-cyan-400 font-mono">User Profile & Organization</span>
        </div>
        <h3 class="text-lg font-black text-white">Representative & Account Credentials</h3>
        <p class="text-xs text-slate-400 mb-6">Manage corporate contact credentials and role dispatch configuration.</p>

        @if(session('success'))
            <div class="mb-4 p-3 rounded-xl bg-emerald-950/80 border border-emerald-800 text-emerald-300 text-xs font-semibold flex items-center space-x-2">
                <i class="fa-solid fa-circle-check text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <form action="{{ route('settings.profile') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-semibold text-slate-300 mb-1.5">Full Representative Name</label>
                    <input type="text" name="name" value="{{ $user->name }}" required class="w-full p-3 rounded-xl bg-[#0a0f1d] border border-slate-700/80 text-white outline-none focus:ring-1 focus:ring-cyan-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-300 mb-1.5">Email Address (Read-only)</label>
                    <input type="email" disabled value="{{ $user->email }}" class="w-full p-3 rounded-xl bg-[#070b14] border border-slate-800 text-slate-500 cursor-not-allowed">
                </div>
                <div>
                    <label class="block font-semibold text-slate-300 mb-1.5">Company / Consignee Name</label>
                    <input type="text" name="company_name" value="{{ $user->company_name }}" class="w-full p-3 rounded-xl bg-[#0a0f1d] border border-slate-700/80 text-white outline-none focus:ring-1 focus:ring-cyan-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-300 mb-1.5">Emergency Dispatch Contact</label>
                    <input type="text" name="phone" value="{{ $user->phone }}" class="w-full p-3 rounded-xl bg-[#0a0f1d] border border-slate-700/80 text-white outline-none focus:ring-1 focus:ring-cyan-500">
                </div>
            </div>

            <div class="pt-3 flex items-center justify-between border-t border-slate-800">
                <span class="text-[11px] text-slate-500 font-mono">Role: <b class="text-cyan-400">{{ $user->role }}</b></span>
                <button type="submit" class="px-5 py-2.5 gradient-btn text-slate-950 font-bold text-xs rounded-xl shadow-lg shadow-cyan-500/20 transition">
                    Save Profile Changes
                </button>
            </div>
        </form>
    </div>

    <!-- System Configuration Parameters (Slide 8: Configurable Delay Thresholds) -->
    <div class="glow-card p-6 sm:p-7 rounded-2xl">
        <div class="flex items-center space-x-2 mb-1">
            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 font-mono">Automated Intelligence</span>
        </div>
        <h3 class="text-lg font-black text-white">Delay Engine & Threshold Bands</h3>
        <p class="text-xs text-slate-400 mb-6">Deterministic delay severity computation bands applied dynamically across active telemetry streams.</p>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div class="p-4 rounded-xl bg-[#0a0f1d] border border-slate-800">
                <span class="text-[10px] uppercase font-bold text-slate-500 block">Low Delay Band</span>
                <span class="text-xl font-black text-emerald-400 font-mono mt-1 block">0 – 6 Hours</span>
                <p class="text-[10px] text-slate-400 mt-1">Minor port congestion, schedule auto-adjusted without critical alert.</p>
            </div>
            <div class="p-4 rounded-xl bg-[#0a0f1d] border border-slate-800">
                <span class="text-[10px] uppercase font-bold text-slate-500 block">Medium Delay Band</span>
                <span class="text-xl font-black text-amber-400 font-mono mt-1 block">> 6 – 24 Hours</span>
                <p class="text-[10px] text-slate-400 mt-1">Requires customs verification or intermediate rerouting warning.</p>
            </div>
            <div class="p-4 rounded-xl bg-[#0a0f1d] border border-slate-800">
                <span class="text-[10px] uppercase font-bold text-slate-500 block">High Delay Band</span>
                <span class="text-xl font-black text-rose-400 font-mono mt-1 block">> 24 Hours</span>
                <p class="text-[10px] text-slate-400 mt-1">Critical exception trigger, notification dispatched to customer.</p>
            </div>
        </div>
    </div>
</div>
@endsection
