<?php

declare(strict_types=1);

final class Auth
{
    private static bool $resolvido = false;
    private static ?array $usuario = null;

    public static function usuario(): ?array
    {
        if (self::$resolvido) {
            return self::$usuario;
        }
        self::$resolvido = true;
        $id = $_SESSION['usuario_id'] ?? null;
        if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
            return null;
        }
        $usuario = q1(
            'SELECT id, nome, email, papel, ativo, dois_fatores, sessao_versao FROM usuarios WHERE id = ?',
            [(int) $id]
        );
        if ($usuario === null || !(int) $usuario['ativo']) {
            unset($_SESSION['usuario_id'], $_SESSION['sessao_versao']);
            return null;
        }
        $versaoEsperada = (int) ($usuario['sessao_versao'] ?? 1);
        $versaoSessao = (int) ($_SESSION['sessao_versao'] ?? 0);
        if ($versaoSessao !== $versaoEsperada) {
            unset($_SESSION['usuario_id'], $_SESSION['sessao_versao']);
            return null;
        }
        self::$usuario = $usuario;
        return $usuario;
    }

    public static function entrar(array $usuario): void
    {
        session_regenerate_id(true);
        $id = (int) $usuario['id'];
        if (!isset($usuario['sessao_versao'])) {
            $linha = q1('SELECT sessao_versao FROM usuarios WHERE id = ?', [$id]);
            $usuario['sessao_versao'] = $linha['sessao_versao'] ?? 1;
        }
        $_SESSION = [
            'usuario_id' => $id,
            'sessao_versao' => (int) $usuario['sessao_versao'],
        ];
        self::$resolvido = false;
        self::$usuario = null;
    }

    public static function sincronizar_versao(int $usuarioId): void
    {
        $linha = q1('SELECT sessao_versao FROM usuarios WHERE id = ?', [$usuarioId]);
        if ($linha !== null) {
            $_SESSION['sessao_versao'] = (int) $linha['sessao_versao'];
        }
    }

    public static function sair(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
        }
        session_destroy();
        self::$resolvido = false;
        self::$usuario = null;
    }
}
