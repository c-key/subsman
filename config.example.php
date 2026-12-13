<?php
return [
    'data' => '/absolute/private/vertragsplaner-data',
    'timezone' => 'Europe/Berlin',
    'allow_http_local' => false,
    'smtp' => [
        'host' => 'smtp.example.org', 'port' => 587, 'security' => 'tls',
        'username' => 'notifications@example.org', 'password' => '', 'from' => 'notifications@example.org',
    ],
];
