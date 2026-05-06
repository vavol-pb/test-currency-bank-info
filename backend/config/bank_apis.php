<?php

return [
    'currencies' => array_map('strtoupper', explode(',', env('BANK_API_CURRENCIES', 'USD,EUR,GBP,CHF,PLN'))),

    'tracked_banks' => [
        [
            'slug' => 'privatbank',
            'finance_ua_slug' => 'privatbank',
            'aliases' => ['privatbank', 'privat-bank', 'privat'],
        ],
        [
            'slug' => 'monobank',
            'finance_ua_slug' => 'monobank',
            'aliases' => ['monobank', 'mono-bank'],
        ],
        [
            'slug' => 'oschadbank',
            'finance_ua_slug' => 'oschadbank',
            'aliases' => ['oschadbank', 'oschad-bank', 'oshchadbank', 'oshchad-bank'],
        ],
        [
            'slug' => 'raiffeisen-bank',
            'finance_ua_slug' => 'raiffeisen-bank-aval',
            'aliases' => ['raiffeisen-bank', 'raiffeisen-bank-aval', 'raiffeisen', 'aval'],
        ],
        [
            'slug' => 'pumb',
            'finance_ua_slug' => 'pumb',
            'aliases' => ['pumb', 'first-ukrainian-international-bank', 'fuib'],
        ],
    ],

    'minfin' => [
        'currency_list_url' => env('MINFIN_CURRENCY_LIST_URL', 'https://minfin.com.ua/api/currency/list'),
        'bank_rates_url' => env('MINFIN_BANK_RATES_URL', 'https://minfin.com.ua/api/currency/rates/banks/{currency_code}'),
        'locale' => env('MINFIN_LOCALE', 'uk'),
    ],

    'nbu' => [
        'exchange_rates_url' => env('NBU_EXCHANGE_RATES_URL', 'https://bank.gov.ua/NBUStatService/v1/statdirectory/exchange?json'),
    ],

    'finance_ua' => [
        'banks_url' => env('FINANCE_UA_BANKS_URL', 'https://finance.ua/banks/api/organizationsList'),
        'branches_url' => env('FINANCE_UA_BRANCHES_URL', 'https://finance.ua/api/organization/v1/branches'),
        'locale' => env('FINANCE_UA_LOCALE', 'uk'),
    ],
];
