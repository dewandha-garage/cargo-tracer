<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalWeatherService
{
    /**
     * Get real-time weather at coordinates via Open-Meteo (Free, reliable, no mandatory API key needed).
     * Meets Slide 9: Laravel HTTP Client, handles timeout, error response, empty data, no claim of AI delay prediction.
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        $timeout = config('services.cargotrace.weather_timeout', 5);

        try {
            $response = Http::timeout($timeout)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                'timezone' => 'auto',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $current = $data['current'] ?? [];

                // UAS Audit P1.10: Validate non-empty payload so empty responses are not considered successful
                if (is_array($current) && !empty($current) && isset($current['temperature_2m']) && $current['temperature_2m'] !== null) {
                    return [
                        'available' => true,
                        'temperature_c' => $current['temperature_2m'],
                        'humidity_pct' => $current['relative_humidity_2m'] ?? null,
                        'wind_speed_kmh' => $current['wind_speed_10m'] ?? null,
                        'condition' => $this->interpretWeatherCode($current['weather_code'] ?? null),
                        'source' => 'Open-Meteo API',
                    ];
                }

                Log::warning("Weather API returned empty or invalid payload for [{$latitude}, {$longitude}]. Falling back to offline telemetry state.");
            } else {
                Log::warning("Weather API returned non-200 status: " . $response->status());
            }
        } catch (Throwable $e) {
            Log::error("Weather API request failed: " . $e->getMessage());
        }

        // Graceful fallback per Slide 9
        return [
            'available' => false,
            'temperature_c' => null,
            'humidity_pct' => null,
            'wind_speed_kmh' => null,
            'condition' => 'Weather service temporarily unavailable',
            'source' => 'Fallback Handler',
        ];
    }

    /**
     * Fetch live maritime wind & wave height telemetry for oceanic corridors via Open-Meteo Forecast + Marine APIs.
     */
    public function getOceanicCorridorWeather(array $corridors): array
    {
        return Cache::remember('oceanic_corridor_weather_v1', 900, function () use ($corridors) {
            $timeout = config('services.cargotrace.weather_timeout', 5);
            $lats = implode(',', array_column($corridors, 'lat'));
            $lngs = implode(',', array_column($corridors, 'lng'));

            $windData = [];
            $waveData = [];
            $apiLive = false;

            try {
                $windResp = Http::timeout($timeout)->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $lats,
                    'longitude' => $lngs,
                    'current' => 'wind_speed_10m,weather_code',
                    'wind_speed_unit' => 'kn',
                ]);
                if ($windResp->successful()) {
                    $json = $windResp->json();
                    $windData = isset($json['current']) ? [$json] : (is_array($json) ? $json : []);
                }
            } catch (Throwable $e) {
                Log::warning('Open-Meteo oceanic wind fetch failed: ' . $e->getMessage());
            }

            try {
                $waveResp = Http::timeout($timeout)->get('https://marine-api.open-meteo.com/v1/marine', [
                    'latitude' => $lats,
                    'longitude' => $lngs,
                    'current' => 'wave_height',
                ]);
                if ($waveResp->successful()) {
                    $json = $waveResp->json();
                    $waveData = isset($json['current']) ? [$json] : (is_array($json) ? $json : []);
                }
            } catch (Throwable $e) {
                Log::warning('Open-Meteo marine wave fetch failed: ' . $e->getMessage());
            }

            $result = [];
            foreach ($corridors as $idx => $zone) {
                $windCur = $windData[$idx]['current'] ?? [];
                $waveCur = $waveData[$idx]['current'] ?? [];

                $hasWind = isset($windCur['wind_speed_10m']) && $windCur['wind_speed_10m'] !== null;
                $hasWave = isset($waveCur['wave_height']) && $waveCur['wave_height'] !== null;

                $windKts = $hasWind ? round((float) $windCur['wind_speed_10m'], 1) : $zone['fallback_wind_kts'];
                $waveM = $hasWave ? round((float) $waveCur['wave_height'], 2) : $zone['fallback_wave_m'];
                $condition = $hasWind ? $this->interpretWeatherCode($windCur['weather_code'] ?? null) : 'Marine Telemetry Cached';

                if ($hasWind || $hasWave) {
                    $apiLive = true;
                }

                // Dynamic severity classification from real-time Beaufort / sea state thresholds
                if ($windKts >= 34 || $waveM >= 4.0) {
                    $severity = 'HIGH';
                    $color = '#f43f5e';
                } elseif ($windKts >= 20 || $waveM >= 2.0) {
                    $severity = 'MEDIUM';
                    $color = '#f59e0b';
                } else {
                    $severity = 'LOW';
                    $color = '#38bdf8';
                }

                $result[] = [
                    'id' => $zone['id'],
                    'name' => $zone['name'],
                    'is_live' => $hasWind || $hasWave,
                    'source' => ($hasWind || $hasWave) ? 'Open-Meteo Live Marine API' : 'Cached Fallback',
                    'condition' => $condition,
                    'observed_at' => $windCur['time'] ?? $waveCur['time'] ?? now()->format('Y-m-d H:i'),
                    'lat' => $zone['lat'],
                    'lng' => $zone['lng'],
                    'radius_km' => $zone['radius_km'],
                    'wind_kts' => $windKts,
                    'wave_height_m' => $waveM,
                    'severity' => $severity,
                    'color' => $color,
                    'affected_corridors' => $zone['affected_corridors'],
                ];
            }

            if (!$apiLive) {
                Log::warning('Oceanic corridor weather fell back to cached defaults.');
            }

            return $result;
        });
    }

    protected function interpretWeatherCode(?int $code): string
    {
        return match ($code) {
            0 => 'Clear Sky',
            1, 2, 3 => 'Mainly Clear / Partly Cloudy',
            45, 48 => 'Foggy Conditions',
            51, 53, 55 => 'Drizzle',
            61, 63, 65 => 'Rain Showers',
            71, 73, 75 => 'Snowfall',
            80, 81, 82 => 'Heavy Rain Showers',
            95, 96, 99 => 'Thunderstorm',
            default => 'Moderate Atmosphere',
        };
    }
}

