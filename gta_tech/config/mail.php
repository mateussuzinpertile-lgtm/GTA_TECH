<?php
// Configuração de e-mail e recuperação de senha para desenvolvimento local.
$configLocal = is_file(__DIR__ . '/local.php')
    ? require __DIR__ . '/local.php'
    : [];

$lerVariavel = static function (string $nome, $padrao) {
    $valor = getenv($nome);
    return $valor !== false ? $valor : $padrao;
};

return [
    // Vazio: o Mailer detecta automaticamente http://localhost/nome-da-pasta.
    'url_base' => (string)$lerVariavel('APP_URL', $configLocal['app_url'] ?? ''),
    'remetente_email' => (string)$lerVariavel('MAIL_FROM', 'no-reply@localhost'),
    'remetente_nome'  => 'Notas de Transporte Animal',
    'smtp' => [
        'host'      => (string)$lerVariavel('SMTP_HOST', ''),
        'porta'     => (int)$lerVariavel('SMTP_PORT', 587),
        'usuario'   => (string)$lerVariavel('SMTP_USER', ''),
        'senha'     => (string)$lerVariavel('SMTP_PASS', ''),
        'seguranca' => (string)$lerVariavel('SMTP_SEGURANCA', 'tls'),
    ],
    'registrar_em_arquivo' => false,
    // AuthController só apresenta o link quando o IP de origem é o próprio computador.
    'mostrar_link_na_tela' => (bool)($configLocal['mostrar_link_recuperacao_na_tela'] ?? false),
];
