<?php

namespace App\Services;

class RiskService
{
    /**
     * Multi-Factor Risk Calculation Engine (Scale 0 - 100):
     * Risk Score = Weather (25%) + Currency (20%) + Economy (25%) + News/Geopolitics (30%)
     */
    public function calculate(
        ?array $weather,
        ?array $currency,
        ?array $economy,
        array $news = []
    ): array {
        $weatherScore = 0;
        $currencyScore = 0;
        $economyScore = 0;
        $newsScore = 0;

        // 1. WEATHER COMPONENT (Max 25)
        if ($weather) {
            $rain = $weather['rain'] ?? ($weather['precipitation'] ?? 0);
            $wind = $weather['wind_speed_10m'] ?? ($weather['wind_speed_kmh'] ?? 0);

            if ($rain >= 50) {
                $weatherScore += 15;
            } elseif ($rain >= 20) {
                $weatherScore += 10;
            } elseif ($rain >= 5) {
                $weatherScore += 5;
            }

            if ($wind >= 60) {
                $weatherScore += 10;
            } elseif ($wind >= 40) {
                $weatherScore += 7;
            } elseif ($wind >= 20) {
                $weatherScore += 5;
            }
        }

        // 2. CURRENCY FLUCTUATION COMPONENT (Max 20)
        if ($currency) {
            $rate = $currency['rate'] ?? 0;
            if ($rate >= 1000) {
                $currencyScore = 20;
            } elseif ($rate >= 500) {
                $currencyScore = 15;
            } elseif ($rate >= 100) {
                $currencyScore = 10;
            } elseif ($rate >= 10) {
                $currencyScore = 5;
            }
        }

        // 3. MACROECONOMICS / INFLATION COMPONENT (Max 25)
        if ($economy) {
            $inflation = $economy['inflation'] ?? 0;
            if ($inflation >= 8) {
                $economyScore = 25;
            } elseif ($inflation >= 5) {
                $economyScore = 15;
            } elseif ($inflation >= 3) {
                $economyScore = 10;
            }
        }

        // 4. NEWS & GEOPOLITICAL LOGISTICS SENTIMENT (Max 30)
        $keywords = [
            'earthquake', 'flood', 'storm', 'typhoon', 'war', 'conflict',
            'strike', 'protest', 'disaster', 'explosion', 'attack',
            'terror', 'sanction', 'delay', 'port', 'shipping', 'export', 'import', 'customs hold'
        ];

        foreach ($news as $article) {
            $text = strtolower(($article['title'] ?? '') . ' ' . ($article['description'] ?? ''));
            foreach ($keywords as $keyword) {
                if (str_contains($text, $keyword)) {
                    $newsScore += 3;
                }
            }
        }

        if ($newsScore > 30) {
            $newsScore = 30;
        }

        // TOTAL RISK SCORE
        $total = $weatherScore + $currencyScore + $economyScore + $newsScore;

        if ($total >= 71) {
            $level = 'HIGH';
            $recommendation = 'Critical supply chain disruption. Consider rerouting or holding high-value electronics consignment.';
            $suggestedDelayDays = 5;
        } elseif ($total >= 31) {
            $level = 'MEDIUM';
            $recommendation = 'Operational risk elevated. Monitor route checkpoints and weather/customs advisories closely.';
            $suggestedDelayDays = 2;
        } else {
            $level = 'LOW';
            $recommendation = 'Corridor conditions stable. Normal transit clearance approved.';
            $suggestedDelayDays = 0;
        }

        return [
            'weather' => $weatherScore,
            'currency' => $currencyScore,
            'economy' => $economyScore,
            'news' => $newsScore,
            'total' => $total,
            'level' => $level,
            'recommendation' => $recommendation,
            'suggested_delay_days' => $suggestedDelayDays,
        ];
    }
}
