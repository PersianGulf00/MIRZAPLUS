<?php
// Copy to config.php during installation. Keep this file outside the public/ webroot.
return [
    'app' => [
        'name' => 'MIRZA PLUS Bot Builder',
        'url' => 'https://bots.example.com',
        'timezone' => 'UTC',
    ],
    'db' => [
        'dsn' => 'mysql:host=127.0.0.1;dbname=mirza_plus_builder;charset=utf8mb4',
        'username' => 'mirza_builder',
        'password' => 'change-this-database-password',
    ],
    // Generate 64 hexadecimal characters with: openssl rand -hex 32
    'encryption_key' => 'replace-with-64-hex-characters-generated-during-install',
    'session_name' => 'MIRZAPLUS_BUILDER',
];
