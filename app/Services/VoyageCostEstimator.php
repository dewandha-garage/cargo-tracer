<?php

namespace App\Services;

/**
 * Deterministic Voyage Operational Economics & Margin Estimator.
 * Computes fuel consumption (bunkering), route insurance multipliers,
 * port handling fees, and net operating margin for electronics consignments.
 */
class VoyageCostEstimator
{
    public function config(): array
    {
        return [
            'sea_route_factor' => 1.15,
            'fuel_price_usd_per_ton' => 640.0, // VLSFO (Very Low Sulfur Fuel Oil) benchmark
            'insurance_base_rate' => 0.0035, // 0.35% base of high-tech electronics value
            'insurance_minimum_usd' => 850.0,
            'port_handling_rate' => 0.008, // Port and terminal handling fees
            'risk_multipliers' => [
                'LOW' => 1.0,
                'MEDIUM' => 1.25,
                'HIGH' => 1.60,
            ],
        ];
    }

    public function estimate(float $distanceKm, float $cargoWeightKg, float $cargoValueUsd, string $carrierType = 'SEA', string $riskLevel = 'LOW'): array
    {
        $config = $this->config();
        $isAir = strtoupper($carrierType) === 'AIR';

        // Vessel / Aircraft Profile
        $profile = $isAir ? [
            'class' => 'Boeing 777F / 747-8F Airfreight',
            'speed_knots' => 480,
            'fuel_consumption_per_hour' => 8.5, // metric tons/hour
            'fuel_cost_per_ton' => 820.0, // Jet-A1 fuel
            'freight_rate_per_kg' => 4.5,
        ] : [
            'class' => 'Ultra Large Container Vessel (ULCV 20k TEU)',
            'speed_knots' => 19,
            'fuel_consumption_per_day' => 55.0, // tons/day
            'fuel_cost_per_ton' => $config['fuel_price_usd_per_ton'],
            'freight_rate_per_kg' => 0.35,
        ];

        $routeDistanceKm = $distanceKm > 0 ? $distanceKm : 8500;
        $nauticalMiles = $routeDistanceKm * 0.539957;

        if ($isAir) {
            $transitHours = max(2.0, $nauticalMiles / $profile['speed_knots']);
            $transitDays = round($transitHours / 24, 2);
            $fuelTons = $transitHours * $profile['fuel_consumption_per_hour'];
            $fuelCostUsd = $fuelTons * $profile['fuel_cost_per_ton'];
        } else {
            $effectiveDistanceKm = $routeDistanceKm * $config['sea_route_factor'];
            $effectiveNm = $effectiveDistanceKm * 0.539957;
            $transitDays = max(1.0, round($effectiveNm / ($profile['speed_knots'] * 24), 1));
            $fuelTons = $transitDays * $profile['fuel_consumption_per_day'];
            $fuelCostUsd = $fuelTons * $profile['fuel_cost_per_ton'];
        }

        $riskMultiplier = $config['risk_multipliers'][strtoupper($riskLevel)] ?? 1.0;
        $effectiveInsuranceRate = $config['insurance_base_rate'] * $riskMultiplier;
        $insuranceCostUsd = $cargoValueUsd > 0
            ? max($cargoValueUsd * $effectiveInsuranceRate, $config['insurance_minimum_usd'])
            : $config['insurance_minimum_usd'];

        $portFeesUsd = max(1200.0, $cargoValueUsd * $config['port_handling_rate']);
        $totalOperatingCostUsd = $fuelCostUsd + $insuranceCostUsd + $portFeesUsd;

        // Estimated Commercial Freight Revenue & Net Margin
        $grossRevenueUsd = max($totalOperatingCostUsd * 1.35, $cargoWeightKg * $profile['freight_rate_per_kg'] * 3.0);
        $netMarginUsd = $grossRevenueUsd - $totalOperatingCostUsd;
        $marginPercentage = $grossRevenueUsd > 0 ? round(($netMarginUsd / $grossRevenueUsd) * 100, 1) : 25.0;

        return [
            'carrier_class' => $profile['class'],
            'transit_days' => $transitDays,
            'nautical_miles' => round($nauticalMiles),
            'fuel_tons' => round($fuelTons, 1),
            'fuel_cost_usd' => round($fuelCostUsd, 2),
            'insurance_rate_pct' => round($effectiveInsuranceRate * 100, 3),
            'insurance_cost_usd' => round($insuranceCostUsd, 2),
            'port_fees_usd' => round($portFeesUsd, 2),
            'total_operating_cost_usd' => round($totalOperatingCostUsd, 2),
            'gross_revenue_usd' => round($grossRevenueUsd, 2),
            'net_margin_usd' => round($netMarginUsd, 2),
            'margin_percentage' => $marginPercentage,
            'risk_multiplier' => $riskMultiplier,
        ];
    }

    /**
     * Compute voyage economics for a specific shipment consignment.
     * All operating costs are computed deterministically in USD benchmarks (VLSFO / Jet-A1),
     * and converted equivalents are provided in the shipment's transactional currency
     * without cross-currency corruption.
     */
    public function estimateForShipment(\App\Models\Shipment $shipment): array
    {
        $usdEstimates = $this->estimate(
            (float) ($shipment->distance_km ?? 8500),
            (float) $shipment->total_weight_kg,
            (float) ($shipment->declared_value_usd ?? 500000),
            $shipment->carrier->type ?? 'SEA',
            $shipment->risk_level ?? 'LOW'
        );

        $currency = strtoupper($shipment->currency ?? 'USD');
        $rateToUsd = (float) ($shipment->exchange_rate_to_usd ?? 1.0);
        if ($rateToUsd <= 0) {
            $rateToUsd = 1.0;
        }

        $usdEstimates['currency'] = $currency;
        $usdEstimates['exchange_rate_to_usd'] = $rateToUsd;
        $usdEstimates['total_operating_cost_converted'] = round($usdEstimates['total_operating_cost_usd'] / $rateToUsd, 2);
        $usdEstimates['gross_revenue_converted'] = round($usdEstimates['gross_revenue_usd'] / $rateToUsd, 2);
        $usdEstimates['net_margin_converted'] = round($usdEstimates['net_margin_usd'] / $rateToUsd, 2);

        return $usdEstimates;
    }
}
