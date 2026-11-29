<?php

namespace App\Services;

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

