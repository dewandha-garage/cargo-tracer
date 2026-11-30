@extends('layouts.app')

@section('title', 'Global FX Currency Converter - CargoTrace')
@section('page_title', 'Currency')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-cyan-400 font-mono">Global Intelligence • Foreign Exchange</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-white mt-1">Currency</h1>
            <p class="text-xs text-slate-400">Indicative international exchange rates and cross-border freight FX converter.</p>
        </div>

        <div class="flex items-center space-x-2">
            <a href="{{ route('intelligence.currency', ['refresh' => 1]) }}" class="inline-flex items-center px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-cyan-300 font-semibold text-xs rounded-xl border border-slate-700 transition">
                <i class="fa-solid fa-arrows-rotate mr-2 text-xs"></i> Refresh Rates
            </a>
        </div>
    </div>

    <!-- Alert / Intelligence Banner -->
    <div class="p-4 rounded-2xl glow-card border border-cyan-500/30 bg-gradient-to-r from-cyan-950/40 via-[#0a0f1d] to-[#0a0f1d] flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex items-start space-x-3">
            <span class="w-2 h-2 rounded-full bg-cyan-400 mt-1.5 shrink-0 animate-ping"></span>
            <div>
                <span class="text-[11px] font-mono font-bold uppercase tracking-wider text-cyan-400 block">GLOBAL FX INTELLIGENCE</span>
                <p class="text-xs text-slate-300 mt-0.5">Backend-cached indicative exchange rates for cross-border shipment planning and landed-cost estimation.</p>
            </div>
        </div>
        <div class="flex items-center space-x-2 text-[11px] font-mono text-slate-400 shrink-0">
            <span class="px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-700 text-cyan-300 flex items-center space-x-1.5">
                <i class="fa-solid fa-cloud-arrow-down text-xs"></i>
                <span>{{ $dataSource }}</span>
            </span>
        </div>
    </div>

    <!-- Main 2-Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- Left Column: Interactive FX Converter (5 cols) -->
        <div class="lg:col-span-5 glow-card p-6 rounded-2xl space-y-6">
            <div>
                <h2 class="text-base font-bold text-white flex items-center space-x-2">
                    <i class="fa-solid fa-calculator text-cyan-400"></i>
                    <span>Interactive FX Converter</span>
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">Indicative cross-border trade conversion</p>
            </div>

            <form id="fxForm" method="GET" action="{{ route('intelligence.currency') }}" class="space-y-4">
                <!-- Amount Input -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5 font-mono">Amount</label>
                    <input type="number" step="any" min="0.01" name="amount" id="fxAmount" value="{{ $amount }}"
                        class="w-full text-base font-bold font-mono p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none transition">
                    
                    <!-- Quick Amount Buttons -->
                    <div class="grid grid-cols-4 gap-2 mt-2">
                        @foreach([100, 1000, 10000, 50000] as $preset)
                        <button type="button" onclick="setAmount({{ $preset }})"
                            class="px-2 py-1 text-xs font-mono font-semibold rounded-lg bg-slate-800 hover:bg-cyan-950 hover:text-cyan-300 border border-slate-700/80 text-slate-300 transition text-center">
                            {{ number_format($preset) }}
                        </button>
                        @endforeach
                    </div>
                </div>

                <!-- From & To Currencies -->
                <div class="space-y-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1 font-mono">From Currency</label>
                        <select name="from" id="fromCurrency" class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none">
                            @foreach($supported as $code => $meta)
                            <option value="{{ $code }}" {{ $from === $code ? 'selected' : '' }}>
                                {{ $code }} — {{ $meta['name'] }} ({{ $meta['symbol'] }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Swap Button -->
                    <div class="flex justify-center -my-1">
                        <button type="button" onclick="swapCurrencies()" class="w-8 h-8 rounded-full bg-slate-800 hover:bg-cyan-600 text-slate-300 hover:text-white border border-slate-700 flex items-center justify-center transition shadow-md">
                            <i class="fa-solid fa-arrow-right-arrow-left text-xs"></i>
                        </button>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1 font-mono">To Currency</label>
                        <select name="to" id="toCurrency" class="w-full text-xs p-3 bg-[#0a0f1d] border border-slate-700/80 rounded-xl text-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 outline-none">
                            @foreach($supported as $code => $meta)
                            <option value="{{ $code }}" {{ $to === $code ? 'selected' : '' }}>
                                {{ $code }} — {{ $meta['name'] }} ({{ $meta['symbol'] }})
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl gradient-btn text-slate-950 font-bold text-xs shadow-lg shadow-cyan-500/20 transition flex items-center justify-center space-x-2">
                    <i class="fa-solid fa-calculator text-xs"></i>
                    <span>Calculate Conversion</span>
                </button>
            </form>

            <!-- Indicative Conversion Output Card -->
            <div class="p-5 rounded-2xl bg-gradient-to-br from-[#0c1322] to-[#070b14] border border-cyan-500/40 relative overflow-hidden space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-cyan-400">INDICATIVE CONVERSION OUTPUT</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-950/80 text-emerald-400 border border-emerald-800/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1 animate-pulse"></span>
                        Fresh • Cached
                    </span>
                </div>

                <div class="py-2">
                    <div class="text-2xl sm:text-3xl font-black text-white font-mono tracking-tight flex items-baseline space-x-2">
                        <span class="text-cyan-400 text-lg">{{ $supported[$to]['symbol'] ?? '' }}</span>
                        <span>{{ number_format($convertedAmount, ($to === 'IDR' || $to === 'JPY' || $to === 'KRW') ? 0 : 2, '.', ',') }}</span>
                        <span class="text-xs text-slate-400 font-mono font-bold">{{ $to }}</span>
                    </div>
                    <div class="text-[11px] text-slate-400 font-mono mt-1 space-y-0.5">
                        <p>{{ number_format($amount) }} {{ $from }} → {{ number_format($unitRate, ($to === 'IDR' || $to === 'JPY' || $to === 'KRW') ? 2 : 4) }} {{ $to }}</p>
                        <p class="text-slate-500">Inverse: 1 {{ $to }} = {{ number_format($inverseUnitRate, 6) }} {{ $from }}</p>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-[10px] text-slate-500 font-mono">
                    <span>Last Updated: {{ $lastUpdated }}</span>
                    <span>Delay: ~15m</span>
                </div>

                <!-- Disclaimer Notice -->
                <div class="p-2.5 rounded-xl bg-amber-950/30 border border-amber-800/40 text-[11px] text-amber-200/90 leading-relaxed flex items-start space-x-2">
                    <i class="fa-solid fa-triangle-exclamation text-amber-400 mt-0.5 shrink-0 text-xs"></i>
                    <span><strong>Disclaimer:</strong> Rates provided are indicative foreign exchange benchmarks only, not commercial banking transaction or binding customs settlement quotes.</span>
                </div>
            </div>
        </div>

        <!-- Right Column: Popular Global & Trade Currencies (7 cols) -->
        <div class="lg:col-span-7 glow-card p-6 rounded-2xl space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-800/80">
                <div>
                    <h2 class="text-base font-bold text-white flex items-center space-x-2">
                        <i class="fa-solid fa-coins text-cyan-400"></i>
                        <span>Popular Global & Trade Currencies</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">Click any currency card to set it as your conversion target</p>
                </div>
                <div class="flex items-center space-x-2 text-[10px] font-mono text-slate-400">
                    <span class="px-2 py-0.5 rounded bg-emerald-950/60 text-emerald-400 border border-emerald-800/40">● Fresh • Cached</span>
                    <span>Base: USD</span>
                </div>
            </div>

            <!-- Currency Cards Grid (3 cols x 4 rows) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach($currencyCards as $code => $card)
                <button type="button" onclick="selectTargetCurrency('{{ $code }}')"
                    class="p-3.5 rounded-xl bg-[#0a0f1d] hover:bg-slate-800/80 border {{ $to === $code ? 'border-cyan-400 ring-1 ring-cyan-400/50 bg-cyan-950/20' : 'border-slate-800 hover:border-slate-700' }} transition text-left group">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-black font-mono text-white group-hover:text-cyan-300 transition">{{ $code }}</span>
                        <span class="text-xs font-mono font-bold text-slate-400 group-hover:text-white transition">{{ $card['symbol'] }}</span>
                    </div>
                    <span class="text-[11px] text-slate-400 block truncate mt-0.5">{{ $card['name'] }}</span>
                    <div class="mt-2 pt-2 border-t border-slate-800/60 flex items-baseline justify-between">
                        <span class="text-xs font-mono font-bold text-cyan-300">
                            {{ number_format($card['rate'], ($code === 'IDR' || $code === 'JPY' || $code === 'KRW') ? 2 : 4) }}
                        </span>
                        <span class="text-[9px] font-mono text-slate-500">per USD</span>
                    </div>
                </button>
                @endforeach
            </div>

            <!-- Trade FX Context Box -->
            <div class="p-4 rounded-xl bg-slate-900/60 border border-slate-800 text-xs text-slate-400 space-y-2">
                <div class="flex items-center space-x-2 text-cyan-400 font-bold text-xs">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Cross-Border Logistics FX Utilization</span>
                </div>
                <p class="leading-relaxed">
                    CargoTrace utilizes indicative mid-market exchange rates to convert multimodal landed tariffs, bunker fuel surcharges (BAF), and currency adjustment factors (CAF) across Asian, European, and American corridors.
                </p>
            </div>
        </div>

    </div>
</div>

@push('scripts')
<script>
    function setAmount(val) {
        document.getElementById('fxAmount').value = val;
        document.getElementById('fxForm').submit();
    }

    function swapCurrencies() {
        const fromSel = document.getElementById('fromCurrency');
        const toSel = document.getElementById('toCurrency');
        const temp = fromSel.value;
        fromSel.value = toSel.value;
        toSel.value = temp;
        document.getElementById('fxForm').submit();
    }

    function selectTargetCurrency(code) {
        const toSel = document.getElementById('toCurrency');
        toSel.value = code;
        document.getElementById('fxForm').submit();
    }
</script>
@endpush
@endsection
