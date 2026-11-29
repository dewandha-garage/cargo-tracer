<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScenarioConfig extends Model
{
    protected $table = 'scenario_configs';

    protected $fillable = [
        'group_code',
        'route_corridor',
        'low_threshold_hours',
        'high_threshold_hours',
        'primary_exception',
        'kpi_focus',
    ];

    protected $casts = [
        'low_threshold_hours' => 'integer',
        'high_threshold_hours' => 'integer',
    ];

    public static function getPresets(): array
    {
        return [
            'DEFAULT' => [
                'group_code' => 'DEFAULT',
                'route_corridor' => 'Jakarta / Surabaya → Singapore → Rotterdam / Hamburg',
                'low_threshold_hours' => 6,
                'high_threshold_hours' => 24,
                'primary_exception' => 'PORT_CONGESTION',
                'kpi_focus' => 'Average Delay Duration (hours)',
                'description' => 'Standard Southeast Asia to Northern Europe trunk corridor with Suez maritime transit.',
            ],
            'GROUP_A' => [
                'group_code' => 'GROUP_A',
                'route_corridor' => 'Surabaya → Singapore → Rotterdam',
                'low_threshold_hours' => 12,
                'high_threshold_hours' => 24,
                'primary_exception' => 'PORT_CONGESTION',
                'kpi_focus' => 'Average Delay Duration (hours)',
                'description' => 'Feeder consolidation from East Java via Singapore Mega Transshipment Hub.',
            ],
            'GROUP_B' => [
                'group_code' => 'GROUP_B',
                'route_corridor' => 'Jakarta → Colombo → Hamburg',
                'low_threshold_hours' => 18,
                'high_threshold_hours' => 36,
                'primary_exception' => 'CUSTOMS_HOLD',
                'kpi_focus' => 'On-Time Delivery Rate (%)',
                'description' => 'South Asian maritime routing with dual-use customs regulatory scrutiny.',
            ],
            'GROUP_C' => [
                'group_code' => 'GROUP_C',
                'route_corridor' => 'Bangkok → Dubai → Antwerp',
                'low_threshold_hours' => 24,
                'high_threshold_hours' => 48,
                'primary_exception' => 'WEATHER_DELAY',
                'kpi_focus' => 'Shipments with Open Exceptions per Carrier',
                'description' => 'Intermodal Arabian Gulf air-sea multimodal corridor subject to monsoon weather.',
            ],
        ];
    }

    public static function getActive(): self
    {
        return self::firstOrCreate(
            ['id' => 1],
            [
                'group_code' => 'DEFAULT',
                'route_corridor' => 'Jakarta / Surabaya → Singapore → Rotterdam / Hamburg',
                'low_threshold_hours' => 6,
                'high_threshold_hours' => 24,
                'primary_exception' => 'PORT_CONGESTION',
                'kpi_focus' => 'Average Delay Duration (hours)',
            ]
        );
    }
}
