@extends('layouts.app')

@section('title', 'Scenario & Delay Engine Tuning - CargoTrace')
@section('page_title', 'Scenario & Operational Tuning')

@section('content')
<div class="space-y-6">
    <!-- Header with Pulse & Action Buttons -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2.5">
                <span class="relative flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-cyan-500 shadow-lg shadow-cyan-500/50"></span>
                </span>
                <span class="text-xs uppercase tracking-wider font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 to-emerald-400">
                    Deterministic Delay Engine • UAS Group Scenario Matrix
                </span>
            </div>
            <h2 class="text-2xl font-black tracking-tight text-white mt-1">
                Scenario Configuration & Rule Calibration
            </h2>
            <p class="text-xs text-slate-400">Live operational delay threshold tuning, multi-corridor route assignments, and role-based access management.</p>
        </div>

        <div class="flex items-center space-x-3">
            <form method="POST" action="{{ route('scenario.reset') }}" onsubmit="return confirm('Reset the scenario matrix to the DEFAULT preset (6h/24h)? All consignments will be re-assessed.');">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-xs font-semibold flex items-center space-x-1.5 transition">
                    <i class="fa-solid fa-rotate-left text-amber-400"></i>
                    <span>Reset Default Preset</span>
                </button>
            </form>
            <button type="button" onclick="document.getElementById('addUserModal').classList.remove('hidden')" class="px-4 py-2 rounded-xl gradient-btn text-slate-950 font-bold text-xs flex items-center space-x-1.5 shadow-lg shadow-cyan-500/20 transition">
                <i class="fa-solid fa-user-plus text-[11px]"></i>
                <span>Add User Account</span>
            </button>
        </div>
    </div>

    <!-- Active Scenario Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glow-card rounded-2xl p-4 flex items-center space-x-3.5">
            <div class="w-11 h-11 rounded-xl bg-cyan-950/80 border border-cyan-800/80 flex items-center justify-center text-cyan-400 text-lg">
                <i class="fa-solid fa-sliders"></i>
            </div>
            <div>
                <span class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Active Preset</span>
                <div class="text-lg font-black font-mono text-cyan-300">{{ $scenario->group_code }}</div>
                <span class="text-[10px] text-slate-500 truncate block max-w-[140px]">{{ $scenario->route_corridor }}</span>
            </div>
        </div>

        <div class="glow-card rounded-2xl p-4 flex items-center space-x-3.5">
            <div class="w-11 h-11 rounded-xl bg-emerald-950/80 border border-emerald-800/80 flex items-center justify-center text-emerald-400 text-lg">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
            <div>
                <span class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Delay Band Thresholds</span>
                <div class="text-lg font-black font-mono text-emerald-400">
                    ≤{{ $scenario->low_threshold_hours }}h <span class="text-xs text-slate-500 font-sans font-normal">/</span> ≤{{ $scenario->high_threshold_hours }}h
                </div>
                <span class="text-[10px] text-slate-400">Low ≤ {{ $scenario->low_threshold_hours }}h · High &gt; {{ $scenario->high_threshold_hours }}h</span>
            </div>
        </div>

        <div class="glow-card rounded-2xl p-4 flex items-center space-x-3.5">
            <div class="w-11 h-11 rounded-xl bg-rose-950/80 border border-rose-800/80 flex items-center justify-center text-rose-400 text-lg">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <span class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Primary Exception</span>
                <div class="text-sm font-black font-mono text-rose-300 truncate max-w-[150px]">{{ $scenario->primary_exception }}</div>
                <span class="text-[10px] text-slate-400">Audit Focus Area</span>
            </div>
        </div>

        <div class="glow-card rounded-2xl p-4 flex items-center space-x-3.5">
            <div class="w-11 h-11 rounded-xl bg-purple-950/80 border border-purple-800/80 flex items-center justify-center text-purple-400 text-lg">
                <i class="fa-solid fa-chart-line"></i>
            </div>
            <div>
                <span class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Fleet Delayed Status</span>
                <div class="text-lg font-black font-mono text-purple-300">
                    {{ $delayedShipmentsCount }} <span class="text-xs text-slate-500 font-sans font-normal">/ {{ $totalShipmentsCount }} Active</span>
                </div>
                <span class="text-[10px] text-slate-400">Dynamic Re-assessment</span>
            </div>
        </div>
    </div>

    <!-- Group Preset Selector Matrix (Slide 8 & Slide 23 Alignment) -->
    <div class="glow-card rounded-2xl p-5 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800/80 pb-3">
            <div>
                <h3 class="text-base font-bold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-layer-group text-cyan-400"></i>
                    <span>Standard UAS Group Scenario Presets</span>
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Click any group card below to apply predefined corridor thresholds, primary exception focus, and KPI metrics.</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-cyan-950 text-cyan-300 border border-cyan-800 text-[11px] font-mono font-bold">
                Deterministic Engine v2.0
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($presets as $code => $p)
            @php $isActive = ($scenario->group_code === $code); @endphp
            <form method="POST" action="{{ route('scenario.update') }}" class="h-full">
                @csrf
                <input type="hidden" name="preset" value="{{ $code }}">
                <button type="submit" class="w-full h-full text-left p-4 rounded-xl border transition flex flex-col justify-between space-y-3 {{ $isActive ? 'bg-[#0f1d35] border-cyan-400 shadow-[0_0_20px_rgba(6,182,212,0.25)]' : 'bg-[#0a0f1d] border-slate-800 hover:border-slate-700 hover:bg-[#0f172a]' }}">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-extrabold text-sm {{ $isActive ? 'text-cyan-300' : 'text-white' }}">{{ $code }}</span>
                            @if($isActive)
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold font-mono bg-cyan-500 text-slate-950 uppercase">Active</span>
                            @else
                                <span class="text-[10px] text-slate-500 font-mono">Select →</span>
                            @endif
                        </div>
                        <div class="mt-2 text-xs font-mono font-bold {{ $isActive ? 'text-emerald-400' : 'text-slate-300' }}">
                            Low ≤ {{ $p['low_threshold_hours'] }}h · Med ≤ {{ $p['high_threshold_hours'] }}h
                        </div>
                        <div class="mt-1 text-[11px] font-semibold text-slate-300 line-clamp-1">{{ $p['route_corridor'] }}</div>
                        <div class="text-[10px] text-slate-400 mt-1 flex items-center space-x-1">
                            <span class="text-rose-400 font-bold font-mono">[{{ $p['primary_exception'] }}]</span>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-slate-800/80 text-[10px] text-slate-500">
                        KPI: <span class="text-slate-300">{{ $p['kpi_focus'] }}</span>
                    </div>
                </button>
            </form>
            @endforeach
        </div>
    </div>

    <!-- Custom Fine-Tuning Calibration Form -->
    <div class="glow-card rounded-2xl p-5 space-y-4">
        <div class="border-b border-slate-800/80 pb-3 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-wrench text-amber-400"></i>
                    <span>Custom Corridor & Threshold Fine-Tuning</span>
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Customize operational parameters beyond standard presets. Changes immediately re-evaluate delay scores across all active vessels.</p>
            </div>
            <span class="text-xs text-amber-400 font-mono font-semibold">
                <i class="fa-solid fa-shield-halved mr-1"></i> Admin Authorization
            </span>
        </div>

        <form method="POST" action="{{ route('scenario.update') }}" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">
            @csrf
            <div class="lg:col-span-2">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Scenario / Group Identifier</label>
                <input type="text" name="group_code" value="{{ $scenario->group_code }}" required maxlength="32" class="w-full px-3 py-2 bg-[#0a0f1d] border border-slate-700 rounded-xl text-white font-mono text-xs focus:outline-none focus:border-cyan-500">
            </div>

            <div class="lg:col-span-4">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Assigned Route Corridor</label>
                <input type="text" name="route_corridor" value="{{ $scenario->route_corridor }}" required maxlength="180" class="w-full px-3 py-2 bg-[#0a0f1d] border border-slate-700 rounded-xl text-white text-xs focus:outline-none focus:border-cyan-500">
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Low Severity Threshold (Hours)</label>
                <div class="relative">
                    <input type="number" name="low_threshold_hours" min="1" max="168" value="{{ $scenario->low_threshold_hours }}" required class="w-full px-3 py-2 bg-[#0a0f1d] border border-slate-700 rounded-xl text-emerald-400 font-mono font-bold text-xs focus:outline-none focus:border-emerald-500">
                    <span class="absolute right-3 top-2 text-[10px] text-slate-500 font-mono">hrs</span>
                </div>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Medium / High Threshold (Hours)</label>
                <div class="relative">
                    <input type="number" name="high_threshold_hours" min="2" max="720" value="{{ $scenario->high_threshold_hours }}" required class="w-full px-3 py-2 bg-[#0a0f1d] border border-slate-700 rounded-xl text-rose-400 font-mono font-bold text-xs focus:outline-none focus:border-rose-500">
                    <span class="absolute right-3 top-2 text-[10px] text-slate-500 font-mono">hrs</span>
                </div>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Primary Operational Exception</label>
                <select name="primary_exception" class="w-full px-3 py-2 bg-[#0a0f1d] border border-slate-700 rounded-xl text-cyan-300 text-xs focus:outline-none focus:border-cyan-500 font-mono">
                    <option value="PORT_CONGESTION" {{ $scenario->primary_exception === 'PORT_CONGESTION' ? 'selected' : '' }}>PORT_CONGESTION</option>
                    <option value="CUSTOMS_HOLD" {{ $scenario->primary_exception === 'CUSTOMS_HOLD' ? 'selected' : '' }}>CUSTOMS_HOLD</option>
                    <option value="WEATHER_DELAY" {{ $scenario->primary_exception === 'WEATHER_DELAY' ? 'selected' : '' }}>WEATHER_DELAY</option>
                    <option value="DAMAGED" {{ $scenario->primary_exception === 'DAMAGED' ? 'selected' : '' }}>DAMAGED</option>
                    <option value="MISROUTED" {{ $scenario->primary_exception === 'MISROUTED' ? 'selected' : '' }}>MISROUTED</option>
                    <option value="DOCUMENTATION_ISSUE" {{ $scenario->primary_exception === 'DOCUMENTATION_ISSUE' ? 'selected' : '' }}>DOCUMENTATION_ISSUE</option>
                </select>
            </div>

            <div class="lg:col-span-4">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Strategic KPI Focus</label>
                <input type="text" name="kpi_focus" value="{{ $scenario->kpi_focus }}" maxlength="120" class="w-full px-3 py-2 bg-[#0a0f1d] border border-slate-700 rounded-xl text-slate-200 text-xs focus:outline-none focus:border-cyan-500">
            </div>

            <div class="lg:col-span-2 flex items-end">
                <button type="submit" class="w-full py-2 bg-gradient-to-r from-cyan-600 to-sky-600 hover:from-cyan-500 hover:to-sky-500 text-white font-bold text-xs rounded-xl transition shadow-lg shadow-cyan-500/20 flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-check"></i>
                    <span>Save & Recalculate Fleet</span>
                </button>
            </div>
        </form>
    </div>

    <!-- User Accounts & Access Control Directory -->
    <div class="glow-card rounded-2xl overflow-hidden w-full">
        <div class="p-5 border-b border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-users-gear text-cyan-400"></i>
                    <span>User Roles & Authorization Matrix</span>
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Role-based privileges: Administrator (Full HQ Control), Logistics Operator (Terminal Actions), and Customer (Isolated Manifest View).</p>
            </div>
            <span class="px-2.5 py-1 rounded-xl bg-slate-800 text-slate-300 border border-slate-700 text-xs font-mono font-bold">
                {{ $users->count() }} Registered Accounts
            </span>
        </div>

        <div class="w-full overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300 min-w-[700px]">
                <thead class="bg-[#0a0f1d]/90 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="px-5 py-3.5">User Identity</th>
                        <th class="px-5 py-3.5">Assigned Role</th>
                        <th class="px-5 py-3.5">Organization / Entity</th>
                        <th class="px-5 py-3.5">Security Scope</th>
                        <th class="px-5 py-3.5 text-right">Created At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-sans">
                    @foreach($users as $u)
                    <tr class="hover:bg-slate-800/30 transition">
                        <td class="px-5 py-3.5">
                            <div class="font-bold text-white">{{ $u->name }}</div>
                            <div class="text-[11px] text-slate-400 font-mono">{{ $u->email }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            @if($u->role === 'admin')
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-mono font-bold bg-purple-950 text-purple-300 border border-purple-800">ADMIN</span>
                            @elseif($u->role === 'operator')
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-mono font-bold bg-cyan-950 text-cyan-300 border border-cyan-800">OPERATOR</span>
                            @else
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-mono font-bold bg-emerald-950 text-emerald-300 border border-emerald-800">CUSTOMER</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-slate-200">
                            {{ $u->company_name ?? 'Internal CargoTrace' }}
                        </td>
                        <td class="px-5 py-3.5 text-[11px] text-slate-400">
                            @if($u->role === 'admin')
                                Global System, Scenario Tuning, User Provisioning
                            @elseif($u->role === 'operator')
                                Checkpoint Logging, Exceptions Resolve, Port Operations
                            @else
                                Isolated to owned shipments & manifests only
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right text-slate-400 font-mono text-[11px]">
                            {{ $u->created_at ? $u->created_at->format('Y-m-d') : 'System Seed' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add User Modal Dialog -->
<div id="addUserModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
    <div class="bg-[#0a0f1d] border border-slate-700 rounded-2xl w-full max-w-md p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
            <h3 class="text-base font-bold text-white flex items-center space-x-2">
                <i class="fa-solid fa-user-plus text-cyan-400"></i>
                <span>Add User Account</span>
            </h3>
            <button type="button" onclick="document.getElementById('addUserModal').classList.add('hidden')" class="text-slate-400 hover:text-white text-sm">✕</button>
        </div>

        <form method="POST" action="{{ route('scenario.user.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Full Name *</label>
                <input type="text" name="name" required class="w-full px-3 py-2 bg-[#0f172a] border border-slate-700 rounded-xl text-white text-xs focus:outline-none focus:border-cyan-500" placeholder="e.g. Dewi Lestari">
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Email Address *</label>
                <input type="email" name="email" required class="w-full px-3 py-2 bg-[#0f172a] border border-slate-700 rounded-xl text-white font-mono text-xs focus:outline-none focus:border-cyan-500" placeholder="dewi@cargotrace.com">
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Assigned Role *</label>
                <select name="role" required class="w-full px-3 py-2 bg-[#0f172a] border border-slate-700 rounded-xl text-cyan-300 text-xs focus:outline-none focus:border-cyan-500">
                    <option value="customer">Customer (Isolated Client Account)</option>
                    <option value="operator">Logistics Operator (Port Operations)</option>
                    <option value="admin">Administrator (Full HQ Access)</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Company / Organization</label>
                <input type="text" name="company_name" class="w-full px-3 py-2 bg-[#0f172a] border border-slate-700 rounded-xl text-white text-xs focus:outline-none focus:border-cyan-500" placeholder="PT Global Nusantara Logistics">
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Initial Password *</label>
                <input type="password" name="password" required minlength="6" class="w-full px-3 py-2 bg-[#0f172a] border border-slate-700 rounded-xl text-white text-xs focus:outline-none focus:border-cyan-500" value="password123">
            </div>

            <div class="pt-3 border-t border-slate-800 flex items-center justify-end space-x-2">
                <button type="button" onclick="document.getElementById('addUserModal').classList.add('hidden')" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl gradient-btn text-slate-950 font-bold text-xs shadow-md">Create Account</button>
            </div>
        </form>
    </div>
</div>
@endsection
