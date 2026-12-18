<?php

declare(strict_types=1);

function carregar_env(?string $arquivo = null): void
{
    static $carregado = false;
    if ($carregado) {
        return;
    }
    $carregado = true;
    $arquivo ??= dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($arquivo)) {
        throw new RuntimeException('Arquivo .env não encontrado.');
    }
    $linhas = file($arquivo, FILE_IGNORE_NEW_LINES);
    if ($linhas === false) {
        throw new RuntimeException('Não foi possível ler o arquivo .env.');
    }
    foreach ($linhas as $linha) {
        $linha = trim($linha);
        if ($linha === '' || str_starts_with($linha, '#')) {
            continue;
        }
        $pos = strpos($linha, '=');
        if ($pos === false) {
            continue;
        }
        $chave = trim(substr($linha, 0, $pos));
        $valor = trim(substr($linha, $pos + 1));
        if ($chave === '') {
            continue;
        }
        $aspas = strlen($valor) >= 2 ? $valor[0] : '';
        if (($aspas === '"' || $aspas === "'") && str_ends_with($valor, $aspas)) {
            $valor = substr($valor, 1, -1);
        }
        $_ENV[$chave] = $valor;
    }
}

function env(string $chave, ?string $padrao = null): string
{
    carregar_env();
    if (array_key_exists($chave, $_ENV)) {
        return (string) $_ENV[$chave];
    }
    if ($padrao !== null) {
        return $padrao;
    }
    throw new RuntimeException('Configuração ausente no .env: ' . $chave);
}

function nome_app(): string
{
    return env('APP_NAME', 'Escola de Vôlei');
}
