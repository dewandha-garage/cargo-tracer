<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\CurrencyService;
use App\Services\ExternalWeatherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class IntelligenceController extends Controller
{
    public function __construct(
        protected CurrencyService $currencyService,
        protected ExternalWeatherService $weatherService
    ) {}

    /**
     * Global FX Intelligence & Interactive Currency Converter (Slide 9 & UAS Standards)
     */
    public function currency(Request $request)
    {
        $amount = (float) $request->input('amount', 1000);
        if ($amount <= 0) {
            $amount = 1000;
        }

        $from = strtoupper($request->input('from', 'USD'));
        $to = strtoupper($request->input('to', 'IDR'));

        $supported = CurrencyService::SUPPORTED_CURRENCIES;
        if (!isset($supported[$from])) {
            $from = 'USD';
        }
        if (!isset($supported[$to])) {
            $to = 'IDR';
        }

        // Force rate refresh when requested
        if ($request->has('refresh')) {
            Cache::forget('cargotrace_global_fx_rates');
        }

        // Cache rates for 30 minutes to ensure fast response
        $fxData = Cache::remember('cargotrace_global_fx_rates', 1800, function () {
            return $this->currencyService->latest();
        });

        $rates = $fxData['rates'] ?? [];

        // Base in open.er-api is USD
        $fromRateAgainstUsd = isset($rates[$from]) && $rates[$from] > 0
            ? (float) $rates[$from]
            : (isset($supported[$from]['rate_to_usd']) && $supported[$from]['rate_to_usd'] > 0 ? (1 / $supported[$from]['rate_to_usd']) : 1.0);

        $toRateAgainstUsd = isset($rates[$to]) && $rates[$to] > 0
            ? (float) $rates[$to]
            : (isset($supported[$to]['rate_to_usd']) && $supported[$to]['rate_to_usd'] > 0 ? (1 / $supported[$to]['rate_to_usd']) : 1.0);

        // Cross-rate calculation: Amount in FROM -> USD -> TO
        $convertedAmount = ($fromRateAgainstUsd > 0) ? ($amount / $fromRateAgainstUsd) * $toRateAgainstUsd : $amount;
        $unitRate = ($fromRateAgainstUsd > 0) ? ($toRateAgainstUsd / $fromRateAgainstUsd) : 1.0;
        $inverseUnitRate = ($unitRate > 0) ? (1 / $unitRate) : 0;

        // Build 12 popular currency cards
        $currencyCards = [];
        foreach ($supported as $code => $meta) {
            $rateValue = isset($rates[$code]) && $rates[$code] > 0
                ? (float) $rates[$code]
                : (1 / ($meta['rate_to_usd'] > 0 ? $meta['rate_to_usd'] : 1.0));

            $currencyCards[$code] = [
                'code' => $code,
                'name' => $meta['name'],
                'symbol' => $meta['symbol'],
                'rate' => $rateValue,
            ];
        }

        $lastUpdated = $fxData['time_last_update_utc'] ?? now()->format('d M Y, H:i');
        $isFallback = $fxData['is_fallback'] ?? false;
        $dataSource = $fxData['data_source_label'] ?? ($isFallback ? 'Static Benchmark Fallback (Simulated / Offline)' : 'Live Open Exchange Rates API');

        return view('intelligence.currency', compact(
            'amount', 'from', 'to', 'convertedAmount', 'unitRate', 'inverseUnitRate',
            'supported', 'currencyCards', 'lastUpdated', 'isFallback', 'dataSource'
        ));
    }

    /**
     * Global Maritime, Freight & Storm Alerts News Intelligence
     */
    public function news(Request $request)
    {
        $category = $request->query('category', 'all');
        $search = $request->query('search', '');

        $allNews = [
            [
                'id' => 1,
                'title' => 'Malacca Strait Transit Alert: Port Authorities Enforce Speed Limits Amid Severe Monsoonal Squalls',
                'category' => 'Weather Alert',
                'severity' => 'WARNING',
                'badge_color' => 'amber',
                'source' => 'Maritime Security & Coast Guard Bulletin',
                'timestamp' => '15 mins ago',
                'corridor' => 'Batam - Singapore - Malacca Strait',
                'summary' => 'Monsoon troughs over the Riau Archipelago and Singapore Strait have induced squall lines with gusts peaking at 48 knots. Vessel traffic services (VTS) have imposed dynamic spacing intervals. Electronics container feeder transits between Batam Batu Ampar and Jurong Port face 4 to 8-hour tidal wait times.',
                'impact' => 'Feeder Vessel Delay: +6.5 Hours',
                'key_metrics' => ['Wind Speed: 48 kts', 'Wave Height: 3.2m', 'Visibility: 1.8 NM'],
            ],
            [
                'id' => 2,
                'title' => 'Red Sea & Bab-el-Mandeb Security Protocol: Major Ocean Carriers Reaffirm Cape of Good Hope Routing',
                'category' => 'Maritime Security',
                'severity' => 'CRITICAL',
                'badge_color' => 'rose',
                'source' => 'Lloyd\'s Maritime Intelligence',
                'timestamp' => '1 hour ago',
                'corridor' => 'East Asia - North Europe / Mediterranean',
                'summary' => 'Container liners operating ultra-large container vessels (ULCV) carrying European-bound semiconductor modules have reinforced diversion protocols via the Cape of Good Hope. Average transit voyages are extended by 10 to 14 days, with contingency air-freight transfers peaking out of Dubai and Singapore.',
                'impact' => 'Voyage Duration: +10-14 Days',
                'key_metrics' => ['Corridor Deviation: +3,500 NM', 'Bunker Surcharge: +$450/FEU', 'Insurance Premium: Elevated'],
            ],
            [
                'id' => 3,
                'title' => 'Shanghai Yangshan Deep-Water Port: Automated Terminal 4 Sets Record Turnaround for Semiconductor Cargo',
                'category' => 'Port Operations',
                'severity' => 'INFO',
                'badge_color' => 'emerald',
                'source' => 'East Asian Port Authorities Network',
                'timestamp' => '3 hours ago',
                'corridor' => 'Shanghai - Trans-Pacific Gateway',
                'summary' => 'Yangshan Automated Phase IV terminal has cleared berth queues for AI GPU and high-density memory chip exports following implementation of AI-driven crane scheduling. Average vessel dwell time has decreased by 18%, ensuring on-schedule trans-Pacific departures toward the US West Coast.',
                'impact' => 'Berth Turnaround: Accelerated (-18% dwell)',
                'key_metrics' => ['Berth Occupancy: 82%', 'Crane Moves/Hr: 34.2', 'Customs Pre-Clearance: Active'],
            ],
            [
                'id' => 4,
                'title' => 'Panama Canal Authority (ACP) Restores Maximum Draft Slots as Gatun Lake Water Reserves Normalize',
                'category' => 'Infrastructure',
                'severity' => 'INFO',
                'badge_color' => 'cyan',
                'source' => 'Panama Canal Commercial Operations',
                'timestamp' => '5 hours ago',
                'corridor' => 'East Asia - US East Coast / Gulf',
                'summary' => 'Seasonal rainfall over the Chagres river basin has enabled ACP to restore maximum vessel drafts to 49.5 feet (15.09m) for Neopanamax container vessels. Booking auctions have stabilized, allowing container vessels carrying Asian tech consumer products to avoid alternative intermodal rail land-bridges.',
                'impact' => 'Draft Capacity: 49.5 ft Restored',
                'key_metrics' => ['Daily Transits: 36 Vessels', 'Lake Elevation: 86.8 ft', 'Waiting Queue: 18 vessels (Normal)'],
            ],
            [
                'id' => 5,
                'title' => 'Typhoon Alert: Severe Tropical Cyclone Tracking Westward in Philippine Sea Near Luzon Strait',
                'category' => 'Extreme Weather',
                'severity' => 'CRITICAL',
                'badge_color' => 'rose',
                'source' => 'Joint Typhoon Warning Center (JTWC)',
                'timestamp' => '6 hours ago',
                'corridor' => 'Taiwan - Hong Kong - South China Sea',
                'summary' => 'A Category 3 tropical cyclone is generating sustained maximum winds of 95 knots with significant wave heights approaching 7.5 meters across the Bashi Channel. Container vessels bound from Kaohsiung and Hong Kong toward Southeast Asian hubs are altering courses eastward of the Philippines.',
                'impact' => 'Route Divergence: +18 Hours Transit',
                'key_metrics' => ['Sustained Winds: 95 kts', 'Significant Waves: 7.5m', 'Pressure: 958 hPa'],
            ],
            [
                'id' => 6,
                'title' => 'North Sea Gateway Status: Rotterdam & Hamburg Terminals Implement Intermodal Buffer Stacking',
                'category' => 'Port Operations',
                'severity' => 'WARNING',
                'badge_color' => 'amber',
                'source' => 'Port of Rotterdam Logistics Directorate',
                'timestamp' => '8 hours ago',
                'corridor' => 'Rotterdam / Hamburg - European Hinterland',
                'summary' => 'High container yard density at Maasvlakte II has triggered automated off-dock buffer yard transfers to facilitate customs clearance for automotive electronics and battery packs. Rail shuttles into southern Germany and Central Europe are prioritizing high-value cargo.',
                'impact' => 'Yard Density: 87% (Managed via Rail)',
                'key_metrics' => ['Truck Gate Wait: 42 mins', 'Rail Shuttle On-Time: 94%', 'Barge Congestion: Low'],
            ],
            [
                'id' => 7,
                'title' => 'Global Air Cargo Demand Index: High-Value Semiconductor Transits Surge 14% Ahead of Peak Consumer Season',
                'category' => 'Air Freight',
                'severity' => 'INFO',
                'badge_color' => 'cyan',
                'source' => 'IATA World Air Cargo Monitor',
                'timestamp' => '12 hours ago',
                'corridor' => 'Taipei / Incheon - Frankfurt / Dallas',
                'summary' => 'Global air cargo capacity utilization for temperature-controlled high-tech pallets has climbed 14% month-on-month. Tier-1 silicon manufacturers are utilizing dedicated freighter capacity to bypass ocean bottlenecks, maintaining zero factory downtime across European assembly plants.',
                'impact' => 'Air Capacity: High Demand (91% load)',
                'key_metrics' => ['Air Cargo Load Factor: 91%', 'Temp-Control Reliability: 99.8%', 'Spot Rate Index: Stable'],
            ],
            [
                'id' => 8,
                'title' => 'Tanjung Priok & Batu Ampar Green Lane: Indonesia Implements Synchronized National Logistics Ecosystem (NLE)',
                'category' => 'Customs & Trade',
                'severity' => 'INFO',
                'badge_color' => 'emerald',
                'source' => 'Indonesian Ministry of Transportation & Customs',
                'timestamp' => '14 hours ago',
                'corridor' => 'Jakarta - Batam - Regional ASEAN Hubs',
                'summary' => 'Implementation of the synchronized single-submission NLE at Tanjung Priok Container Terminal 1 and Batam Batu Ampar has slashed physical customs inspection times for bonded electronics cargo from 2.8 days to under 4 hours, significantly improving on-time regional feeder dispatches.',
                'impact' => 'Customs Clearance: < 4 Hours (Green Lane)',
                'key_metrics' => ['Physical Inspection: -65%', 'Digital Gate In: 100%', 'Feeder Turnaround: Optimal'],
            ],
        ];

        // Filter by category
        if ($category !== 'all') {
            $allNews = array_filter($allNews, function ($item) use ($category) {
                return strtolower($item['category']) === strtolower($category);
            });
        }

        // Filter by search query
        if (!empty($search)) {
            $searchLower = strtolower($search);
            $allNews = array_filter($allNews, function ($item) use ($searchLower) {
                return str_contains(strtolower($item['title']), $searchLower)
                    || str_contains(strtolower($item['summary']), $searchLower)
                    || str_contains(strtolower($item['corridor']), $searchLower);
            });
        }

        return view('intelligence.news', [
            'news' => array_values($allNews),
            'selectedCategory' => $category,
            'searchQuery' => $search,
            'totalCount' => count($allNews),
        ]);
    }

    /**
     * Global Marine & Gateway Port Weather Telemetry
     */
    public function weather(Request $request)
    {
        $search = $request->query('search', '');
        $region = $request->query('region', 'all');

        $ports = [
            [
                'name' => 'Batu Ampar Port, Batam',
                'country' => 'Indonesia',
                'flag' => '🇮🇩',
                'code' => 'ID-BTH',
                'region' => 'southeast_asia',
                'latitude' => 1.1593,
                'longitude' => 104.0044,
                'timezone' => 'Asia/Jakarta (UTC+7)',
                'role' => 'Electronics Feeder Gateway & Bonded Hub',
            ],
            [
                'name' => 'Tanjung Priok, Jakarta',
                'country' => 'Indonesia',
                'flag' => '🇮🇩',
                'code' => 'ID-TPP',
                'region' => 'southeast_asia',
                'latitude' => -6.1028,
                'longitude' => 106.8833,
                'timezone' => 'Asia/Jakarta (UTC+7)',
                'role' => 'Principal National Gateway & Container Port',
            ],
            [
                'name' => 'Tanjung Perak, Surabaya',
                'country' => 'Indonesia',
                'flag' => '🇮🇩',
                'code' => 'ID-SUB',
                'region' => 'southeast_asia',
                'latitude' => -7.1989,
                'longitude' => 112.7339,
                'timezone' => 'Asia/Jakarta (UTC+7)',
                'role' => 'Eastern Indonesia Logistics Hub',
            ],
            [
                'name' => 'Port of Singapore',
                'country' => 'Singapore',
                'flag' => '🇸🇬',
                'code' => 'SG-SIN',
                'region' => 'southeast_asia',
                'latitude' => 1.29027,
                'longitude' => 103.851959,
                'timezone' => 'Asia/Singapore (UTC+8)',
                'role' => 'Premier Global Maritime Transshipment Megahub',
            ],
            [
                'name' => 'Shanghai Yangshan Port',
                'country' => 'China',
                'flag' => '🇨🇳',
                'code' => 'CN-SHA',
                'region' => 'east_asia',
                'latitude' => 30.6300,
                'longitude' => 122.0600,
                'timezone' => 'Asia/Shanghai (UTC+8)',
                'role' => 'World Largest Container Port & Silicon Hub',
            ],
            [
                'name' => 'Busan New Port',
                'country' => 'South Korea',
                'flag' => '🇰🇷',
                'code' => 'KR-PUS',
                'region' => 'east_asia',
                'latitude' => 35.0780,
                'longitude' => 128.8350,
                'timezone' => 'Asia/Seoul (UTC+9)',
                'role' => 'Northeast Asia Transshipment & Tech Hub',
            ],
            [
                'name' => 'Tokyo International Port',
                'country' => 'Japan',
                'flag' => '🇯🇵',
                'code' => 'JP-TYO',
                'region' => 'east_asia',
                'latitude' => 35.6178,
                'longitude' => 139.7900,
                'timezone' => 'Asia/Tokyo (UTC+9)',
                'role' => 'High-Precision Electronics & Industrial Terminal',
            ],
            [
                'name' => 'Port of Rotterdam',
                'country' => 'Netherlands',
                'flag' => '🇳🇱',
                'code' => 'NL-RTM',
                'region' => 'europe',
                'latitude' => 51.9244,
                'longitude' => 4.4777,
                'timezone' => 'Europe/Amsterdam (UTC+1)',
                'role' => 'Largest European Gateway & Automated Terminal Hub',
            ],
            [
                'name' => 'Port of Hamburg',
                'country' => 'Germany',
                'flag' => '🇩🇪',
                'code' => 'DE-HAM',
                'region' => 'europe',
                'latitude' => 53.5458,
                'longitude' => 9.9678,
                'timezone' => 'Europe/Berlin (UTC+1)',
                'role' => 'Northern European Rail & Intermodal Railhead',
            ],
            [
                'name' => 'Port of Los Angeles',
                'country' => 'United States',
                'flag' => '🇺🇸',
                'code' => 'US-LAX',
                'region' => 'north_america',
                'latitude' => 33.7432,
                'longitude' => -118.2673,
                'timezone' => 'America/Los_Angeles (UTC-8)',
                'role' => 'US Gateway for Pacific Semiconductor Imports',
            ],
            [
                'name' => 'Port of Jebel Ali, Dubai',
                'country' => 'United Arab Emirates',
                'flag' => '🇦🇪',
                'code' => 'AE-JEA',
                'region' => 'middle_east',
                'latitude' => 25.0112,
                'longitude' => 55.0617,
                'timezone' => 'Asia/Dubai (UTC+4)',
                'role' => 'Middle Eastern Multimodal Sea-Air Hub',
            ],
        ];

        // Cache weather telemetry for 15 minutes to respect API rate limits
        $weatherData = Cache::remember('cargotrace_global_weather_telemetry', 900, function () use ($ports) {
            $data = [];
            foreach ($ports as $port) {
                $wx = $this->weatherService->getWeather($port['latitude'], $port['longitude']);

                $wind = $wx['wind_speed_kmh'] ?? 15;
                if ($wind > 55) {
                    $status = 'GALE WARNING';
                    $statusColor = 'rose';
                    $wave = '3.5 - 5.0m (Rough)';
                } elseif ($wind > 35) {
                    $status = 'MODERATE SWELL';
                    $statusColor = 'amber';
                    $wave = '1.8 - 3.0m (Moderate)';
                } else {
                    $status = 'OPTIMAL';
                    $statusColor = 'emerald';
                    $wave = '0.5 - 1.2m (Calm)';
                }

                $data[$port['code']] = array_merge($port, [
                    'weather' => $wx,
                    'sea_status' => $status,
                    'sea_color' => $statusColor,
                    'wave_state' => $wave,
                ]);
            }
            return $data;
        });

        // Filter by region
        if ($region !== 'all') {
            $weatherData = array_filter($weatherData, fn($item) => $item['region'] === $region);
        }

        // Filter by search
        if (!empty($search)) {
            $searchLower = strtolower($search);
            $weatherData = array_filter($weatherData, function ($item) use ($searchLower) {
                return str_contains(strtolower($item['name']), $searchLower)
                    || str_contains(strtolower($item['country']), $searchLower)
                    || str_contains(strtolower($item['code']), $searchLower);
            });
        }

        return view('intelligence.weather', [
            'hubs' => array_values($weatherData),
            'selectedRegion' => $region,
            'searchQuery' => $search,
            'totalCount' => count($weatherData),
        ]);
    }
}
