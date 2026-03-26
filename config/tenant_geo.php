<?php

return [
    'timeout_seconds' => env('TENANT_GEO_TIMEOUT', 5),

    'ip_lookup_url' => env('TENANT_IP_LOOKUP_URL', 'https://ipapi.co/%s/json/'),

    'country_to_tenant' => [
        'SA' => 'ksa',
        'ZA' => 'dcb_t3',
        'LY' => 'libya',
        'SY' => 'syria',
    ],

    'default_tenant_short_code' => env('TENANT_DEFAULT_TENANT', null),
];
