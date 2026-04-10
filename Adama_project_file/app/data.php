<?php
require_once __DIR__ . '/db.php';

function app_data() {
    return [
        'houses' => [],
        'metrics' => [
            'total_birds' => 0,
            'fcr' => 0,
            'mortality_rate' => 0,
            'average_weight' => 0,
        ],
        'weight_history' => [],
        'flocks' => [],
        'health_events' => [],
        'water' => [],
        'water_settings' => [
            'chlorine_target' => 1.0,
            'flush_interval' => 'Daily',
        ],
        'alerts' => [],
        'farm_settings' => [
            'farm_name' => 'My Farm',
            'location' => 'Buea',
            'timezone' => 'Africa/Lagos',
            'sms_critical' => 1,
            'email_daily' => 1,
            'push_warning' => 0,
        ],
    ];
}
