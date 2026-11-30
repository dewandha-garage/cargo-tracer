<?php

namespace App\Services;

use App\Models\Shipment;
use Illuminate\Support\Facades\Http;

class CurrencyService
{
    public const SUPPORTED_CURRENCIES = [
        'USD' => ['name' => 'US Dollar', 'symbol' => '$', 'rate_to_usd' => 1.0],
        'EUR' => ['name' => 'Euro', 'symbol' => '€', 'rate_to_usd' => 1.085],
        'GBP' => ['name' => 'British Pound Sterling', 'symbol' => '£', 'rate_to_usd' => 1.295],
        'IDR' => ['name' => 'Indonesian Rupiah', 'symbol' => 'Rp', 'rate_to_usd' => 0.000062],
        'SGD' => ['name' => 'Singapore Dollar', 'symbol' => 'S$', 'rate_to_usd' => 0.748],
        'MYR' => ['name' => 'Malaysian Ringgit', 'symbol' => 'RM', 'rate_to_usd' => 0.228],
        'JPY' => ['name' => 'Japanese Yen', 'symbol' => '¥', 'rate_to_usd' => 0.0066],
        'CNY' => ['name' => 'Chinese Yuan Renminbi', 'symbol' => '¥', 'rate_to_usd' => 0.138],
        'AUD' => ['name' => 'Australian Dollar', 'symbol' => 'A$', 'rate_to_usd' => 0.652],
        'AED' => ['name' => 'UAE Dirham', 'symbol' => 'د.إ', 'rate_to_usd' => 0.272],
        'SAR' => ['name' => 'Saudi Riyal', 'symbol' => '﷼', 'rate_to_usd' => 0.266],
        'KRW' => ['name' => 'South Korean Won', 'symbol' => '₩', 'rate_to_usd' => 0.00072],
    ];

    /**
     * Fetch latest global exchange rates from Open Exchange API.
     * When external network/API is offline or fails, explicitly tags response as static fallback.
     */
    public function latest(?string $currencyCode = null): ?array
    {
        try {
            $response = Http::timeout(3)->get('https://open.er-api.com/v6/latest/USD');
            if ($response->successful()) {
                $data = $response->json();
                if ($currencyCode === null) {
                    $data['is_fallback'] = false;
                    $data['data_source'] = 'LIVE_API';
                    $data['data_source_label'] = 'Live Open Exchange Rates API';
                    return $data;
                }
                return [
                    'code' => $currencyCode,
                    'rate' => $data['rates'][$currencyCode] ?? (isset(self::SUPPORTED_CURRENCIES[$currencyCode]) ? (1 / self::SUPPORTED_CURRENCIES[$currencyCode]['rate_to_usd']) : 1.0),
                    'is_fallback' => false,
                    'data_source' => 'LIVE_API',
                    'data_source_label' => 'Live Open Exchange Rates API',
                ];
            }
        } catch (\Throwable $e) {
            // fallback gracefully with explicit fallback marker
        }

        // Offline / fallback response with explicit markers
        if ($currencyCode !== null) {
            $currencyCode = strtoupper($currencyCode);
            $fallbackRate = isset(self::SUPPORTED_CURRENCIES[$currencyCode])
                ? (1 / self::SUPPORTED_CURRENCIES[$currencyCode]['rate_to_usd'])
                : 1.0;

            return [
                'code' => $currencyCode,
                'rate' => round($fallbackRate, 6),
                'is_fallback' => true,
                'data_source' => 'STATIC_FALLBACK_BENCHMARK',
                'data_source_label' => 'Static Benchmark Fallback (Simulated / Offline)',
            ];
        }

        return [
            'result' => 'success',
            'is_fallback' => true,
            'data_source' => 'STATIC_FALLBACK_BENCHMARK',
            'data_source_label' => 'Static Benchmark Fallback (Simulated / Offline)',
            'time_last_update_utc' => now()->toRfc2822String(),
            'rates' => [
                'USD' => 1.0,
                'EUR' => 0.921,
                'GBP' => 0.772,
                'IDR' => 16120,
                'SGD' => 1.337,
                'MYR' => 4.385,
                'JPY' => 151.50,
                'CNY' => 7.245,
                'AUD' => 1.534,
                'AED' => 3.673,
                'SAR' => 3.751,
                'KRW' => 1388.5,
            ],
        ];
    }

    /**
     * Get rate details and metadata for a specific currency code relative to USD.
     * Returns rate_to_usd (1 Unit = X USD), rate_from_usd (1 USD = Y Unit),
     * is_fallback, and data_source.
     */
    public function getRateDetails(string $currencyCode): array
    {
        $code = strtoupper($currencyCode);
        $benchmark = self::SUPPORTED_CURRENCIES[$code] ?? self::SUPPORTED_CURRENCIES['USD'];

        $latest = $this->latest($code);
        $isFallback = $latest['is_fallback'] ?? true;
        $dataSource = $latest['data_source'] ?? 'STATIC_FALLBACK_BENCHMARK';

        // In Open Exchange API base is USD ($data['rates'][$code] = units of foreign currency per 1 USD)
        if (isset($latest['rate']) && $latest['rate'] > 0) {
            $rateFromUsd = (float) $latest['rate'];
            $rateToUsd = round(1 / $rateFromUsd, 6);
        } else {
            $rateToUsd = (float) $benchmark['rate_to_usd'];
            $rateFromUsd = $rateToUsd > 0 ? round(1 / $rateToUsd, 6) : 1.0;
        }

        return [
            'code' => $code,
            'name' => $benchmark['name'] ?? $code,
            'symbol' => $benchmark['symbol'] ?? '$',
            'rate_to_usd' => $rateToUsd,
            'rate_from_usd' => $rateFromUsd,
            'is_fallback' => $isFallback,
            'data_source' => $dataSource,
            'data_source_label' => $isFallback ? 'Static Benchmark Fallback (Simulated / Offline)' : 'Live Open Exchange Rates API',
        ];
    }

    /**
     * Get exchange rate to USD for a specific currency (1 unit of currency = X USD).
     */
    public function getRateToUsd(string $currencyCode): float
    {
        $details = $this->getRateDetails($currencyCode);
        return $details['rate_to_usd'];
    }

    /**
     * Convert an amount between currencies.
     * If a custom rate to USD is provided (e.g. from a stored shipment transaction),
     * it respects that stored rate to guarantee historical transaction integrity.
     */
    public function convert(float $amount, string $from = 'USD', string $to = 'USD', ?float $customRateToUsd = null): float
    {
        $from = strtoupper($from);
        $to = strtoupper($to);

        if ($from === $to) {
            return $amount;
        }

        // If converting to USD using a custom rate (1 Unit of From = X USD):
        if ($to === 'USD' && $customRateToUsd !== null && $customRateToUsd > 0) {
            return round($amount * $customRateToUsd, 2);
        }

        // If converting from USD to foreign currency using custom rate:
        if ($from === 'USD' && $customRateToUsd !== null && $customRateToUsd > 0) {
            return round($amount / $customRateToUsd, 2);
        }

        $fromRate = self::SUPPORTED_CURRENCIES[$from]['rate_to_usd'] ?? 1.0;
        $toRate = self::SUPPORTED_CURRENCIES[$to]['rate_to_usd'] ?? 1.0;

        $usdAmount = $amount * $fromRate;
        return $toRate > 0 ? round($usdAmount / $toRate, 2) : $usdAmount;
    }

    /**
     * Convert shipment total transaction amount to USD using its exact stored exchange rate.
     * Backwards-compatible: falls back to supported benchmark rate if legacy record has 0/null rate.
     */
    public function convertShipmentToUsd(Shipment $shipment): float
    {
        $currency = strtoupper($shipment->currency ?? 'USD');
        if ($currency === 'USD') {
            return (float) $shipment->total_transaction_amount;
        }

        $rate = (float) ($shipment->exchange_rate_to_usd ?? 0);
        if ($rate <= 0) {
            $rate = self::SUPPORTED_CURRENCIES[$currency]['rate_to_usd'] ?? 1.0;
        }

        return round((float) $shipment->total_transaction_amount * $rate, 2);
    }

    /**
     * Format currency display with proper symbols and digit separators.
     */
    public function format(float $amount, string $currency = 'USD'): string
    {
        $currency = strtoupper($currency);
        $symbol = self::SUPPORTED_CURRENCIES[$currency]['symbol'] ?? '$';

        if ($currency === 'IDR' || $currency === 'JPY') {
            return $symbol . ' ' . number_format($amount, 0, ',', '.');
        }

        return $symbol . ' ' . number_format($amount, 2, '.', ',');
    }
}
