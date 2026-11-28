<?php
// Kopiér til config.php (ligger UDEN FOR webroden og ALDRIG i Git) og udfyld.
return [
    'app_url' => 'https://regnskab.foreningen.dk',
    'miljoe' => 'drift',
    'db_dsn' => 'mysql:host=localhost;dbname=regnskab;charset=utf8mb4',
    'db_bruger' => 'regnskab_app',
    'db_kode' => '',
    'data_noegle' => '',            // dan med: php bin/noegle.php
    'privat_mappe' => __DIR__ . '/storage',
    'mail_transport' => 'mail',    // webhotellets egen mailafsendelse
    'mail_fra' => 'regnskab@foreningen.dk',
];
