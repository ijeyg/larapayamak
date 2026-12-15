<?php

// config for ijeyg/Larapayamak
return [
    'default' => env('SMS_GATEWAY', 'smsir'),
    'connect_timeout' => env('SMS_CONNECT_TIMEOUT', 10),
    'timeout' => env('SMS_TIMEOUT', 30),
    'gateways' => [
        'smsir' => [
            'username' => env('SMSIR_USERNAME', ''),
            'token' => env('SMSIR_TOKEN', ''),
            'line' => env('SMSIR_LINE', ''),
        ],
        'farapayamak' => [
            'username' => env('FARAPAYAMAK_USERNAME', ''),
            'password' => env('FARAPAYAMAK_PASSWORD', ''),
            'line' => env('FARAPAYAMAK_LINE', ''),
        ],
        'melipayamak' => [
            'username' => env('MELIPAYAMAK_USERNAME', ''),
            'password' => env('MELIPAYAMAK_PASSWORD', ''),
            'line' => env('MELIPAYAMAK_LINE', ''),
        ],
        'farazsms' => [
            'api_key' => env('FARAZSMS_API_KEY', ''),
            'line' => env('FARAZSMS_LINE', ''),
        ],
        'niksms' => [
            'username' => env('NIKSMS_USERNAME', ''),
            'password' => env('NIKSMS_PASSWORD', ''),
            'line' => env('NIKSMS_LINE', ''),
            'patterns' => [],
        ],
        'payamresan' => [
            'api_token' => env('PAYAMRESAN_APITOKEN', ''),
            'line' => env('PAYAMRESAN_LINE', 0),
        ],
    ],
];
