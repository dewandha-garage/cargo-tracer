<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\ShipmentException;
use App\Models\Notification;
use App\Models\AuditLog;
use App\Services\DistanceService;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $distanceService = new DistanceService();

        // 1. SEED USERS (Admin, Operator, Customers)
        $admin = User::firstOrCreate(
            ['email' => 'admin@cargotrace.com'],
            [
                'name' => 'Alexander Vance',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'company_name' => 'CargoTrace Global Operations HQ',
                'phone' => '+1 (555) 019-2831',
            ]
        );

        $operator = User::firstOrCreate(
            ['email' => 'operator@cargotrace.com'],
            [
                'name' => 'Marcus Chen',
                'password' => Hash::make('password123'),
                'role' => 'operator',
                'company_name' => 'CargoTrace Port Operations Hub',
                'phone' => '+86 755 8389 4410',
            ]
        );

        $customer1 = User::firstOrCreate(
            ['email' => 'techcorp@client.com'],
            [
                'name' => 'TechCorp Semiconductor Logistics',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'company_name' => 'TechCorp Global Microelectronics Ltd.',
                'phone' => '+1 (408) 555-0149',
            ]
        );

        $customer2 = User::firstOrCreate(
            ['email' => 'nexuselec@client.com'],
            [
                'name' => 'Nexus Consumer Devices',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'company_name' => 'Nexus Hardware Solutions Inc.',
                'phone' => '+62 21 520 8900',
            ]
        );

        // 2. SEED CARRIERS
        $carriers = [
            [
                'name' => 'Maersk High-Tech Logistics',
                'code' => 'MAEU',
                'type' => 'SEA',
                'contact_email' => 'hightech@maersk.com',
                'contact_phone' => '+45 33 63 33 63',
                'is_active' => true,
            ],
            [
                'name' => 'Cathay Pacific Cargo Express',
                'code' => 'CPA',
                'type' => 'AIR',
                'contact_email' => 'cargo@cathaypacific.com',
                'contact_phone' => '+852 2747 7222',
                'is_active' => true,
            ],
            [
                'name' => 'DHL Global Forwarding Tech',
                'code' => 'DHLA',
                'type' => 'EXPRESS',
                'contact_email' => 'specialized@dhl.com',
                'contact_phone' => '+49 228 1820',
                'is_active' => true,
            ],
            [
                'name' => 'Evergreen Marine Semiconductor Line',
                'code' => 'EGLV',
                'type' => 'SEA',
                'contact_email' => 'electronics@evergreen-marine.com',
                'contact_phone' => '+886 2 2501 1211',
                'is_active' => true,
            ],
            [
                'name' => 'Nippon Cargo Airlines (NCA Tech)',
                'code' => 'NCA',
                'type' => 'AIR',
                'contact_email' => 'ops@nca.aero',
                'contact_phone' => '+81 3 5757 7700',
                'is_active' => true,
            ],
            [
                'name' => 'Singapore Airlines Cargo Tech',
                'code' => 'SQC',
                'type' => 'AIR',
                'contact_email' => 'cargo@singaporeair.com',
                'contact_phone' => '+65 6542 5588',
                'is_active' => true,
            ],
            [
                'name' => 'HMM Pacific Smart Matrix',
                'code' => 'HMM',
                'type' => 'SEA',
                'contact_email' => 'pacific@hmm21.com',
                'contact_phone' => '+82 2 3706 5114',
                'is_active' => true,
            ],
        ];

        $carrierModels = [];
        foreach ($carriers as $c) {
            $carrierModels[$c['code']] = Carrier::updateOrCreate(['code' => $c['code']], $c);
        }

        // 3. SEED 16 GLOBAL PORTS & AIRPORTS
        $locations = [
            [
                'name' => 'Port of Shenzhen (Yantian Container Terminal)',
                'code' => 'CNSZX',
                'type' => 'PORT',
                'city' => 'Shenzhen',
                'country' => 'China',
                'country_code' => 'CN',
                'latitude' => 22.5833,
                'longitude' => 114.2833,
                'timezone' => 'Asia/Shanghai',
            ],
            [
                'name' => 'Taiwan Taoyuan International Airport (Hsinchu Tech Hub)',
                'code' => 'TPE',
                'type' => 'AIRPORT',
                'city' => 'Taipei',
                'country' => 'Taiwan',
                'country_code' => 'TW',
                'latitude' => 25.0797,
                'longitude' => 121.2342,
                'timezone' => 'Asia/Taipei',
            ],
            [
                'name' => 'Tokyo Narita Air Cargo Center',
                'code' => 'NRT',
                'type' => 'AIRPORT',
                'city' => 'Tokyo',
                'country' => 'Japan',
                'country_code' => 'JP',
                'latitude' => 35.7647,
                'longitude' => 140.3863,
                'timezone' => 'Asia/Tokyo',
            ],
            [
                'name' => 'Port of Singapore (PSA Horizon Gateway)',
                'code' => 'SGSIN',
                'type' => 'PORT',
                'city' => 'Singapore',
                'country' => 'Singapore',
                'country_code' => 'SG',
                'latitude' => 1.2644,
                'longitude' => 103.8200,
                'timezone' => 'Asia/Singapore',
            ],
            [
                'name' => 'Port of Tanjung Priok (NPCT1 Jakarta)',
                'code' => 'IDJKT',
                'type' => 'PORT',
                'city' => 'Jakarta',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'latitude' => -6.1030,
                'longitude' => 106.8825,
                'timezone' => 'Asia/Jakarta',
            ],
            [
                'name' => 'Port of Rotterdam (Maasvlakte 2)',
                'code' => 'NLRTM',
                'type' => 'PORT',
                'city' => 'Rotterdam',
                'country' => 'Netherlands',
                'country_code' => 'NL',
                'latitude' => 51.9567,
                'longitude' => 4.0200,
                'timezone' => 'Europe/Amsterdam',
            ],
            [
                'name' => 'Port of Los Angeles (Pier 400)',
                'code' => 'USLAX',
                'type' => 'PORT',
                'city' => 'Los Angeles',
                'country' => 'United States',
                'country_code' => 'US',
                'latitude' => 33.7288,
                'longitude' => -118.2620,
                'timezone' => 'America/Los_Angeles',
            ],
            [
                'name' => 'Frankfurt CargoCity South Hub',
                'code' => 'FRA',
                'type' => 'AIRPORT',
                'city' => 'Frankfurt',
                'country' => 'Germany',
                'country_code' => 'DE',
                'latitude' => 50.0379,
                'longitude' => 8.5622,
                'timezone' => 'Europe/Berlin',
            ],
            [
                'name' => 'Incheon International Airport Cargo Terminal',
                'code' => 'ICN',
                'type' => 'AIRPORT',
                'city' => 'Seoul / Incheon',
                'country' => 'South Korea',
                'country_code' => 'KR',
                'latitude' => 37.4602,
                'longitude' => 126.4407,
                'timezone' => 'Asia/Seoul',
            ],
            [
                'name' => 'Hong Kong International Airport (SuperTerminal 1)',
                'code' => 'HKG',
                'type' => 'AIRPORT',
                'city' => 'Hong Kong',
                'country' => 'Hong Kong',
                'country_code' => 'HK',
                'latitude' => 22.3080,
                'longitude' => 113.9185,
                'timezone' => 'Asia/Hong_Kong',
            ],
            [
                'name' => 'Port of Busan (New Port Container Terminal)',
                'code' => 'KRPUS',
                'type' => 'PORT',
                'city' => 'Busan',
                'country' => 'South Korea',
                'country_code' => 'KR',
                'latitude' => 35.0761,
                'longitude' => 128.8286,
                'timezone' => 'Asia/Seoul',
            ],
            [
                'name' => 'Port of Long Beach (Middle Harbor Terminal)',
                'code' => 'USLGB',
                'type' => 'PORT',
                'city' => 'Long Beach',
                'country' => 'United States',
                'country_code' => 'US',
                'latitude' => 33.7542,
                'longitude' => -118.2165,
                'timezone' => 'America/Los_Angeles',
            ],
            [
                'name' => 'Dubai Cargo Mega Terminal',
                'code' => 'DXB',
                'type' => 'AIRPORT',
                'city' => 'Dubai',
                'country' => 'United Arab Emirates',
                'country_code' => 'AE',
                'latitude' => 25.2532,
                'longitude' => 55.3657,
                'timezone' => 'Asia/Dubai',
            ],
            [
                'name' => 'London Heathrow World Cargo Centre',
                'code' => 'LHR',
                'type' => 'AIRPORT',
                'city' => 'London',
                'country' => 'United Kingdom',
                'country_code' => 'GB',
                'latitude' => 51.4700,
                'longitude' => -0.4543,
                'timezone' => 'Europe/London',
            ],
            [
                'name' => 'Amsterdam Schiphol European Cargo Gate',
                'code' => 'AMS',
                'type' => 'AIRPORT',
                'city' => 'Amsterdam',
                'country' => 'Netherlands',
                'country_code' => 'NL',
                'latitude' => 52.3105,
                'longitude' => 4.7683,
                'timezone' => 'Europe/Amsterdam',
            ],
            [
                'name' => 'Port of Kaohsiung (Intercontinental Terminal)',
                'code' => 'KHH',
                'type' => 'PORT',
                'city' => 'Kaohsiung',
                'country' => 'Taiwan',
                'country_code' => 'TW',
                'latitude' => 22.6163,
                'longitude' => 120.2810,
                'timezone' => 'Asia/Taipei',
            ],
        ];

        $locModels = [];
        foreach ($locations as $l) {
            $locModels[$l['code']] = Location::updateOrCreate(['code' => $l['code']], $l);
        }

        // Helper to calculate distance
        $calcDist = function ($origCode, $destCode) use ($locModels, $distanceService) {
            $o = $locModels[$origCode];
            $d = $locModels[$destCode];
            return [
                'km' => $distanceService->calculate($o->latitude, $o->longitude, $d->latitude, $d->longitude),
                'nm' => $distanceService->calculateNauticalMiles($o->latitude, $o->longitude, $d->latitude, $d->longitude),
            ];
        };

        $now = Carbon::now();

        // 4. SEED 18 SHIPMENTS ACROSS GLOBAL LANES
        $shipmentsData = [
            // 1: EUR - Sea Cargo (Shenzhen -> Rotterdam) [IN_TRANSIT, Delayed]
            [
                'shipment_number' => 'CTX-2026-9812A',
                'customer_id' => $customer1->id,
                'carrier_code' => 'MAEU',
                'orig' => 'CNSZX',
                'dest' => 'NLRTM',
                'cargo_type' => 'AI Accelerator Processors & Server Motherboards',
                'weight' => 14850.00,
                'volume' => 42.50,
                'val_usd' => 2450000.00,
                'currency' => 'EUR',
                'rate' => 1.085,
                'freight' => 38500.00,
                'insurance' => 12400.00,
                'customs' => 45600.00,
                'total' => 96500.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['days' => 14],
                'arr_add' => ['days' => 2],
                'delayed' => true,
                'delay_h' => 72,
                'delay_sev' => 'HIGH',
                'delay_rsn' => 'Port customs audit inspection and transit congestion at Suez canal corridor.',
                'risk_sc' => 78,
                'risk_lv' => 'HIGH',
                'risk_rec' => 'Supplementary export classification documentation required for Rotterdam customs.',
                'co2' => 18.25,
                'lat' => 31.2000,
                'lng' => 32.3000,
                'speed' => 18.6,
                'heading' => 315.0,
            ],

            // 2: IDR - Air Cargo (Taipei -> Jakarta) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-5541B',
                'customer_id' => $customer2->id,
                'carrier_code' => 'CPA',
                'orig' => 'TPE',
                'dest' => 'IDJKT',
                'cargo_type' => 'Flagship Smartphone OLED Displays & Lithium Packs',
                'weight' => 4200.00,
                'volume' => 14.80,
                'val_usd' => 890000.00,
                'currency' => 'IDR',
                'rate' => 0.000063,
                'freight' => 345000000.00,
                'insurance' => 85000000.00,
                'customs' => 125000000.00,
                'total' => 555000000.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['hours' => 18],
                'arr_add' => ['hours' => 4],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 22,
                'risk_lv' => 'LOW',
                'risk_rec' => 'Corridor atmospheric and clearance parameters optimal.',
                'co2' => 6.40,
                'lat' => 4.2105,
                'lng' => 108.5200,
                'speed' => 475.0,
                'heading' => 195.0,
            ],

            // 3: JPY - Air Express (Tokyo -> Frankfurt) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-7720J',
                'customer_id' => $customer1->id,
                'carrier_code' => 'NCA',
                'orig' => 'NRT',
                'dest' => 'FRA',
                'cargo_type' => 'Precision Robot Sensor ICs & Optical Transceivers',
                'weight' => 2800.00,
                'volume' => 9.50,
                'val_usd' => 1200000.00,
                'currency' => 'JPY',
                'rate' => 0.0067,
                'freight' => 4200000.00,
                'insurance' => 1100000.00,
                'customs' => 1800000.00,
                'total' => 7100000.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['hours' => 12],
                'arr_add' => ['hours' => 3],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 34,
                'risk_lv' => 'MEDIUM',
                'risk_rec' => 'Minor jet-stream turbulence over northern corridor; transit schedule intact.',
                'co2' => 12.10,
                'lat' => 52.5000,
                'lng' => 45.3000,
                'speed' => 490.0,
                'heading' => 280.0,
            ],

            // 4: USD - Sea Freight (Taipei -> Los Angeles) [DELIVERED]
            [
                'shipment_number' => 'CTX-2026-3390C',
                'customer_id' => $customer1->id,
                'carrier_code' => 'EGLV',
                'orig' => 'TPE',
                'dest' => 'USLAX',
                'cargo_type' => '3nm Silicon Wafers & Microcontroller ICs',
                'weight' => 8400.00,
                'volume' => 22.00,
                'val_usd' => 5200000.00,
                'currency' => 'USD',
                'rate' => 1.0,
                'freight' => 52000.00,
                'insurance' => 26000.00,
                'customs' => 64000.00,
                'total' => 142000.00,
                'status' => 'DELIVERED',
                'dep_sub' => ['days' => 20],
                'arr_add' => ['days' => -2],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 12,
                'risk_lv' => 'LOW',
                'risk_rec' => 'Terminal milestone concluded successfully.',
                'co2' => 15.60,
                'lat' => 33.7288,
                'lng' => -118.2620,
                'speed' => 0.0,
                'heading' => 0.0,
            ],

            // 5: USD - Air Freight (Incheon -> Shenzhen) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-1188K',
                'customer_id' => $customer1->id,
                'carrier_code' => 'CPA',
                'orig' => 'ICN',
                'dest' => 'CNSZX',
                'cargo_type' => 'High-Bandwidth Memory (HBM3e) Silicon Dies',
                'weight' => 3100.00,
                'volume' => 11.20,
                'val_usd' => 3800000.00,
                'currency' => 'USD',
                'rate' => 1.0,
                'freight' => 28500.00,
                'insurance' => 19000.00,
                'customs' => 32000.00,
                'total' => 79500.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['hours' => 6],
                'arr_add' => ['hours' => 2],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 25,
                'risk_lv' => 'LOW',
                'risk_rec' => 'Optimal express routing across East China Sea.',
                'co2' => 4.20,
                'lat' => 29.5000,
                'lng' => 120.8000,
                'speed' => 495.0,
                'heading' => 210.0,
            ],

            // 6: EUR - Air Cargo (Frankfurt -> Incheon) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-4421E',
                'customer_id' => $customer1->id,
                'carrier_code' => 'DHLA',
                'orig' => 'FRA',
                'dest' => 'ICN',
                'cargo_type' => 'Extreme Ultraviolet (EUV) Lithography Lens Modules',
                'weight' => 5400.00,
                'volume' => 18.50,
                'val_usd' => 8400000.00,
                'currency' => 'EUR',
                'rate' => 1.085,
                'freight' => 64000.00,
                'insurance' => 42000.00,
                'customs' => 88000.00,
                'total' => 194000.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['hours' => 8],
                'arr_add' => ['hours' => 5],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 38,
                'risk_lv' => 'MEDIUM',
                'risk_rec' => 'High-value laser optics under nitrogen pressurization monitoring.',
                'co2' => 14.80,
                'lat' => 54.2000,
                'lng' => 58.4000,
                'speed' => 510.0,
                'heading' => 85.0,
            ],

            // 7: USD - Transpacific Sea Line (Busan -> Long Beach) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-8832P',
                'customer_id' => $customer2->id,
                'carrier_code' => 'HMM',
                'orig' => 'KRPUS',
                'dest' => 'USLGB',
                'cargo_type' => 'Solid-State EV Battery Cells & Power Modules',
                'weight' => 28500.00,
                'volume' => 85.00,
                'val_usd' => 4100000.00,
                'currency' => 'USD',
                'rate' => 1.0,
                'freight' => 62000.00,
                'insurance' => 24500.00,
                'customs' => 51000.00,
                'total' => 137500.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['days' => 8],
                'arr_add' => ['days' => 5],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 29,
                'risk_lv' => 'LOW',
                'risk_rec' => 'Mid-Pacific calm waters; ETA verified on target.',
                'co2' => 22.40,
                'lat' => 36.4000,
                'lng' => 178.5000,
                'speed' => 19.5,
                'heading' => 95.0,
            ],

            // 8: EUR - Maritime Corridor (Hong Kong -> Rotterdam) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-6619H',
                'customer_id' => $customer1->id,
                'carrier_code' => 'MAEU',
                'orig' => 'HKG',
                'dest' => 'NLRTM',
                'cargo_type' => 'High-Power GaN Semiconductor Power Inverters',
                'weight' => 18900.00,
                'volume' => 54.00,
                'val_usd' => 3200000.00,
                'currency' => 'EUR',
                'rate' => 1.085,
                'freight' => 48000.00,
                'insurance' => 18500.00,
                'customs' => 39500.00,
                'total' => 106000.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['days' => 11],
                'arr_add' => ['days' => 6],
                'delayed' => true,
                'delay_h' => 36,
                'delay_sev' => 'MEDIUM',
                'delay_rsn' => 'Transit rerouting around Red Sea maritime corridor.',
                'risk_sc' => 62,
                'risk_lv' => 'HIGH',
                'risk_rec' => 'Vessel escorted through safe naval passage corridor.',
                'co2' => 26.50,
                'lat' => 12.5000,
                'lng' => 44.8000,
                'speed' => 17.8,
                'heading' => 310.0,
            ],

            // 9: SGD - Regional Sea Feeder (Kaohsiung -> Singapore) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-2245S',
                'customer_id' => $customer2->id,
                'carrier_code' => 'EGLV',
                'orig' => 'KHH',
                'dest' => 'SGSIN',
                'cargo_type' => 'Enterprise Cloud Server Chassis & Rack Arrays',
                'weight' => 9800.00,
                'volume' => 34.00,
                'val_usd' => 1450000.00,
                'currency' => 'SGD',
                'rate' => 0.74,
                'freight' => 24500.00,
                'insurance' => 8800.00,
                'customs' => 16200.00,
                'total' => 49500.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['days' => 3],
                'arr_add' => ['days' => 1],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 18,
                'risk_lv' => 'LOW',
                'risk_rec' => 'South China Sea transit standard; smooth berthing window confirmed.',
                'co2' => 8.10,
                'lat' => 11.2000,
                'lng' => 111.4000,
                'speed' => 18.2,
                'heading' => 215.0,
            ],

            // 10: USD - Trans-Siberian Air Corridor (London -> Tokyo) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-9051L',
                'customer_id' => $customer1->id,
                'carrier_code' => 'SQC',
                'orig' => 'LHR',
                'dest' => 'NRT',
                'cargo_type' => 'Avionics Flight Control Computing & Inertial Gyros',
                'weight' => 1950.00,
                'volume' => 7.20,
                'val_usd' => 2900000.00,
                'currency' => 'USD',
                'rate' => 1.0,
                'freight' => 36000.00,
                'insurance' => 14500.00,
                'customs' => 28000.00,
                'total' => 78500.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['hours' => 9],
                'arr_add' => ['hours' => 4],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 31,
                'risk_lv' => 'MEDIUM',
                'risk_rec' => 'Arctic navigation air corridor open; clear satellite link.',
                'co2' => 16.30,
                'lat' => 61.2000,
                'lng' => 75.3000,
                'speed' => 520.0,
                'heading' => 95.0,
            ],

            // 11: USD - Indian Ocean Sea Corridor (Shenzhen -> Dubai) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-3482D',
                'customer_id' => $customer2->id,
                'carrier_code' => 'MAEU',
                'orig' => 'CNSZX',
                'dest' => 'DXB',
                'cargo_type' => '5G Massive MIMO Transceiver Base Stations',
                'weight' => 16500.00,
                'volume' => 48.00,
                'val_usd' => 2100000.00,
                'currency' => 'USD',
                'rate' => 1.0,
                'freight' => 42000.00,
                'insurance' => 16500.00,
                'customs' => 33000.00,
                'total' => 91500.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['days' => 7],
                'arr_add' => ['days' => 4],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 26,
                'risk_lv' => 'LOW',
                'risk_rec' => 'Malacca Strait passed; cruising northern Arabian Sea corridor.',
                'co2' => 19.80,
                'lat' => 8.6000,
                'lng' => 76.5000,
                'speed' => 18.0,
                'heading' => 290.0,
            ],

            // 12: USD - Transpacific Raw Materials (Long Beach -> Kaohsiung) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-7193W',
                'customer_id' => $customer1->id,
                'carrier_code' => 'EGLV',
                'orig' => 'USLGB',
                'dest' => 'KHH',
                'cargo_type' => 'High-Purity Monocrystalline Silicon Boules',
                'weight' => 31200.00,
                'volume' => 62.00,
                'val_usd' => 4800000.00,
                'currency' => 'USD',
                'rate' => 1.0,
                'freight' => 58000.00,
                'insurance' => 29000.00,
                'customs' => 44000.00,
                'total' => 131000.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['days' => 9],
                'arr_add' => ['days' => 5],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 30,
                'risk_lv' => 'LOW',
                'risk_rec' => 'Vessel south of Hawaii archipelago on high-efficiency great circle line.',
                'co2' => 24.10,
                'lat' => 28.2000,
                'lng' => -155.4000,
                'speed' => 18.5,
                'heading' => 260.0,
            ],

            // 13: EUR - Quantum Tech Air Express (Amsterdam -> Incheon) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-8204Q',
                'customer_id' => $customer1->id,
                'carrier_code' => 'DHLA',
                'orig' => 'AMS',
                'dest' => 'ICN',
                'cargo_type' => 'Quantum Cryogenic Dilution Refrigerator Modules',
                'weight' => 3400.00,
                'volume' => 12.00,
                'val_usd' => 6100000.00,
                'currency' => 'EUR',
                'rate' => 1.085,
                'freight' => 52000.00,
                'insurance' => 35000.00,
                'customs' => 71000.00,
                'total' => 158000.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['hours' => 7],
                'arr_add' => ['hours' => 4],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 33,
                'risk_lv' => 'MEDIUM',
                'risk_rec' => 'Cryogenic vacuum seal telemetry nominal.',
                'co2' => 13.90,
                'lat' => 57.0000,
                'lng' => 88.2000,
                'speed' => 485.0,
                'heading' => 105.0,
            ],

            // 14: SGD - Regional Biotech Logistics (Singapore -> Jakarta) [IN_TRANSIT]
            [
                'shipment_number' => 'CTX-2026-1563M',
                'customer_id' => $customer2->id,
                'carrier_code' => 'DHLA',
                'orig' => 'SGSIN',
                'dest' => 'IDJKT',
                'cargo_type' => 'Wearable Health Sensor Modules & Bio-Chips',
                'weight' => 2100.00,
                'volume' => 8.50,
                'val_usd' => 780000.00,
                'currency' => 'SGD',
                'rate' => 0.74,
                'freight' => 14000.00,
                'insurance' => 5200.00,
                'customs' => 9800.00,
                'total' => 29000.00,
                'status' => 'IN_TRANSIT',
                'dep_sub' => ['hours' => 14],
                'arr_add' => ['hours' => 6],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 16,
                'risk_lv' => 'LOW',
                'risk_rec' => 'Sunda Strait approaches clear with green customs lane.',
                'co2' => 3.10,
                'lat' => -2.4000,
                'lng' => 105.6000,
                'speed' => 22.0,
                'heading' => 160.0,
            ],

            // 15: USD - Middle East Tech Line (Dubai -> Frankfurt) [BOOKED]
            [
                'shipment_number' => 'CTX-2026-5910R',
                'customer_id' => $customer1->id,
                'carrier_code' => 'SQC',
                'orig' => 'DXB',
                'dest' => 'FRA',
                'cargo_type' => 'RISC-V Neural Accelerator Edge Compute Nodes',
                'weight' => 4100.00,
                'volume' => 15.00,
                'val_usd' => 1750000.00,
                'currency' => 'USD',
                'rate' => 1.0,
                'freight' => 26000.00,
                'insurance' => 11000.00,
                'customs' => 21000.00,
                'total' => 58000.00,
                'status' => 'BOOKED',
                'dep_sub' => ['days' => -1],
                'arr_add' => ['days' => 2],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 14,
                'risk_lv' => 'LOW',
                'risk_rec' => 'Pre-flight manifest verification in progress at DXB cargo apron.',
                'co2' => 8.40,
                'lat' => 25.2532,
                'lng' => 55.3657,
                'speed' => 0.0,
                'heading' => 0.0,
            ],

            // 16: JPY - Specialized Tooling (Tokyo -> Los Angeles) [DELIVERED]
            [
                'shipment_number' => 'CTX-2026-4078T',
                'customer_id' => $customer1->id,
                'carrier_code' => 'NCA',
                'orig' => 'NRT',
                'dest' => 'USLAX',
                'cargo_type' => 'Automated Test Equipment (ATE) Probe Cards',
                'weight' => 1650.00,
                'volume' => 6.80,
                'val_usd' => 2100000.00,
                'currency' => 'JPY',
                'rate' => 0.0067,
                'freight' => 3800000.00,
                'insurance' => 1400000.00,
                'customs' => 2300000.00,
                'total' => 7500000.00,
                'status' => 'DELIVERED',
                'dep_sub' => ['days' => 10],
                'arr_add' => ['days' => -1],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 10,
                'risk_lv' => 'LOW',
                'risk_rec' => 'Customs release cleared; cargo accepted at customer fab.',
                'co2' => 11.20,
                'lat' => 33.7288,
                'lng' => -118.2620,
                'speed' => 0.0,
                'heading' => 0.0,
            ],

            // 17: IDR - Passive Components (Incheon -> Jakarta) [BOOKED]
            [
                'shipment_number' => 'CTX-2026-6321F',
                'customer_id' => $customer2->id,
                'carrier_code' => 'DHLA',
                'orig' => 'ICN',
                'dest' => 'IDJKT',
                'cargo_type' => 'Multi-Layer Ceramic Capacitors (MLCC) Reels',
                'weight' => 5200.00,
                'volume' => 18.00,
                'val_usd' => 620000.00,
                'currency' => 'IDR',
                'rate' => 0.000063,
                'freight' => 280000000.00,
                'insurance' => 65000000.00,
                'customs' => 95000000.00,
                'total' => 440000000.00,
                'status' => 'BOOKED',
                'dep_sub' => ['days' => -1],
                'arr_add' => ['days' => 3],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 15,
                'risk_lv' => 'LOW',
                'risk_rec' => 'Awaiting flight palletizing at Incheon Logistics Park.',
                'co2' => 7.50,
                'lat' => 37.4602,
                'lng' => 126.4407,
                'speed' => 0.0,
                'heading' => 0.0,
            ],

            // 18: USD - Optoelectronics Matrix (Hong Kong -> Los Angeles) [DELIVERED]
            [
                'shipment_number' => 'CTX-2026-9402X',
                'customer_id' => $customer1->id,
                'carrier_code' => 'MAEU',
                'orig' => 'HKG',
                'dest' => 'USLAX',
                'cargo_type' => 'Hyperscale 800G Optical Transceiver Modules',
                'weight' => 7200.00,
                'volume' => 25.00,
                'val_usd' => 3900000.00,
                'currency' => 'USD',
                'rate' => 1.0,
                'freight' => 48000.00,
                'insurance' => 22000.00,
                'customs' => 46000.00,
                'total' => 116000.00,
                'status' => 'DELIVERED',
                'dep_sub' => ['days' => 18],
                'arr_add' => ['days' => -3],
                'delayed' => false,
                'delay_h' => 0,
                'delay_sev' => 'NONE',
                'delay_rsn' => null,
                'risk_sc' => 11,
                'risk_lv' => 'LOW',
                'risk_rec' => 'Consignment inspected and securely stored in warehouse vault.',
                'co2' => 14.50,
                'lat' => 33.7288,
                'lng' => -118.2620,
                'speed' => 0.0,
                'heading' => 0.0,
            ],
        ];

        $createdShipments = [];

        foreach ($shipmentsData as $sd) {
            $dist = $calcDist($sd['orig'], $sd['dest']);

            $expDep = $now->copy();
            if (isset($sd['dep_sub']['days'])) $expDep->subDays($sd['dep_sub']['days']);
            if (isset($sd['dep_sub']['hours'])) $expDep->subHours($sd['dep_sub']['hours']);

            $expArr = $now->copy();
            if (isset($sd['arr_add']['days'])) $expArr->addDays($sd['arr_add']['days']);
            if (isset($sd['arr_add']['hours'])) $expArr->addHours($sd['arr_add']['hours']);

            $shipment = Shipment::updateOrCreate(
                ['shipment_number' => $sd['shipment_number']],
                [
                    'customer_id' => $sd['customer_id'],
                    'carrier_id' => $carrierModels[$sd['carrier_code']]->id,
                    'origin_id' => $locModels[$sd['orig']]->id,
                    'destination_id' => $locModels[$sd['dest']]->id,
                    'distance_km' => $dist['km'],
                    'distance_nm' => $dist['nm'],
                    'cargo_type' => $sd['cargo_type'],
                    'total_weight_kg' => $sd['weight'],
                    'total_volume_cbm' => $sd['volume'],
                    'declared_value_usd' => $sd['val_usd'],

                    'currency' => $sd['currency'],
                    'exchange_rate_to_usd' => $sd['rate'],
                    'freight_cost' => $sd['freight'],
                    'insurance_cost' => $sd['insurance'],
                    'customs_duty_cost' => $sd['customs'],
                    'total_transaction_amount' => $sd['total'],

                    'status' => $sd['status'],
                    'expected_departure' => $expDep,
                    'expected_arrival' => $expArr,
                    'estimated_arrival' => $expArr,
                    'actual_departure' => $sd['status'] !== 'BOOKED' ? $expDep : null,
                    'actual_arrival' => $sd['status'] === 'DELIVERED' ? $expArr : null,
                    'is_delayed' => $sd['delayed'],
                    'delay_hours' => $sd['delay_h'],
                    'delay_severity' => $sd['delay_sev'],
                    'delay_reason' => $sd['delay_rsn'],

                    'risk_score' => $sd['risk_sc'],
                    'risk_level' => $sd['risk_lv'],
                    'risk_recommendation' => $sd['risk_rec'],
                    'estimated_co2_tonnes' => $sd['co2'],

                    'notes' => 'High-precision electronics consignment monitored via real-time satellite telemetry.',

                    'current_latitude' => $sd['lat'],
                    'current_longitude' => $sd['lng'],
                    'speed_knots' => $sd['speed'],
                    'heading_degrees' => $sd['heading'],
                    'last_ping_at' => $now,
                ]
            );

            $createdShipments[$sd['shipment_number']] = $shipment;
        }

        // 5. SEED SHIPMENT ITEMS
        $s1 = $createdShipments['CTX-2026-9812A'];
        ShipmentItem::updateOrCreate(
            ['shipment_id' => $s1->id, 'sku' => 'NV-H200-141G'],
            [
                'item_name' => 'NVIDIA H200 AI Tensor GPU Modules',
                'hs_code' => '8471.50.01',
                'quantity' => 120,
                'package_type' => 'PALLET',
                'unit_weight_kg' => 75.00,
                'total_weight_kg' => 9000.00,
                'unit_price_usd' => 16000.00,
            ]
        );

        $s2 = $createdShipments['CTX-2026-5541B'];
        ShipmentItem::updateOrCreate(
            ['shipment_id' => $s2->id, 'sku' => 'SAM-OLED-67P'],
            [
                'item_name' => 'Samsung Dynamic AMOLED 2X 6.7" Displays',
                'hs_code' => '8528.52.00',
                'quantity' => 15000,
                'package_type' => 'BOX',
                'unit_weight_kg' => 0.18,
                'total_weight_kg' => 2700.00,
                'unit_price_usd' => 45.00,
            ]
        );

        $s5 = $createdShipments['CTX-2026-1188K'];
        ShipmentItem::updateOrCreate(
            ['shipment_id' => $s5->id, 'sku' => 'SKH-HBM3E-24G'],
            [
                'item_name' => 'SK Hynix 24GB 8-High HBM3e Memory Stacks',
                'hs_code' => '8542.32.00',
                'quantity' => 8000,
                'package_type' => 'PALLET',
                'unit_weight_kg' => 0.25,
                'total_weight_kg' => 2000.00,
                'unit_price_usd' => 380.00,
            ]
        );

        // 6. SEED TRACKING EVENTS
        TrackingEvent::firstOrCreate(
            ['shipment_id' => $s1->id, 'event_type' => 'CUSTOMS_HOLD'],
            [
                'user_id' => $operator->id,
                'location_id' => $locModels['NLRTM']->id,
                'status_code' => 'IN_TRANSIT',
                'location_name' => 'Rotterdam Customs Inspection Anchor',
                'latitude' => 51.9567,
                'longitude' => 4.0200,
                'event_time' => $now->copy()->subDays(1),
                'description' => 'Customs agency flagged cargo for regulatory compliance audit.',
                'is_exception' => true,
            ]
        );

        TrackingEvent::firstOrCreate(
            ['shipment_id' => $s2->id, 'event_type' => 'DEPARTED'],
            [
                'user_id' => $operator->id,
                'location_id' => $locModels['TPE']->id,
                'status_code' => 'IN_TRANSIT',
                'location_name' => 'Taiwan Taoyuan Cargo Apron Gate 4',
                'latitude' => 25.0797,
                'longitude' => 121.2342,
                'event_time' => $now->copy()->subHours(18),
                'description' => 'Air cargo palletized and loaded onto Cathay freighter.',
                'is_exception' => false,
            ]
        );

        // 7. SEED EXCEPTIONS & AUDIT LOGS
        ShipmentException::firstOrCreate(
            ['shipment_id' => $s1->id, 'type' => 'CUSTOMS_HOLD'],
            [
                'reported_by' => $operator->id,
                'severity' => 'HIGH',
                'status' => 'OPEN',
                'description' => 'Dual-use high performance computing export certificate requires supplementary form EU-77.',
                'detected_at' => $now->copy()->subDays(1),
            ]
        );

        Notification::firstOrCreate(
            ['title' => 'Customs Audit Alert on CTX-2026-9812A'],
            [
                'user_id' => $customer1->id,
                'shipment_id' => $s1->id,
                'message' => 'Shipment CTX-2026-9812A has been placed on CUSTOMS_HOLD in Rotterdam.',
                'type' => 'EXCEPTION',
                'is_read' => false,
            ]
        );

        Notification::firstOrCreate(
            ['title' => 'High Seas Telemetry Advisory'],
            [
                'user_id' => $admin->id,
                'shipment_id' => $s1->id,
                'message' => 'Super Typhoon Gaemi hazard zone detected adjacent to Transpacific corridor.',
                'type' => 'STATUS_UPDATE',
                'is_read' => true,
            ]
        );
    }
}
