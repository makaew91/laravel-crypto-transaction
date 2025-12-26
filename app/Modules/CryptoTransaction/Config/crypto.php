<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Blockchain Network Configurations
    |--------------------------------------------------------------------------
    |
    | Конфигурации для подключения к различным блокчейнам.
    |
    */

    'ethereum' => [
        'rpc_url' => env('ETHEREUM_RPC_URL', 'https://mainnet.infura.io/v3/'),
        'api_key' => env('ETHEREUM_API_KEY', ''),
        'chain_id' => env('ETHEREUM_CHAIN_ID', 1),
        'required_confirmations' => 12,
    ],

    'bsc' => [
        'rpc_url' => env('BSC_RPC_URL', 'https://bsc-dataseed.binance.org/'),
        'api_key' => env('BSC_API_KEY', ''),
        'chain_id' => env('BSC_CHAIN_ID', 56),
        'required_confirmations' => 15,
    ],

    'polygon' => [
        'rpc_url' => env('POLYGON_RPC_URL', 'https://polygon-rpc.com/'),
        'api_key' => env('POLYGON_API_KEY', ''),
        'chain_id' => env('POLYGON_CHAIN_ID', 137),
        'required_confirmations' => 128,
    ],

    'bitcoin' => [
        'api_url' => env('BITCOIN_API_URL', 'https://blockstream.info/api'),
        'api_key' => env('BITCOIN_API_KEY', ''),
        'required_confirmations' => 3,
    ],

    'tron' => [
        'api_url' => env('TRON_API_URL', 'https://api.trongrid.io'),
        'api_key' => env('TRON_API_KEY', ''),
        'required_confirmations' => 19,
    ],

    /*
    |--------------------------------------------------------------------------
    | Transaction Settings
    |--------------------------------------------------------------------------
    */

    'transaction' => [
        'min_amount' => '0.00000001',
        'max_amount' => '1000000000',
        'duplicate_check_minutes' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Settings
    |--------------------------------------------------------------------------
    */

    'queues' => [
        'transactions' => 'transactions',
        'confirmations' => 'confirmations',
        'notifications' => 'notifications',
        'high_priority' => 'high',
    ],
];

