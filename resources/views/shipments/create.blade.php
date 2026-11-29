@extends('layouts.app')

@section('title', 'Register New Electronics Consignment - CargoTrace')
@section('page_title', 'New Consignment')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-cyan-400 font-mono">Consignment Manifest Registration</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-white mt-1">Register Electronics Consignment</h1>
            <p class="text-xs text-slate-400">Create new high-tech freight manifest with automated delay tracking and telemetry.</p>
        </div>
        <a href="{{ route('shipments.index') }}" class="px-3.5 py-2 text-xs font-semibold bg-slate-800 border border-slate-700 hover:bg-slate-700 rounded-xl text-slate-300 hover:text-white transition">
            ← Back to Directory
        </a>
    </div>

    <form action="{{ route('shipments.store') }}" method="POST" class="glow-card rounded-2xl p-6 sm:p-8 space-y-6">
        @csrf

        <!-- Core Logistics Entities -->
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-cyan-400 mb-4 pb-2 border-b border-slate-800 flex items-center">
                <i class="fa-solid fa-building mr-2"></i> Logistics Entities & Parties
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Customer / Consignee</label>
                    @if(Auth::user()->isCustomer())
                        <input type="hidden" name="customer_id" value="{{ Auth::id() }}">
                        <div class="w-full text-xs p-3 bg-[#0a0f1d] border border-cyan-800/80 rounded-xl text-cyan-300 font-bold flex items-center justify-between">
                            <span>{{ Auth::user()->company_name ?? Auth::user()->name }} ({{ Auth::user()->email }})</span>
                            <span class="text-[10px] bg-cyan-950 text-cyan-400 border border-cyan-800 px-2 py-0.5 rounded font-mono">My Client Account</span>
                        </div>
                    @else
                        <select name="customer_id" required class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none">
                            <option value="">Select Consignee Client</option>
                            @foreach($customers as $cust)
                                <option value="{{ $cust->id }}" {{ old('customer_id') == $cust->id ? 'selected' : '' }}>
                                    {{ $cust->company_name ?? $cust->name }} ({{ $cust->email }})
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Freight Carrier</label>
                    <select name="carrier_id" required class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none">
                        <option value="">Select Transport Carrier</option>
                        @foreach($carriers as $car)
                            <option value="{{ $car->id }}" {{ old('carrier_id') == $car->id ? 'selected' : '' }}>
                                {{ $car->code }} - {{ $car->name }} ({{ $car->type }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Routing & Hubs -->
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-cyan-400 mb-4 pb-2 border-b border-slate-800 flex items-center">
                <i class="fa-solid fa-route mr-2"></i> Global Port Routing
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Origin Port / Terminal</label>
                    <select name="origin_id" required class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none">
                        <option value="">Select Origin Hub</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('origin_id') == $loc->id ? 'selected' : '' }}>
                                {{ $loc->name }} ({{ $loc->code }}, {{ $loc->country }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Destination Port / Hub</label>
                    <select name="destination_id" required class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none">
                        <option value="">Select Destination Hub</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('destination_id') == $loc->id ? 'selected' : '' }}>
                                {{ $loc->name }} ({{ $loc->code }}, {{ $loc->country }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Schedule & Milestone Expectations -->
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-cyan-400 mb-4 pb-2 border-b border-slate-800 flex items-center">
                <i class="fa-regular fa-calendar-days mr-2"></i> Schedule & Delivery Timelines
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Expected Departure</label>
                    <input type="datetime-local" name="expected_departure" required value="{{ old('expected_departure', now()->format('Y-m-d\TH:i')) }}"
                        class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Expected Arrival (SLA)</label>
                    <input type="datetime-local" name="expected_arrival" required value="{{ old('expected_arrival', now()->addDays(5)->format('Y-m-d\TH:i')) }}"
                        class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Estimated Arrival (ETA)</label>
                    <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival') }}"
                        class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 outline-none" placeholder="Defaults to expected">
                </div>
            </div>
        </div>

        <!-- Cargo Profile -->
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-cyan-400 mb-4 pb-2 border-b border-slate-800 flex items-center">
                <i class="fa-solid fa-microchip mr-2"></i> Electronics Cargo Profile
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Cargo Classification</label>
                    <input type="text" name="cargo_type" required value="{{ old('cargo_type', 'Semiconductor Microchips & GPU Assemblies') }}"
                        class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Total Weight (KG)</label>
                    <input type="number" step="0.01" name="total_weight_kg" required value="{{ old('total_weight_kg', 4500) }}"
                        class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Volume (CBM)</label>
                    <input type="number" step="0.01" name="total_volume_cbm" required value="{{ old('total_volume_cbm', 15.5) }}"
                        class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Declared Value (USD)</label>
                    <input type="number" step="0.01" name="declared_value_usd" value="{{ old('declared_value_usd', 850000) }}"
                        class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 outline-none">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Handling Notes / Cold-Chain Specs</label>
                    <input type="text" name="notes" value="{{ old('notes', 'Anti-static ESD packaging with shock vibration loggers.') }}"
                        class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 outline-none">
                </div>
            </div>
        </div>

        <!-- Cargo Item Lines -->
        <div>
            <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-800">
                <h3 class="text-xs font-bold uppercase tracking-wider text-cyan-400 flex items-center">
                    <i class="fa-solid fa-list-check mr-2"></i> Cargo Component Items
                </h3>
                <button type="button" onclick="addItemRow()" class="px-3 py-1 bg-slate-800 hover:bg-slate-700 text-cyan-300 rounded-lg text-xs font-bold border border-slate-700 flex items-center space-x-1 transition">
                    <i class="fa-solid fa-plus text-[10px]"></i>
                    <span>Add Item Line</span>
                </button>
            </div>

            <div id="itemContainer" class="space-y-3">
                <div class="p-4 rounded-xl bg-[#0a0f1d] border border-slate-800 grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                    <div class="md:col-span-2">
                        <label class="font-semibold text-slate-400 mb-1 block">Component Description</label>
                        <input type="text" name="item_names[]" required value="Wafer Processing Motherboards Gen 6" class="w-full p-2.5 rounded-lg border border-slate-700 bg-[#070b14] text-white">
                    </div>
                    <div>
                        <label class="font-semibold text-slate-400 mb-1 block">Quantity (Units)</label>
                        <input type="number" name="quantities[]" required value="500" class="w-full p-2.5 rounded-lg border border-slate-700 bg-[#070b14] text-white">
                    </div>
                    <div>
                        <label class="font-semibold text-slate-400 mb-1 block">Unit Weight (KG)</label>
                        <input type="number" step="0.01" name="unit_weights[]" required value="9.0" class="w-full p-2.5 rounded-lg border border-slate-700 bg-[#070b14] text-white">
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit Buttons -->
        <div class="pt-4 border-t border-slate-800 flex items-center justify-end space-x-3">
            <a href="{{ route('shipments.index') }}" class="px-5 py-2.5 text-xs font-semibold text-slate-400 hover:text-white bg-slate-800/60 hover:bg-slate-800 border border-slate-700 rounded-xl transition">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 gradient-btn text-slate-950 font-bold text-xs rounded-xl shadow-lg shadow-cyan-500/20 transition">
                Create Manifest & Register Checkpoint
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function addItemRow() {
        const container = document.getElementById('itemContainer');
        const row = document.createElement('div');
        row.className = 'p-4 rounded-xl bg-[#0a0f1d] border border-slate-800 grid grid-cols-1 md:grid-cols-4 gap-3 text-xs relative';
        row.innerHTML = `
            <div class="md:col-span-2">
                <label class="font-semibold text-slate-400 mb-1 block">Component Description</label>
                <input type="text" name="item_names[]" required placeholder="e.g. AMOLED Touch Panels" class="w-full p-2.5 rounded-lg border border-slate-700 bg-[#070b14] text-white">
            </div>
            <div>
                <label class="font-semibold text-slate-400 mb-1 block">Quantity (Units)</label>
                <input type="number" name="quantities[]" required value="100" class="w-full p-2.5 rounded-lg border border-slate-700 bg-[#070b14] text-white">
            </div>
            <div class="flex items-end space-x-2">
                <div class="flex-1">
                    <label class="font-semibold text-slate-400 mb-1 block">Unit Weight (KG)</label>
                    <input type="number" step="0.01" name="unit_weights[]" required value="1.5" class="w-full p-2.5 rounded-lg border border-slate-700 bg-[#070b14] text-white">
                </div>
                <button type="button" onclick="this.closest('.relative').remove()" class="p-2.5 bg-rose-950/80 hover:bg-rose-900 text-rose-400 border border-rose-800 rounded-lg">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </div>
        `;
        container.appendChild(row);
    }
</script>
@endpush
