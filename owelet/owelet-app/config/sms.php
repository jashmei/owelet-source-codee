<?php

return [

    'driver' => env('SMS_DRIVER', 'log'),

    'iprog' => [
        'api_token' => env('IPROG_SMS_API_TOKEN'),
        'endpoint'  => env('IPROG_SMS_ENDPOINT', 'https://www.iprogsms.com/api/v1/sms_messages'),
    ],

    'semaphore' => [
        'key'         => env('SEMAPHORE_API_KEY'),
        'sender_name' => env('SEMAPHORE_SENDER_NAME'),
        'url'         => 'https://api.semaphore.co/api/v4/messages',
        'timeout'     => 15,
    ],

    // What one text costs through the SMS service, in pesos (copied onto each message for the usage report). Blank = unknown.
    'gateway_rate' => env('SMS_GATEWAY_RATE'),

    // Where the "Load with GCash" button on the Load page opens. Put your own link in .env as GCASH_LOAD_URL if you have one.
    'gcash_load_url' => env('GCASH_LOAD_URL', 'https://www.gcash.com/'),

    'auto' => [
        'enabled'   => env('SMS_AUTO_REMIND', false),
        'send_time' => env('SMS_AUTO_TIME', '09:00'),
        'limit'     => 100,
    ],
];