<?php
// Segredo RFID: variável de ambiente primeiro; config/local.php no ambiente local.
$configLocal = is_file(__DIR__ . '/local.php')
    ? require __DIR__ . '/local.php'
    : [];

$tokenAmbiente = getenv('RFID_API_TOKEN');
$tokenLocal = $configLocal['rfid_api_token'] ?? '';

return [
    'rfid_api_token' => (string)($tokenAmbiente !== false ? $tokenAmbiente : $tokenLocal),
];
