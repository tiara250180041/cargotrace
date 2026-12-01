<?php

/*
|--------------------------------------------------------------------------
| CargoTrace business configuration
|--------------------------------------------------------------------------
| "Unique group scenario" parameters live here so they can be changed in ONE
| place (via .env) during the code-ownership interview.
*/
return [
    'group_name' => env('CARGOTRACE_GROUP', 'Group A'),

    // Delay rules (see App\Services\EtaService).
    //   delay <= low_max_hours                   -> LOW
    //   low_max_hours < delay <= threshold_hours -> MEDIUM
    //   delay > threshold_hours                  -> HIGH
    'delay' => [
        'grace_minutes' => (int) env('DELAY_GRACE_MINUTES', 0),
        'low_max_hours' => (float) env('DELAY_LOW_MAX_HOURS', 6),
        'threshold_hours' => (float) env('DELAY_THRESHOLD_HOURS', 24),
    ],

    // Advanced feature: also send notifications by email (see config/mail.php).
    'email_notifications' => (bool) env('EMAIL_NOTIFICATIONS', false),

    'cargo_types' => ['GENERAL', 'CONTAINER', 'REFRIGERATED', 'HAZARDOUS', 'FRAGILE', 'BULK'],

    'location_types' => ['PORT', 'AIRPORT', 'WAREHOUSE', 'CITY'],

    'per_page' => 10,

];
