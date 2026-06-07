<?php

use Modules\User\Entities\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Stripe, Mailgun, SparkPost and others. This file provides a sane
    | default location for this type of information, allowing packages
    | to have a conventional place to find your various credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
    ],

    'ses' => [
        'key' => env('SES_KEY'),
        'secret' => env('SES_SECRET'),
        'region' => env('SES_REGION', 'us-east-2'),
    ],

    'sparkpost' => [
        'secret' => env('SPARKPOST_SECRET'),
    ],

    'stripe' => [
        'model' => User::class,
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
    ],

    'elasticsearch' => [
        'enabled' => env('ELASTICSEARCH_ENABLED', false),
        'host' => env('ELASTICSEARCH_HOST', ''),
        'quran_verses_index' => env('ELASTICSEARCH_QURAN_VERSES_INDEX', 'verses'),
        'timeout' => env('ELASTICSEARCH_TIMEOUT', 2),
        'username' => env('ELASTICSEARCH_USERNAME', ''),
        'password' => env('ELASTICSEARCH_PASSWORD', ''),
        'verify_ssl' => env('ELASTICSEARCH_VERIFY_SSL', true),
        'deep_php_fallback' => env('QURAN_DEEP_PHP_FALLBACK', true),
    ],

];
