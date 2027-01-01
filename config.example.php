<?php
return [
    'data' => '/absolute/private/vertragsplaner-data',
    'timezone' => 'Europe/Berlin',
    'allow_http_local' => false,
    // Design der Anmeldeseite und neuer Konten, Name eines Ordners unter frontend/src/designs.
    'design' => 'standard',
    // Adresse der Anwendung im Browser. Steht in den Mails für Einladungen und neue Passwörter.
    'url' => 'https://example.org/subsman/',
    // Adresse des Kursdienstes https://github.com/c-key/rates für den Befehl 'rates'. Leer: keine Umrechnung.
    'rates_url' => '',
    // 'file' legt E-Mails unter <data>/mail-outbox ab, 'smtp' verschickt sie.
    'mail_transport' => 'file',
    'smtp' => [
        'host' => 'smtp.example.org', 'port' => 587, 'security' => 'tls',
        'username' => 'notifications@example.org', 'password' => '', 'from' => 'notifications@example.org',
    ],
];
