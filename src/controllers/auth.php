<?php

declare(strict_types=1);

function tela_login(): void
{
    $depois = caminho_convite($_GET['depois'] ?? null);
    if (Auth::usuario() !== null) {
        redirect($depois ?? '/');
    }
    $pendenteLogin = pendencia_2fa();
    if ($pendenteLogin !== null && ($pendenteLogin['motivo'] ?? '') === 'login') {
        redirect('/login/2fa');
    }
    render('login', [
        'titulo' => 'Entrar',
        'erro' => null,
        'email' => '',
        'depois' => $depois ?? '',
    ], true);
}

function entrar(): void
{
    $depois = caminho_convite(campo('depois'));
    if (Auth::usuario() !== null) {
        redirect($depois ?? '/');
    }
    $email = mb_strtolower(trim(campo('email')));
    $senha = campo_raw('senha');
    $erro = 'E-mail ou senha incorretos.';
    try {
        exigir_rate_limit('login', 8, 900, $email);
        $usuario = q1(
            'SELECT id, nome, email, senha_hash, papel, ativo, dois_fatores, sessao_versao FROM usuarios WHERE email = ?',
            [$email]
        );
        if ($usuario !== null && password_verify($senha, $usuario['senha_hash'])) {
            if (!(int) $usuario['ativo']) {
                rate_limit_registrar('login', 900, $email);
                $erro = 'Acesso desativado. Fale com a equipe da escola.';
            } elseif ((int) $usuario['dois_fatores'] === 1) {
                try {
                    rate_limit_limpar('login', $email);
                    iniciar_desafio_2fa($usuario, $depois ?? '', 'login');
                    redirect('/login/2fa');
                } catch (ValidacaoException $e) {
                    $erro = $e->getMessage();
                }
            } else {
                rate_limit_limpar('login', $email);
                Auth::entrar($usuario);
                redirect($depois ?? '/');
            }
        } else {
            rate_limit_registrar('login', 900, $email);
        }
    } catch (ValidacaoException $e) {
        $erro = $e->getMessage();
    }
    render('login', [
        'titulo' => 'Entrar',
        'erro' => $erro,
        'email' => $email,
        'depois' => $depois ?? '',
    ], true);
}

function tela_login_2fa(): void
{
    if (Auth::usuario() !== null) {
        redirect('/');
    }
    $pendente = pendencia_2fa();
    if ($pendente === null || ($pendente['motivo'] ?? '') !== 'login') {
        redirect('/login');
    }
    render('login_2fa', [
        'titulo' => 'Verificação',
        'erro' => null,
        'email' => mascarar_email((string) $pendente['email']),
        'motivo' => 'login',
    ], true);
}

function verificar_login_2fa(): void
{
    if (Auth::usuario() !== null) {
        redirect('/');
    }
    $pendente = pendencia_2fa();
    if ($pendente === null || ($pendente['motivo'] ?? '') !== 'login') {
        redirect('/login');
    }
    try {
        if (campo('acao') === 'reenviar') {
            reenviar_codigo_2fa();
            flash('ok', 'Novo código enviado para o seu e-mail.');
            redirect('/login/2fa');
        }
        $resultado = consumir_codigo_2fa(campo_raw('codigo'));
        Auth::entrar($resultado['usuario']);
        $depois = caminho_convite($resultado['depois']);
        redirect($depois ?? '/');
    } catch (ValidacaoException $e) {
        $atual = pendencia_2fa();
        if ($atual === null) {
            flash('erro', $e->getMessage());
            redirect('/login');
        }
        render('login_2fa', [
            'titulo' => 'Verificação',
            'erro' => $e->getMessage(),
            'email' => mascarar_email((string) $atual['email']),
            'motivo' => 'login',
        ], true);
    }
}

function sair(): void
{
    require_login();
    $depois = caminho_convite(campo('depois'));
    Auth::sair();
    redirect($depois ?? '/login');
}

function tela_senha(): void
{
    $usuario = require_login();
    render('senha', [
        'titulo' => 'Segurança',
        'erro' => null,
        'usuario' => $usuario,
        'dois_fatores' => usuario_tem_2fa((int) $usuario['id']),
        'desafio' => null,
    ]);
}

function salvar_senha(): void
{
    $usuario = require_login();
    try {
        trocar_propria_senha((int) $usuario['id']);
        flash('ok', 'Senha alterada.');
        redirect('/senha');
    } catch (ValidacaoException $e) {
        render('senha', [
            'titulo' => 'Segurança',
            'erro' => $e->getMessage(),
            'usuario' => $usuario,
            'dois_fatores' => usuario_tem_2fa((int) $usuario['id']),
            'desafio' => null,
        ]);
    }
}

function ativar_2fa(): void
{
    $usuario = require_login();
    try {
        if (usuario_tem_2fa((int) $usuario['id'])) {
            flash('ok', 'A verificação em dois fatores já está ativa.');
            redirect('/senha');
        }
        confirmar_senha_atual((int) $usuario['id'], campo_raw('senha_atual'));
        iniciar_desafio_2fa($usuario, '', 'ativar');
        render('senha', [
            'titulo' => 'Segurança',
            'erro' => null,
            'usuario' => $usuario,
            'dois_fatores' => false,
            'desafio' => 'ativar',
            'email_mascarado' => mascarar_email((string) $usuario['email']),
        ]);
    } catch (ValidacaoException $e) {
        render('senha', [
            'titulo' => 'Segurança',
            'erro' => $e->getMessage(),
            'usuario' => $usuario,
            'dois_fatores' => usuario_tem_2fa((int) $usuario['id']),
            'desafio' => null,
        ]);
    }
}

function confirmar_ativar_2fa(): void
{
    $usuario = require_login();
    $pendente = pendencia_2fa();
    if ($pendente === null || ($pendente['motivo'] ?? '') !== 'ativar' || (int) $pendente['usuario_id'] !== (int) $usuario['id']) {
        flash('erro', 'A verificação expirou. Peça um novo código.');
        redirect('/senha');
    }
    try {
        if (campo('acao') === 'reenviar') {
            reenviar_codigo_2fa();
            flash('ok', 'Novo código enviado para o seu e-mail.');
            render('senha', [
                'titulo' => 'Segurança',
                'erro' => null,
                'usuario' => $usuario,
                'dois_fatores' => false,
                'desafio' => 'ativar',
                'email_mascarado' => mascarar_email((string) $usuario['email']),
            ]);
            return;
        }
        if (campo('acao') === 'cancelar') {
            limpar_pendencia_2fa();
            flash('ok', 'Ativação cancelada.');
            redirect('/senha');
        }
        consumir_codigo_2fa(campo_raw('codigo'));
        definir_2fa((int) $usuario['id'], true);
        flash('ok', 'Verificação em dois fatores ativada.');
        redirect('/senha');
    } catch (ValidacaoException $e) {
        if (pendencia_2fa() === null) {
            flash('erro', $e->getMessage());
            redirect('/senha');
        }
        render('senha', [
            'titulo' => 'Segurança',
            'erro' => $e->getMessage(),
            'usuario' => $usuario,
            'dois_fatores' => false,
            'desafio' => 'ativar',
            'email_mascarado' => mascarar_email((string) $usuario['email']),
        ]);
    }
}

function desativar_2fa(): void
{
    $usuario = require_login();
    try {
        if (!usuario_tem_2fa((int) $usuario['id'])) {
            flash('ok', 'A verificação em dois fatores já está desativada.');
            redirect('/senha');
        }
        confirmar_senha_atual((int) $usuario['id'], campo_raw('senha_atual'));
        iniciar_desafio_2fa($usuario, '', 'desativar');
        render('senha', [
            'titulo' => 'Segurança',
            'erro' => null,
            'usuario' => $usuario,
            'dois_fatores' => true,
            'desafio' => 'desativar',
            'email_mascarado' => mascarar_email((string) $usuario['email']),
        ]);
    } catch (ValidacaoException $e) {
        render('senha', [
            'titulo' => 'Segurança',
            'erro' => $e->getMessage(),
            'usuario' => $usuario,
            'dois_fatores' => usuario_tem_2fa((int) $usuario['id']),
            'desafio' => null,
        ]);
    }
}

function confirmar_desativar_2fa(): void
{
    $usuario = require_login();
    $pendente = pendencia_2fa();
    if ($pendente === null || ($pendente['motivo'] ?? '') !== 'desativar' || (int) $pendente['usuario_id'] !== (int) $usuario['id']) {
        flash('erro', 'A verificação expirou. Peça um novo código.');
        redirect('/senha');
    }
    try {
        if (campo('acao') === 'reenviar') {
            reenviar_codigo_2fa();
            flash('ok', 'Novo código enviado para o seu e-mail.');
            render('senha', [
                'titulo' => 'Segurança',
                'erro' => null,
                'usuario' => $usuario,
                'dois_fatores' => true,
                'desafio' => 'desativar',
                'email_mascarado' => mascarar_email((string) $usuario['email']),
            ]);
            return;
        }
        if (campo('acao') === 'cancelar') {
            limpar_pendencia_2fa();
            flash('ok', 'Desativação cancelada.');
            redirect('/senha');
        }
        consumir_codigo_2fa(campo_raw('codigo'));
        definir_2fa((int) $usuario['id'], false);
        flash('ok', 'Verificação em dois fatores desativada.');
        redirect('/senha');
    } catch (ValidacaoException $e) {
        if (pendencia_2fa() === null) {
            flash('erro', $e->getMessage());
            redirect('/senha');
        }
        render('senha', [
            'titulo' => 'Segurança',
            'erro' => $e->getMessage(),
            'usuario' => $usuario,
            'dois_fatores' => true,
            'desafio' => 'desativar',
            'email_mascarado' => mascarar_email((string) $usuario['email']),
        ]);
    }
}

function mascarar_email(string $email): string
{
    $partes = explode('@', $email, 2);
    if (count($partes) !== 2) {
        return $email;
    }
    [$local, $dominio] = $partes;
    $inicio = mb_substr($local, 0, 2);
    return $inicio . str_repeat('*', max(3, mb_strlen($local) - 2)) . '@' . $dominio;
}

function tela_recuperar_senha(): void
{
    if (Auth::usuario() !== null) {
        redirect('/');
    }
    render('recuperar', [
        'titulo' => 'Recuperar senha',
        'erro' => null,
        'enviado' => false,
        'email' => '',
    ], true);
}

function pedir_recuperar_senha(): void
{
    if (Auth::usuario() !== null) {
        redirect('/');
    }
    $email = mb_strtolower(trim(campo('email')));
    try {
        exigir_rate_limit('recuperar', 5, 3600, $email);
        rate_limit_registrar('recuperar', 3600, $email);
        pedir_recuperacao_senha($email);
        render('recuperar', [
            'titulo' => 'Recuperar senha',
            'erro' => null,
            'enviado' => true,
            'email' => $email,
        ], true);
    } catch (ValidacaoException $e) {
        render('recuperar', [
            'titulo' => 'Recuperar senha',
            'erro' => $e->getMessage(),
            'enviado' => false,
            'email' => $email,
        ], true);
    }
}

function tela_nova_senha(string $token): void
{
    if (Auth::usuario() !== null) {
        redirect('/');
    }
    $pedido = buscar_recuperacao_por_token($token);
    if ($pedido === null || !(int) $pedido['ativo']) {
        render('recuperar_nova', [
            'titulo' => 'Nova senha',
            'erro' => 'Este link de recuperação é inválido ou expirou. Peça um novo.',
            'token' => null,
            'email' => '',
        ], true);
        return;
    }
    render('recuperar_nova', [
        'titulo' => 'Nova senha',
        'erro' => null,
        'token' => $token,
        'email' => mascarar_email((string) $pedido['email']),
    ], true);
}

function salvar_nova_senha(string $token): void
{
    if (Auth::usuario() !== null) {
        redirect('/');
    }
    try {
        concluir_recuperacao_senha($token);
        flash('ok', 'Senha redefinida. Entre com a nova senha.');
        redirect('/login');
    } catch (ValidacaoException $e) {
        $pedido = buscar_recuperacao_por_token($token);
        render('recuperar_nova', [
            'titulo' => 'Nova senha',
            'erro' => $e->getMessage(),
            'token' => $pedido === null ? null : $token,
            'email' => $pedido === null ? '' : mascarar_email((string) $pedido['email']),
        ], true);
    }
}
