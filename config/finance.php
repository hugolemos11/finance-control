<?php

return [
    'default_currency' => env('FINANCE_DEFAULT_CURRENCY', 'EUR'),
    'sync_days_back' => env('FINANCE_SYNC_DAYS_BACK', 90),
    'supported_csv_formats' => [
        'cgd',
        'bpi',
        'millennium',
    ],
];
