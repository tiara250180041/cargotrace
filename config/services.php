<?php

return [
    // External integration #1: geocoding (OpenStreetMap Nominatim, no API key required).
    'geocoding' => [
        'base_url' => env('GEOCODING_BASE_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('GEOCODING_USER_AGENT', 'CargoTrace-StudentProject/1.0'),
        'places_url' => env('GEOCODING_PLACES_URL', 'https://geocoding-api.open-meteo.com/v1/search'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 6),
    ],

    // External integration #2: weather (Open-Meteo, no API key for non-commercial use).
    'weather' => [
        'base_url' => env('WEATHER_BASE_URL', 'https://api.open-meteo.com'),
        'api_key' => env('WEATHER_API_KEY'), // optional, read from .env only
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 6),
        'cache_minutes' => 10,
    ],

    // External integration #3: currency exchange rates for (almost) every currency in the world.
    // open.er-api.com free endpoint, no API key. Their terms ask for attribution (shown on the page).
    'currency' => [
        'base_url' => env('CURRENCY_BASE_URL', 'https://open.er-api.com'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 6),
        'cache_minutes' => 60,
    ],
];
