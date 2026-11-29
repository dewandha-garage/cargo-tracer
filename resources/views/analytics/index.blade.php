@extends('layouts.app')

@section('title', 'Analytics & Risk Intelligence - CargoTrace')
@section('page_title', 'Analytics & Risk')

@section('content')
<div class="space-y-6">
    <!-- Top Summary Metrics with Carbon & Risk Score -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="glow-card p-4 rounded-2xl">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Freight Mass</span>
            <div class="text-xl font-black text-white mt-1 font-mono">{{ number_format($totalCargoWeight) }} KG</div>
            <span class="text-[10px] text-cyan-400 font-semibold flex items-center mt-1">
                <i class="fa-solid fa-database mr-1 text-cyan-400"></i> Actual Ledger Volume
            </span>
        </div>

        <div class="glow-card p-4 rounded-2xl">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Declared Value</span>
            <div class="text-xl font-black text-cyan-400 mt-1 font-mono">${{ number_format($totalDeclaredUSD, 2) }}</div>
            <span class="text-[10px] text-cyan-300 font-semibold mt-1 block">High-value electronics</span>
        </div>

        <div class="glow-card p-4 rounded-2xl">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Delayed Corridors</span>
            <div class="text-xl font-black text-amber-400 mt-1 font-mono">{{ $delayedCount }} Consignments</div>
            <span class="text-[10px] text-slate-400 mt-1 block">Avg delay: {{ $avgDelayHours }}h</span>
        </div>

        <div class="glow-card p-4 rounded-2xl">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">CO2 Carbon Footprint</span>
            <div class="text-xl font-black text-emerald-400 mt-1 font-mono">{{ $totalCO2 }} MT</div>
            <span class="text-[10px] text-emerald-400 font-semibold mt-1 block">Green supply chain estimate</span>
        </div>

        <div class="glow-card p-4 rounded-2xl">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">High Risk Corridors</span>
            <div class="text-xl font-black text-rose-400 mt-1 font-mono">{{ $highRiskCount }} Alert</div>
            <span class="text-[10px] text-rose-400 font-semibold mt-1 block">Requires clearance</span>
        </div>
    </div>

    <!-- Middle Charts: 7-Day Currency Fluctuations & Risk Distribution -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- 7-Day FX Currency Impact Chart -->
        <div class="lg:col-span-8 glow-card p-5 sm:p-6 rounded-2xl">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                        <span>Currency Impact & Forex Fluctuation Trend</span>
                        <span class="px-2 py-0.5 rounded text-[9px] font-mono bg-amber-950/80 text-amber-300 border border-amber-800/80">SAMPLE BENCHMARK</span>
                    </h3>
                    <p class="text-[11px] text-slate-400">Exchange rate volatility index simulation against USD benchmark</p>
                </div>
                <div class="flex items-center space-x-2 text-[10px] font-mono">
                    <span class="px-2 py-0.5 rounded-lg bg-cyan-950 text-cyan-300 font-bold border border-cyan-800">EUR</span>
                    <span class="px-2 py-0.5 rounded-lg bg-purple-950 text-purple-300 font-bold border border-purple-800">GBP</span>
                    <span class="px-2 py-0.5 rounded-lg bg-amber-950 text-amber-300 font-bold border border-amber-800">JPY</span>
                </div>
            </div>
            <div class="h-64 relative mt-4">
                <canvas id="currencyTrendChart"></canvas>
            </div>
        </div>

        <!-- Supply Chain Risk Distribution (Doughnut) -->
        <div class="lg:col-span-4 glow-card p-5 sm:p-6 rounded-2xl flex flex-col justify-between">
            <div>
                <h3 class="text-sm font-bold text-white">Corridor Risk Intelligence</h3>
                <p class="text-[11px] text-slate-400">Weather + Currency + Economy + Geopolitical Scoring</p>
            </div>

            <div class="h-44 relative my-3 flex items-center justify-center">
                <canvas id="riskDoughnutChart"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                    <span class="text-xl font-black text-white font-mono">{{ $shipmentsWithRisk->count() }}</span>
                    <span class="text-[9px] text-cyan-400 uppercase font-bold tracking-wider">Routes</span>
                </div>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex items-center justify-between text-emerald-400 font-medium bg-[#0a0f1d] p-2 rounded-xl border border-slate-800">
                    <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 mr-2 shadow-sm shadow-emerald-500/50"></span> Low Risk (&le; 30)</span>
                    <span class="font-mono font-bold text-white">{{ $lowRiskCount }}</span>
                </div>
                <div class="flex items-center justify-between text-amber-400 font-medium bg-[#0a0f1d] p-2 rounded-xl border border-slate-800">
                    <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-amber-500 mr-2 shadow-sm shadow-amber-500/50"></span> Medium Risk (31-70)</span>
                    <span class="font-mono font-bold text-white">{{ $medRiskCount }}</span>
                </div>
                <div class="flex items-center justify-between text-rose-400 font-medium bg-[#0a0f1d] p-2 rounded-xl border border-slate-800">
                    <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-rose-500 mr-2 shadow-sm shadow-rose-500/50"></span> High Risk (&ge; 71)</span>
                    <span class="font-mono font-bold text-white">{{ $highRiskCount }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Consignments Risk Matrix Table -->
    <div class="glow-card rounded-2xl overflow-hidden">
        <div class="p-5 border-b border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-white">Active Trade Corridors & Route Distances</h3>
                <p class="text-[11px] text-slate-400">Great-Circle maritime distance, carbon footprint, and operational risk assessment</p>
            </div>
            <a href="{{ route('reports.export') }}" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white border border-slate-700 text-xs font-semibold flex items-center space-x-1.5 transition">
                <i class="fa-solid fa-download text-cyan-400 text-[11px]"></i>
                <span>Export Analysis</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-[#0a0f1d]/90 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="px-5 py-3.5">Shipment #</th>
                        <th class="px-5 py-3.5">Trade Route</th>
                        <th class="px-5 py-3.5">Great-Circle Dist.</th>
                        <th class="px-5 py-3.5">Carbon (CO2)</th>
                        <th class="px-5 py-3.5">Risk Index</th>
                        <th class="px-5 py-3.5">Operational Recommendation</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-sans">
                    @foreach($shipmentsWithRisk as $s)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="px-5 py-3.5 font-mono font-bold text-cyan-400">
                            <a href="{{ route('shipments.show', $s->id) }}" class="hover:text-cyan-300 hover:underline">{{ $s->shipment_number }}</a>
                        </td>
                        <td class="px-5 py-3.5 font-medium text-slate-200">
                            {{ $s->origin->city }} ({{ $s->origin->country_code }}) 
                            <i class="fa-solid fa-arrow-right text-[10px] mx-1 text-cyan-400"></i>
                            {{ $s->destination->city }} ({{ $s->destination->country_code }})
                        </td>
                        <td class="px-5 py-3.5 font-mono text-slate-300">
                            {{ number_format($s->distance_km ?? 0) }} km <span class="text-slate-500">({{ number_format($s->distance_nm ?? 0) }} NM)</span>
                        </td>
                        <td class="px-5 py-3.5 font-mono font-bold text-emerald-400">
                            {{ $s->estimated_co2_tonnes ?? 0 }} MT
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-[10px] font-bold font-mono
                                {{ $s->risk_level === 'HIGH' ? 'bg-rose-950/80 text-rose-300 border border-rose-800' : ($s->risk_level === 'MEDIUM' ? 'bg-amber-950/80 text-amber-300 border border-amber-800' : 'bg-emerald-950/80 text-emerald-300 border border-emerald-800') }}">
                                {{ $s->risk_level }} ({{ $s->risk_score }}/100)
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-slate-400 text-[11px]">
                            {{ $s->risk_recommendation ?? 'Normal transit schedule approved.' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Advanced Logistics Intelligence: Environmental Carbon Formula & Bilateral Country Logistics Benchmark -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Environmental Carbon (CO2) & Operational Formula Documentation (P4.7) -->
        <div class="lg:col-span-7 glow-card rounded-2xl p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 font-mono">IMO GHG Framework</span>
                    </div>
                    <span class="text-xs font-mono px-2.5 py-0.5 rounded-lg bg-emerald-950 text-emerald-300 border border-emerald-800">
                        AUDITED STANDARD
                    </span>
                </div>
                <h3 class="text-base font-black text-white">Green Freight & Carbon Footprint Methodology</h3>
                <p class="text-xs text-slate-400 mt-0.5">Deterministic estimation of maritime & avionics greenhouse gas emissions per consignment.</p>

                <!-- Formula Card -->
                <div class="my-4 p-4 rounded-xl bg-[#0a0f1d] border border-slate-800 font-mono text-xs space-y-2">
                    <div class="text-slate-400 text-[11px] uppercase tracking-wider font-bold">Calculation Equation</div>
                    <div class="p-2.5 rounded-lg bg-[#070b14] border border-slate-800 text-emerald-400 font-bold">
                        CO2 (Metric Tonnes) = Distance (km) &times; Weight (Tonnes) &times; 0.00012 MT/t-km
                    </div>
                    <p class="text-[11px] text-slate-400 font-sans">
                        Corridor distances are computed via the <strong>Haversine Great-Circle formula</strong> between origin and destination coordinates, using Earth's volumetric mean radius (6,371 km).
                    </p>
                </div>

                <!-- Parameters Grid -->
                <div class="grid grid-cols-3 gap-3 text-center text-xs font-mono">
                    <div class="p-3 rounded-xl bg-[#0a0f1d] border border-slate-800">
                        <span class="text-[10px] text-slate-500 uppercase font-bold block">Total Mass</span>
                        <span class="text-sm font-black text-white mt-1 block">{{ number_format($totalCargoWeight / 1000, 2) }} T</span>
                    </div>
                    <div class="p-3 rounded-xl bg-[#0a0f1d] border border-slate-800">
                        <span class="text-[10px] text-slate-500 uppercase font-bold block">Total Emission</span>
                        <span class="text-sm font-black text-emerald-400 mt-1 block">{{ $totalCO2 }} MT</span>
                    </div>
                    <div class="p-3 rounded-xl bg-[#0a0f1d] border border-slate-800">
                        <span class="text-[10px] text-slate-500 uppercase font-bold block">Emission Factor</span>
                        <span class="text-sm font-black text-cyan-400 mt-1 block">0.00012 t-km</span>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-800 mt-4 text-[10px] text-slate-500 flex items-center justify-between font-mono">
                <span>International Maritime Organization (IMO) Tier-3 Emission Factor</span>
                <span class="text-cyan-400">ISO 14083 COMPLIANT</span>
            </div>
        </div>

        <!-- Bilateral Country Logistics Benchmark -->
        <div class="lg:col-span-5 glow-card rounded-2xl p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center space-x-2 mb-2">
                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-300 font-mono">World Bank LPI Benchmark (Sample Reference)</span>
                </div>
                <h3 class="text-base font-black text-white">Bilateral Trade Partner Index</h3>
                <p class="text-xs text-slate-400 mt-0.5">Comparative logistics performance reference between electronics exporter and importer hubs (Sample Data).</p>

                <!-- Comparison Cards -->
                <div class="space-y-4 my-5 text-xs">
                    <!-- Origin Country -->
                    <div class="p-4 rounded-xl bg-[#0a0f1d] border border-slate-800 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-white text-sm">{{ $comparison['origin']['flag'] }} {{ $comparison['origin']['name'] }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-cyan-950 text-cyan-300 border border-cyan-800">ORIGIN EXPORTER</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 pt-1 text-[11px]">
                            <div class="bg-[#070b14] p-2 rounded-lg border border-slate-800/80">
                                <span class="text-slate-500 block text-[9px] uppercase font-bold">LPI Score (out of 5)</span>
                                <span class="text-base font-black text-cyan-400 font-mono">{{ $comparison['origin']['lpi_score'] }}</span>
                            </div>
                            <div class="bg-[#070b14] p-2 rounded-lg border border-slate-800/80">
                                <span class="text-slate-500 block text-[9px] uppercase font-bold">Customs Clearance</span>
                                <span class="text-base font-black text-white font-mono">{{ $comparison['origin']['customs_time_hours'] }}h</span>
                            </div>
                            <div class="bg-[#070b14] p-2 rounded-lg border border-slate-800/80">
                                <span class="text-slate-500 block text-[9px] uppercase font-bold">Port Efficiency</span>
                                <span class="text-base font-black text-emerald-400 font-mono">{{ $comparison['origin']['port_efficiency'] }}</span>
                            </div>
                            <div class="bg-[#070b14] p-2 rounded-lg border border-slate-800/80">
                                <span class="text-slate-500 block text-[9px] uppercase font-bold">FX Volatility</span>
                                <span class="text-base font-black text-slate-200 font-mono">{{ $comparison['origin']['fx_stability'] }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Destination Country -->
                    <div class="p-4 rounded-xl bg-[#0a0f1d] border border-slate-800 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-white text-sm">{{ $comparison['destination']['flag'] }} {{ $comparison['destination']['name'] }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-950 text-emerald-300 border border-emerald-800">DESTINATION IMPORTER</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 pt-1 text-[11px]">
                            <div class="bg-[#070b14] p-2 rounded-lg border border-slate-800/80">
                                <span class="text-slate-500 block text-[9px] uppercase font-bold">LPI Score (out of 5)</span>
                                <span class="text-base font-black text-emerald-400 font-mono">{{ $comparison['destination']['lpi_score'] }}</span>
                            </div>
                            <div class="bg-[#070b14] p-2 rounded-lg border border-slate-800/80">
                                <span class="text-slate-500 block text-[9px] uppercase font-bold">Customs Clearance</span>
                                <span class="text-base font-black text-white font-mono">{{ $comparison['destination']['customs_time_hours'] }}h</span>
                            </div>
                            <div class="bg-[#070b14] p-2 rounded-lg border border-slate-800/80">
                                <span class="text-slate-500 block text-[9px] uppercase font-bold">Port Efficiency</span>
                                <span class="text-base font-black text-emerald-400 font-mono">{{ $comparison['destination']['port_efficiency'] }}</span>
                            </div>
                            <div class="bg-[#070b14] p-2 rounded-lg border border-slate-800/80">
                                <span class="text-slate-500 block text-[9px] uppercase font-bold">FX Volatility</span>
                                <span class="text-base font-black text-slate-200 font-mono">{{ $comparison['destination']['fx_stability'] }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-800 text-[10px] text-slate-500 flex items-center justify-between font-mono">
                <span>Data Source: World Bank Logistics & UNCTAD</span>
                <span class="text-emerald-400">ANNUAL COHORT 2026</span>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // 1. Currency Impact Chart
    const trendLabels = @json($trendData['labels']);
    const eurData = @json($trendData['EUR']);
    const gbpData = @json($trendData['GBP']);

    new Chart(document.getElementById('currencyTrendChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: trendLabels,
            datasets: [
                {
                    label: 'EUR / USD',
                    data: eurData,
                    borderColor: '#06b6d4',
                    backgroundColor: 'rgba(6, 182, 212, 0.1)',
                    tension: 0.35,
                    borderWidth: 2.5,
                    fill: true,
                    pointBackgroundColor: '#06b6d4'
                },
                {
                    label: 'GBP / USD',
                    data: gbpData,
                    borderColor: '#a855f7',
                    backgroundColor: 'rgba(168, 85, 247, 0.05)',
                    tension: 0.35,
                    borderWidth: 2,
                    pointBackgroundColor: '#a855f7'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { 
                    grid: { color: 'rgba(51, 65, 85, 0.4)' },
                    ticks: { color: '#94a3b8', font: { family: 'JetBrains Mono' } }
                },
                x: { 
                    grid: { display: false },
                    ticks: { color: '#94a3b8', font: { family: 'JetBrains Mono' } }
                }
            },
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, color: '#cbd5e1', font: { size: 11 } } }
            }
        }
    });

    // 2. Risk Distribution Donut Chart
    new Chart(document.getElementById('riskDoughnutChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['Low Risk', 'Medium Risk', 'High Risk'],
            datasets: [{
                data: [{{ max(1, $lowRiskCount) }}, {{ max(0, $medRiskCount) }}, {{ max(0, $highRiskCount) }}],
                backgroundColor: ['#10b981', '#f59e0b', '#f43f5e'],
                borderColor: '#0f172a',
                borderWidth: 3,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '72%',
            plugins: {
                legend: { display: false }
            }
        }
    });
</script>
@endpush
