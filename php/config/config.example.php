<?php

declare(strict_types=1);

// Vorlage für config/config.php. Diese Datei kann versioniert werden.
return [
    'db' => [
        'host'     => 'localhost',
        'name'     => 'database_name',
        'user'     => 'database_user',
        'password' => 'database_password',
        'charset'  => 'utf8mb4',
    ],
    'app' => [
        'key'         => 'CHANGE_ME_random_32_chars',
        'debug'       => false,
        'admin_email' => 'qso@dm7wb.de',
    ],
];