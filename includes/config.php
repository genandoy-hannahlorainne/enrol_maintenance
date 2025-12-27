<?php
/**
 * Application Configuration
 */

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'database' => 'dbenrollment',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_general_ci',
    ],
    'app' => [
        'title' => 'Enrollment Maintenance System',
        'page_size' => 10,
        'version' => '1.0.0',
        'debug' => true,
    ],
    'paths' => [
        'base_url' => '/',
        'assets' => '/assets/',
        'uploads' => '/uploads/',
    ],
];