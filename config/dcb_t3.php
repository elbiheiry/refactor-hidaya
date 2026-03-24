<?php

return [
    'oauth_url' => env('DCB_T3_OAUTH_URL', 'https://qaapix.vodacom.co.za/oauth-framework/generateaccesstoken'),
    'api_base_url' => env('DCB_T3_API_BASE_URL', 'https://qaapix.vodacom.co.za'),
    'client_key' => env('DCB_T3_CLIENT_KEY', ''),
    'client_secret' => env('DCB_T3_CLIENT_SECRET', ''),
    'partner_name' => env('DCB_T3_PARTNER_NAME', ''),
    'service_id' => env('DCB_T3_SERVICE_ID', ''),
];
