<?php
/**
 * Cria o primeiro usuário administrador pela linha de comando.
 * Execute após importar database/database.sql:
 * php scripts/criar_admin_local.php
 *
 * Este arquivo não pode ser executado pelo navegador.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Execute este script somente pelo terminal.\n");
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/database.php';

try {
    $pdo = db();

    $totalAdmins = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'admin'")->fetchColumn();
    if ($totalAdmins > 0) {
        echo "Já existe pelo menos um administrador cadastrado. Nenhuma alteração foi feita.\n";
        exit(0);
    }

    $nome = trim((string)readline('Nome do administrador: '));
    $email = trim((string)readline('E-mail do administrador: '));
    $senha = (string)readline('Senha (mínimo de 8 caracteres): ');

    if ($nome === '') {
        fwrite(STDERR, "Informe um nome válido.\n");
        exit(1);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fwrite(STDERR, "Informe um e-mail válido.\n");
        exit(1);
    }

    if (strlen($senha) < 8) {
        fwrite(STDERR, "A senha precisa ter pelo menos 8 caracteres.\n");
        exit(1);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        $nome,
        $email,
        password_hash($senha, PASSWORD_DEFAULT),
        'admin',
    ]);

    echo "Administrador criado com sucesso. Acesse http://localhost/gta_tech/ \n";
} catch (Throwable $e) {
    fwrite(STDERR, "Não foi possível criar o administrador: " . $e->getMessage() . "\n");
    exit(1);
}
