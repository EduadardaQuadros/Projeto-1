<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/env.php';

date_default_timezone_set(env('APP_TIMEZONE', 'America/Sao_Paulo'));
ini_set('display_errors', env('APP_DISPLAY_ERRORS', '0') === '1' ? '1' : '0');

session_name(env('SESSION_NAME', 'VOLEI_SESSID'));
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require __DIR__ . '/helpers.php';
require __DIR__ . '/Auth.php';
require __DIR__ . '/regras.php';
require __DIR__ . '/asaas.php';

set_exception_handler(static function (Throwable $e): void {
    error_log($e->__toString());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Ocorreu um erro interno.';
});
