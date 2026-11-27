<?php

$defaults = [
    'DB_HOST' => '127.0.0.1',
    'DB_NAME' => 'infoman_db',
    'DB_USER' => 'root',
    'DB_PASS' => '',
];

$localFile = __DIR__ . '/env.local.php';
$local = file_exists($localFile) ? require $localFile : [];

foreach ($defaults as $key => $value) {
    $val = $local[$key] ?? (getenv($key) ?: $value);
    putenv('$key=$val');
}

