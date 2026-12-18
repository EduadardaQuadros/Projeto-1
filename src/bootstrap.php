<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/env.php';
require __DIR__ . '/helpers.php';

date_default_timezone_set(env('APP_TIMEZONE', 'America/Sao_Paulo'));
ini_set('display_errors', env('APP_DISPLAY_ERRORS', '0') === '1' ? '1' : '0');

session_name(env('SESSION_NAME', 'VOLEI_SESSID'));
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => cookie_secure_ativo(),
]);
session_start();

require __DIR__ . '/Auth.php';
require __DIR__ . '/regras.php';
require __DIR__ . '/asaas.php';
require __DIR__ . '/dois_fatores.php';

ini_set('error_log', pasta_log() . DIRECTORY_SEPARATOR . 'php-' . date('Y-m-d') . '.log');

set_error_handler(static function (int $severity, string $mensagem, string $arquivo, int $linha): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    registrar_log(sprintf('%s em %s:%d', $mensagem, $arquivo, $linha), 'php');
    return false;
});

set_exception_handler(static function (Throwable $e): void {
    registrar_log($e->__toString(), 'excecao');
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Ocorreu um erro interno.';
});
