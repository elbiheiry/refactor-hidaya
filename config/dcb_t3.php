<?php

return [
    // OAuth & base URLs
    'oauth_url'    => env('DCB_T3_OAUTH_URL', 'https://qaapix.vodacom.co.za/oauth-framework/generateaccesstoken'),
    'api_base_url' => env('DCB_T3_API_BASE_URL', 'https://qaapix.vodacom.co.za'),

    // OAuth client credentials (supplied by Vodacom)
    'client_key'    => env('DCB_T3_CLIENT_KEY', ''),
    'client_secret' => env('DCB_T3_CLIENT_SECRET', ''),

    // Partner identity (registered with Vodacom)
    'partner_name' => env('DCB_T3_PARTNER_NAME', '20250513_ELVIMICHAEL'),
    'service_id'   => env('DCB_T3_SERVICE_ID',   'vc-elvimichael-hidaya-01'),
    'purchase_frequency' => 'daily',
    'price' => 5.00,
    'currency' => 'ZAR',

    // Package IDs assigned by Vodacom
    // Package 1 — weekly with free trial
    'package_id_trial'    => env('DCB_T3_PACKAGE_ID_TRIAL',    'package:p-elvimichael-hidaya-c-01_TAX_3_8_999_999_999_TRIAL_*_*_false_false_*'),
    // Package 2 — weekly standard (no trial)
    'package_id_standard' => env('DCB_T3_PACKAGE_ID_STANDARD', 'package:p-elvimichael-hidaya-c-01_TAX_3_8_999_999_999_*_*_*_false_false_*'),
];
