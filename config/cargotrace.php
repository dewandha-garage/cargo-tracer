<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CargoTrace UAS Scenario & Deterministic Delay Rules Configuration
    |--------------------------------------------------------------------------
    |
    | Defines live thresholds for delay severity bands and external API timeouts.
    |
    */
    'scenario' => [
        'group_code' => env('CARGOTRACE_GROUP_CODE', 'DEFAULT'),
        'route_corridor' => env('CARGOTRACE_CORRIDOR', 'Southeast Asia → Europe'),
        'low_threshold_hours' => (int) env('CARGOTRACE_DELAY_LOW_HOURS', 6),
        'high_threshold_hours' => (int) env('CARGOTRACE_DELAY_HIGH_HOURS', 24),
        'primary_exception' => env('CARGOTRACE_PRIMARY_EXCEPTION', 'PORT_CONGESTION'),
        'kpi_focus' => env('CARGOTRACE_KPI_FOCUS', 'Average Delay Duration (hours)'),
    ],

    'external_apis' => [
        'open_meteo_url' => env('OPEN_METEO_BASE_URL', 'https://api.open-meteo.com/v1/forecast'),
        'nominatim_url' => env('NOMINATIM_BASE_URL', 'https://nominatim.openstreetmap.org/search'),
        'timeout_seconds' => 5,
    ],
];
