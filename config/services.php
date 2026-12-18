<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'callback_url' => env('PAYSTACK_CALLBACK_URL'),
        'webhook_url' => env('PAYSTACK_WEBHOOK_URL'),
    ],

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    'com_zone_cron' => [
        'secret' => env('COM_ZONE_CRON_SECRET'),
    ],

    'smspro' => [
        'api_token' => env('SMSPRO_API_TOKEN'),
        'otp_token' => env('SMSPRO_OTP_TOKEN'),
    ],

    'sms_cron' => [
        'secret' => env('SMS_CRON_SECRET'),
    ],

    'pixel_innov' => [
        'api_key'    => env('PIXEL_INNOV_API_KEY', ''),
        'sandbox'    => env('PIXEL_INNOV_SANDBOX', false),
        'public_url' => env('PIXEL_INNOV_PUBLIC_URL', env('APP_URL')),
        'wave_business_name_id' => env('PIXEL_INNOV_WAVE_BUSINESS_NAME_ID', ''),
    ],

    'pixel_innov_xaf' => [
        'api_key'    => env('PIXEL_INNOV_API_KEY_XAF', ''),
        'sandbox'    => env('PIXEL_INNOV_SANDBOX', false),
        'public_url' => env('PIXEL_INNOV_PUBLIC_URL', env('APP_URL')),
        'wave_business_name_id' => env('PIXEL_INNOV_WAVE_BUSINESS_NAME_ID', ''),
    ],

];
