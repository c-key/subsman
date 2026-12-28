<?php
return [
    'data' => '/absolute/private/vertragsplaner-data',
    'timezone' => 'Europe/Berlin',
    'allow_http_local' => false,
    // Design der Anmeldeseite und neuer Konten, Name eines Ordners unter frontend/src/designs.
    'design' => 'standard',
    // 'file' legt Erinnerungen unter <data>/mail-outbox ab, 'smtp' verschickt sie.
    'mail_transport' => 'file',
    'smtp' => [
        'host' => 'smtp.example.org', 'port' => 587, 'security' => 'tls',
        'username' => 'notifications@example.org', 'password' => '', 'from' => 'notifications@example.org',
    ],
];
