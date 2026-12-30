<?php

return [
    'default' => env('DB_CONNECTION', 'oracle_lecture'),
    'connections' => [
        'oracle_lecture' => [
            'driver' => 'oracle', 'host' => env('ORACLE_HOST', '127.0.0.1'),
            'port' => env('ORACLE_PORT', '1521'), 'database' => env('ORACLE_SERVICE', 'XEPDB1'),
            'service_name' => env('ORACLE_SERVICE', 'XEPDB1'),
            'username' => env('ORACLE_USERNAME', 'GOURMET_LECTURE'),
            'password' => env('ORACLE_PASSWORD', ''), 'charset' => 'AL32UTF8', 'prefix' => '',
            'server_version' => env('DB_SERVER_VERSION', '21c'),
        ],
        'oracle_vente' => [
            'driver' => 'oracle', 'host' => env('ORACLE_HOST', '127.0.0.1'),
            'port' => env('ORACLE_PORT', '1521'), 'database' => env('ORACLE_SERVICE', 'XEPDB1'),
            'service_name' => env('ORACLE_SERVICE', 'XEPDB1'),
            'username' => env('ORACLE_VENTE_USERNAME', 'GOURMET_VENTE'),
            'password' => env('ORACLE_VENTE_PASSWORD', ''), 'charset' => 'AL32UTF8', 'prefix' => '',
            'server_version' => env('DB_SERVER_VERSION', '21c'),
        ],
        'oracle_gestion' => [
            'driver' => 'oracle', 'host' => env('ORACLE_HOST', '127.0.0.1'),
            'port' => env('ORACLE_PORT', '1521'), 'database' => env('ORACLE_SERVICE', 'XEPDB1'),
            'service_name' => env('ORACLE_SERVICE', 'XEPDB1'),
            'username' => env('ORACLE_GESTION_USERNAME', 'GOURMET_GESTION'),
            'password' => env('ORACLE_GESTION_PASSWORD', ''), 'charset' => 'AL32UTF8', 'prefix' => '',
            'server_version' => env('DB_SERVER_VERSION', '21c'),
        ],
    ],
    'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true],
];
