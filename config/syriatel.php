<?php

return [
    'timeout_seconds' => env('SYRIATEL_TIMEOUT_SECONDS', 15),

    // Service management API (Act/Deact/Status).
    'service_url' => env('SYRIATEL_SERVICE_URL', 'https://bulk.syriatel.com.sy/mt/spservices'),
    'service_name' => env('SYRIATEL_SERVICE_NAME', ''),
    'default_res' => env('SYRIATEL_DEFAULT_RES', '1'),

    // MT API.
    'mt_url' => env('SYRIATEL_MT_URL', 'https://bulk.syriatel.com.sy/mt/mt'),
    'mt_orig' => env('SYRIATEL_MT_ORIG', ''),

    // News API for all subscribers.
    'news_url' => env('SYRIATEL_NEWS_URL', 'http://bulk.syriatel.com.sy/mt/news'),
    'news_agency' => env('SYRIATEL_NEWS_AGENCY', ''),
    'news_category' => env('SYRIATEL_NEWS_CATEGORY', ''),

    // Credentials Syriatel uses for inbound Sync and MO requests.
    'provider_username' => env('SYRIATEL_PROVIDER_USERNAME', ''),
    'provider_password' => env('SYRIATEL_PROVIDER_PASSWORD', ''),
    'provider_shortcode' => env('SYRIATEL_PROVIDER_SHORTCODE', ''),

    // Charging API.
    'charge_url' => env('SYRIATEL_CHARGE_URL', 'https://bulk.syriatel.com.sy/Charging_API_With_Parameters/Charging'),
    'charge_username' => env('SYRIATEL_CHARGE_USERNAME', ''),
    'charge_password' => env('SYRIATEL_CHARGE_PASSWORD', ''),
];
