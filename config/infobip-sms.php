<?php
return [
    'from' => env('INFOBIP_FROM', 'Laravel'),
    'username' => env('INFOBIP_USERNAME', 'user'),
    'password' => config('app.infobip_password'),
];