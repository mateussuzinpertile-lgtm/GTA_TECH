<?php
namespace App\Helpers;

// Envio de e-mail. Usa SMTP (PHPMailer) se estiver configurado; senão tenta o mail() do PHP.
// O registro de e-mails fica desativado por padrão para não armazenar tokens.
class Mailer
{
    public static function config(): array
    {
        static $cfg = null;
        if ($cfg === null) {
            $cfg = require BASE_PATH . '/config/mail.php';
        }
        return $cfg;
    }

    // Endereço do sistema para montar links (config 'url_base' ou o endereço do navegador)
    public static function urlBase(): string
    {
        $base = rtrim((string)(self::config()['url_base'] ?? ''), '/');
        if ($base !== '') {
            return $base;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443;
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');

        // Impede caracteres de controle e valores inesperados no Host.
        if (!preg_match('/\\A[a-zA-Z0-9.-]+(?::[0-9]{1,5})?\\z/', $host)) {
            $host = 'localhost';
        }

        // Usa o caminho solicitado no navegador, não SCRIPT_NAME (que pode apontar
        // para /public/index.php após o rewrite do Apache no Laragon).
        $caminho = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        $pasta = rtrim(str_replace('\\', '/', dirname($caminho)), '/');
        if ($pasta === '.' || $pasta === '/') {
            $pasta = '';
        }

        return ($https ? 'https://' : 'http://') . $host . $pasta;
    }

    // Envia um e-mail. Retorna true se enviado com sucesso, false se falhou.
    public static function enviar(string $para, string $nome, string $assunto, string $texto): bool
    {
        $cfg = self::config();

        if (!empty($cfg['registrar_em_arquivo'])) {
            self::registrar($para, $assunto, $texto);
        }

        // Se houver configuração de SMTP, tenta enviar usando PHPMailer.
        $smtp = $cfg['smtp'] ?? [];
        if (!empty($smtp['host'])) {
            $autoload = BASE_PATH . '/vendor/autoload.php';
            if (is_file($autoload)) {
                require_once $autoload;
            }
            // Se a classe PHPMailer existir, tenta enviar via SMTP.
            if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
                try {
                    $m = new \PHPMailer\PHPMailer\PHPMailer(true);
                    $m->isSMTP();
                    $m->Host       = $smtp['host'];
                    $m->Port       = (int)($smtp['porta'] ?? 587);
                    $m->SMTPAuth   = ($smtp['usuario'] ?? '') !== '';
                    $m->Username   = $smtp['usuario'] ?? '';
                    $m->Password   = $smtp['senha'] ?? '';
                    $m->SMTPSecure = ($smtp['seguranca'] ?? 'tls') === 'ssl' ? 'ssl' : 'tls';
                    $m->CharSet    = 'UTF-8';
                    $m->setFrom($cfg['remetente_email'], $cfg['remetente_nome']);
                    $m->addAddress($para, $nome);
                    $m->Subject = $assunto;
                    $m->Body    = $texto;
                    $m->isHTML(false);
                    $m->send();
                    return true;
                } catch (\Throwable $e) {
                    error_log('Erro ao enviar e-mail (SMTP): ' . $e->getMessage());
                    self::registrarFalha($para, 'SMTP: ' . $e->getMessage());
                    return false;
                }
            }
            error_log('SMTP configurado, mas o PHPMailer não está instalado. Rode: composer require phpmailer/phpmailer');
            self::registrarFalha($para, 'SMTP configurado, mas o PHPMailer não está instalado (rode: composer require phpmailer/phpmailer)');
            return false;
        }

        // Sem SMTP: tenta o mail() nativo (no Laragon normalmente não envia nada)
        $cab = 'From: ' . $cfg['remetente_nome'] . ' <' . $cfg['remetente_email'] . ">\r\nContent-Type: text/plain; charset=UTF-8";
        return @mail($para, '=?UTF-8?B?' . base64_encode($assunto) . '?=', $texto, $cab);
    }

    // Anota em storage/logs/emails.log por que o envio falhou (facilita descobrir o problema no servidor)
    private static function registrarFalha(string $para, string $motivo): void
    {
        $pasta = BASE_PATH . '/storage/logs';
        if (!is_dir($pasta)) {
            @mkdir($pasta, 0775, true);
        }
        $destinatario = filter_var($para, FILTER_VALIDATE_EMAIL) ?: '[e-mail inválido]';
        $motivo = preg_replace('/[\\r\\n]+/', ' ', $motivo);
        @file_put_contents($pasta . '/emails.log', '[' . date('Y-m-d H:i:s') . "] Falha no envio para $destinatario: $motivo\n", FILE_APPEND | LOCK_EX);
    }

    // Registra somente metadados do envio em storage/logs/emails.log (mesmo que não seja enviado de fato, útil para testes)
    private static function registrar(string $para, string $assunto, string $texto): void
    {
        $pasta = BASE_PATH . '/storage/logs';
        if (!is_dir($pasta)) {
            @mkdir($pasta, 0775, true);
        }
        // Nunca grava o corpo do e-mail: ele pode conter token de redefinição de senha.
        $destinatario = filter_var($para, FILTER_VALIDATE_EMAIL) ?: '[e-mail inválido]';
        $assunto = preg_replace('/[\r\n]+/', ' ', $assunto);
        $linha = '[' . date('Y-m-d H:i:s') . "] E-mail preparado. Destinatário: $destinatario | Assunto: $assunto\n";
        @file_put_contents($pasta . '/emails.log', $linha, FILE_APPEND | LOCK_EX);
    }
}
