<?php
// Conexão PDO para desenvolvimento local (Laragon/XAMPP/WAMP).
// A configuração local fica em config/local.php, que não deve ser publicada.
// Variáveis NOTAS_DB_* têm prioridade sobre config/local.php.

$configLocal = is_file(__DIR__ . '/local.php')
    ? require __DIR__ . '/local.php'
    : [];
$configBanco = $configLocal['database'] ?? [];

$lerVariavel = static function (string $nome, $padrao) {
    $valor = getenv($nome);
    return $valor !== false ? $valor : $padrao;
};

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        global $lerVariavel, $configBanco;

        $host = (string)$lerVariavel('NOTAS_DB_HOST', $configBanco['host'] ?? '127.0.0.1');
        $nome = (string)$lerVariavel('NOTAS_DB_NAME', $configBanco['name'] ?? 'notas_animais');
        $user = (string)$lerVariavel('NOTAS_DB_USER', $configBanco['user'] ?? 'root');
        $pass = (string)$lerVariavel('NOTAS_DB_PASS', $configBanco['pass'] ?? '');

        $dsn = "mysql:host={$host};dbname={$nome};charset=utf8mb4";

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    return $pdo;
}
