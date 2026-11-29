<?php

namespace App\Services;

class IndonesianPortCatalog
{
    /**
     * Complete list of all 38 Indonesian Provinces.
     */
    public const PROVINCES = [
        'Aceh',
        'Sumatera Utara',
        'Sumatera Barat',
        'Riau',
        'Kepulauan Riau',
        'Jambi',
        'Sumatera Selatan',
        'Bengkulu',
        'Kepulauan Bangka Belitung',
        'Lampung',
        'Banten',
        'DKI Jakarta',
        'Jawa Barat',
        'Jawa Tengah',
        'DI Yogyakarta',
        'Jawa Timur',
        'Bali',
        'Nusa Tenggara Barat',
        'Nusa Tenggara Timur',
        'Kalimantan Barat',
        'Kalimantan Tengah',
        'Kalimantan Selatan',
        'Kalimantan Timur',
        'Kalimantan Utara',
        'Sulawesi Utara',
        'Gorontalo',
        'Sulawesi Tengah',
        'Sulawesi Barat',
        'Sulawesi Selatan',
        'Sulawesi Tenggara',
        'Maluku',
        'Maluku Utara',
        'Papua',
        'Papua Barat',
        'Papua Barat Daya',
        'Papua Tengah',
        'Papua Pegunungan',
        'Papua Selatan',
    ];

    /**
     * Strategic International and Indonesian Maritime & Air Cargo Hubs presets with WGS84 coordinates.
     */
    public const PRESETS = [
        // Indonesian Deepwater Sea Hubs
        ['name' => 'Port of Tanjung Priok (NPCT1 Jakarta)', 'code' => 'IDJKT', 'type' => 'PORT', 'city' => 'Jakarta', 'province' => 'DKI Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -6.1030, 'longitude' => 106.8825],
        ['name' => 'Port of Tanjung Perak (Terminal Teluk Lamong)', 'code' => 'IDSUB', 'type' => 'PORT', 'city' => 'Surabaya', 'province' => 'Jawa Timur', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -7.1982, 'longitude' => 112.7214],
        ['name' => 'Port of Belawan International Container Terminal', 'code' => 'IDBLW', 'type' => 'PORT', 'city' => 'Medan', 'province' => 'Sumatera Utara', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => 3.7842, 'longitude' => 98.6836],
        ['name' => 'Makassar New Port (Pelindo IV Hub)', 'code' => 'IDMAK', 'type' => 'PORT', 'city' => 'Makassar', 'province' => 'Sulawesi Selatan', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -5.1128, 'longitude' => 119.4189],
        ['name' => 'Kariangau Intermodal Terminal Balikpapan', 'code' => 'IDBPN', 'type' => 'PORT', 'city' => 'Balikpapan', 'province' => 'Kalimantan Timur', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -1.1820, 'longitude' => 116.8210],
        ['name' => 'Batu Ampar Deepwater Container Port Batam', 'code' => 'IDBTM', 'type' => 'PORT', 'city' => 'Batam', 'province' => 'Kepulauan Riau', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => 1.1594, 'longitude' => 103.9856],
        ['name' => 'Port of Malahayati Krueng Raya', 'code' => 'IDMLH', 'type' => 'PORT', 'city' => 'Banda Aceh', 'province' => 'Aceh', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => 5.5891, 'longitude' => 95.5120],

        // Indonesian Air Cargo Centers
        ['name' => 'Soekarno-Hatta Cargo Village (CGK)', 'code' => 'CGK', 'type' => 'AIRPORT', 'city' => 'Tangerang / Jakarta', 'province' => 'Banten', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -6.1256, 'longitude' => 106.6558],
        ['name' => 'Juanda International Cargo Apron (SUB)', 'code' => 'SUB', 'type' => 'AIRPORT', 'city' => 'Surabaya', 'province' => 'Jawa Timur', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -7.3798, 'longitude' => 112.7876],
        ['name' => 'Kualanamu Integrated Logistics Terminal (KNO)', 'code' => 'KNO', 'type' => 'AIRPORT', 'city' => 'Medan', 'province' => 'Sumatera Utara', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => 3.6422, 'longitude' => 98.8853],

        // Global Tech Corridor Seaports
        ['name' => 'Port of Singapore (PSA Horizon Gateway)', 'code' => 'SGSIN', 'type' => 'PORT', 'city' => 'Singapore', 'province' => null, 'country' => 'Singapore', 'country_code' => 'SG', 'latitude' => 1.2644, 'longitude' => 103.8200],
        ['name' => 'Port of Shenzhen (Yantian Container Terminal)', 'code' => 'CNSZX', 'type' => 'PORT', 'city' => 'Shenzhen', 'province' => null, 'country' => 'China', 'country_code' => 'CN', 'latitude' => 22.5833, 'longitude' => 114.2833],
        ['name' => 'Port of Rotterdam (Maasvlakte 2)', 'code' => 'NLRTM', 'type' => 'PORT', 'city' => 'Rotterdam', 'province' => null, 'country' => 'Netherlands', 'country_code' => 'NL', 'latitude' => 51.9567, 'longitude' => 4.0200],
        ['name' => 'Port of Los Angeles (Pier 400)', 'code' => 'USLAX', 'type' => 'PORT', 'city' => 'Los Angeles', 'province' => null, 'country' => 'United States', 'country_code' => 'US', 'latitude' => 33.7288, 'longitude' => -118.2620],
        ['name' => 'Port of Long Beach (Middle Harbor Terminal)', 'code' => 'USLGB', 'type' => 'PORT', 'city' => 'Long Beach', 'province' => null, 'country' => 'United States', 'country_code' => 'US', 'latitude' => 33.7542, 'longitude' => -118.2165],
        ['name' => 'Port of Busan (New Port Container Terminal)', 'code' => 'KRPUS', 'type' => 'PORT', 'city' => 'Busan', 'province' => null, 'country' => 'South Korea', 'country_code' => 'KR', 'latitude' => 35.0761, 'longitude' => 128.8286],
        ['name' => 'Port of Kaohsiung (Intercontinental Terminal)', 'code' => 'KHH', 'type' => 'PORT', 'city' => 'Kaohsiung', 'province' => null, 'country' => 'Taiwan', 'country_code' => 'TW', 'latitude' => 22.6163, 'longitude' => 120.2810],

        // Global Tech Corridor Airports
        ['name' => 'Taiwan Taoyuan International Airport (Hsinchu Tech Hub)', 'code' => 'TPE', 'type' => 'AIRPORT', 'city' => 'Taipei', 'province' => null, 'country' => 'Taiwan', 'country_code' => 'TW', 'latitude' => 25.0797, 'longitude' => 121.2342],
        ['name' => 'Tokyo Narita Air Cargo Center', 'code' => 'NRT', 'type' => 'AIRPORT', 'city' => 'Tokyo', 'province' => null, 'country' => 'Japan', 'country_code' => 'JP', 'latitude' => 35.7647, 'longitude' => 140.3863],
        ['name' => 'Frankfurt CargoCity South Hub', 'code' => 'FRA', 'type' => 'AIRPORT', 'city' => 'Frankfurt', 'province' => null, 'country' => 'Germany', 'country_code' => 'DE', 'latitude' => 50.0379, 'longitude' => 8.5622],
        ['name' => 'Incheon International Airport Cargo Terminal', 'code' => 'ICN', 'type' => 'AIRPORT', 'city' => 'Seoul / Incheon', 'province' => null, 'country' => 'South Korea', 'country_code' => 'KR', 'latitude' => 37.4602, 'longitude' => 126.4407],
        ['name' => 'Hong Kong International Airport (SuperTerminal 1)', 'code' => 'HKG', 'type' => 'AIRPORT', 'city' => 'Hong Kong', 'province' => null, 'country' => 'Hong Kong', 'country_code' => 'HK', 'latitude' => 22.3080, 'longitude' => 113.9185],
        ['name' => 'Dubai Cargo Mega Terminal', 'code' => 'DXB', 'type' => 'AIRPORT', 'city' => 'Dubai', 'province' => null, 'country' => 'United Arab Emirates', 'country_code' => 'AE', 'latitude' => 25.2532, 'longitude' => 55.3657],
        ['name' => 'London Heathrow World Cargo Centre', 'code' => 'LHR', 'type' => 'AIRPORT', 'city' => 'London', 'province' => null, 'country' => 'United Kingdom', 'country_code' => 'GB', 'latitude' => 51.4700, 'longitude' => -0.4543],
        ['name' => 'Amsterdam Schiphol European Cargo Gate', 'code' => 'AMS', 'type' => 'AIRPORT', 'city' => 'Amsterdam', 'province' => null, 'country' => 'Netherlands', 'country_code' => 'NL', 'latitude' => 52.3105, 'longitude' => 4.7683],
    ];
}
