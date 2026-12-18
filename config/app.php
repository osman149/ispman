<?php
// Static application configuration. Environment-specific values (database, keys)
// live in config/env.php which is written by the installer and never committed.
return [
    'name'           => 'BOL ISP Manager',
    'company'        => 'Baizid Online (BOL)',
    'version'        => '1.12.0-phase12',
    'timezone'       => 'Asia/Dhaka',
    'db_timezone'    => '+06:00',
    'default_locale' => 'en',
    'locales'        => ['en' => 'English', 'bn' => 'বাংলা'],
    'currency'       => 'BDT',
    'currency_symbol'=> '৳',
    'per_page'       => 20,
    'session'        => ['name' => 'BOLSESSID', 'idle_timeout' => 7200],
    'login'          => ['max_attempts' => 5, 'window_minutes' => 15],
    'backup'         => ['keep' => 14],
    'min_php'        => '8.2.0',
];
