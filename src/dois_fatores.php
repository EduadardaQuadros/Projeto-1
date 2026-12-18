<?php

declare(strict_types=1);

function mail_config(): array
{
    $arquivo = dirname(__DIR__) . '/config/mail.php';
    $padrao = [
        'from_nome' => 'Escola de Vôlei',
        'from_email' => 'noreply@localhost',
        'driver' => 'log',
    ];
    if (!is_file($arquivo)) {
        return $padrao;
    }
    $config = require $arquivo;
    if (!is_array($config)) {
        return $padrao;
    }
    return array_merge($padrao, $config);
}

function enviar_email(string $para, string $assunto, string $corpo): void
{
    $config = mail_config();
    $deNome = (string) $config['from_nome'];
    $deEmail = (string) $config['from_email'];
    $driver = (string) $config['driver'];

    // Não grava códigos 2FA nem links de reset em log/.
    if ($driver === 'log') {
        registrar_log("E-mail preparado para {$para} ({$assunto}) — conteúdo omitido.", 'email');
        return;
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'From: ' . sprintf('%s <%s>', $deNome, $deEmail),
        'Reply-To: ' . $deEmail,
        'X-Mailer: PHP/' . PHP_VERSION,
    ];
    $assuntoMime = '=?UTF-8?B?' . base64_encode($assunto) . '?=';
    $ok = @mail($para, $assuntoMime, $corpo, implode("\r\n", $headers));
    if (!$ok) {
        registrar_log("Falha ao enviar e-mail para {$para}: {$assunto}", 'email');
        throw new ValidacaoException('Não foi possível enviar o e-mail agora. Tente de novo em alguns minutos.');
    }
}

function gerar_codigo_2fa(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function limpar_pendencia_2fa(): void
{
    unset($_SESSION['2fa']);
}

function pendencia_2fa(): ?array
{
    $dados = $_SESSION['2fa'] ?? null;
    if (!is_array($dados)) {
        return null;
    }
    if ((int) ($dados['expira'] ?? 0) < time()) {
        limpar_pendencia_2fa();
        return null;
    }
    return $dados;
}

function iniciar_desafio_2fa(array $usuario, string $depois = '', string $motivo = 'login'): void
{
    $codigo = gerar_codigo_2fa();
    $_SESSION['2fa'] = [
        'usuario_id' => (int) $usuario['id'],
        'email' => (string) $usuario['email'],
        'nome' => (string) $usuario['nome'],
        'depois' => $depois,
        'motivo' => $motivo,
        'codigo_hash' => password_hash($codigo, PASSWORD_DEFAULT),
        'expira' => time() + 600,
        'reenvio' => time() + 45,
        'tentativas' => 0,
    ];
    enviar_codigo_2fa((string) $usuario['email'], (string) $usuario['nome'], $codigo, $motivo);
}

function enviar_codigo_2fa(string $email, string $nome, string $codigo, string $motivo): void
{
    $acao = $motivo === 'ativar'
        ? 'ativar a verificação em dois fatores'
        : ($motivo === 'desativar' ? 'desativar a verificação em dois fatores' : 'entrar na Escola de Vôlei');
    $corpo = "Olá, {$nome}.\n\n"
        . "Seu código para {$acao} é: {$codigo}\n\n"
        . "Ele vale por 10 minutos. Se você não pediu isso, ignore este e-mail.\n";
    enviar_email($email, 'Código de verificação', $corpo);
}

function reenviar_codigo_2fa(): void
{
    $pendente = pendencia_2fa();
    if ($pendente === null) {
        throw new ValidacaoException('A verificação expirou. Entre de novo.');
    }
    if ((int) $pendente['reenvio'] > time()) {
        $segundos = (int) $pendente['reenvio'] - time();
        throw new ValidacaoException('Aguarde ' . $segundos . 's para reenviar o código.');
    }
    $codigo = gerar_codigo_2fa();
    $_SESSION['2fa']['codigo_hash'] = password_hash($codigo, PASSWORD_DEFAULT);
    $_SESSION['2fa']['expira'] = time() + 600;
    $_SESSION['2fa']['reenvio'] = time() + 45;
    $_SESSION['2fa']['tentativas'] = 0;
    enviar_codigo_2fa(
        (string) $pendente['email'],
        (string) $pendente['nome'],
        $codigo,
        (string) $pendente['motivo']
    );
}

function consumir_codigo_2fa(string $codigoInformado): array
{
    $pendente = pendencia_2fa();
    if ($pendente === null) {
        throw new ValidacaoException('A verificação expirou. Entre de novo.');
    }
    if ((int) $pendente['tentativas'] >= 5) {
        limpar_pendencia_2fa();
        throw new ValidacaoException('Muitas tentativas. Entre de novo.');
    }
    $codigoInformado = preg_replace('/\D+/', '', $codigoInformado) ?? '';
    if (strlen($codigoInformado) !== 6 || !password_verify($codigoInformado, (string) $pendente['codigo_hash'])) {
        $_SESSION['2fa']['tentativas'] = (int) $pendente['tentativas'] + 1;
        throw new ValidacaoException('Código inválido.');
    }
    $usuario = q1(
        'SELECT id, nome, email, papel, ativo, dois_fatores, sessao_versao FROM usuarios WHERE id = ?',
        [(int) $pendente['usuario_id']]
    );
    if ($usuario === null || !(int) $usuario['ativo']) {
        limpar_pendencia_2fa();
        throw new ValidacaoException('Acesso desativado. Fale com a equipe da escola.');
    }
    $resultado = [
        'usuario' => $usuario,
        'depois' => (string) ($pendente['depois'] ?? ''),
        'motivo' => (string) ($pendente['motivo'] ?? 'login'),
    ];
    limpar_pendencia_2fa();
    return $resultado;
}

function usuario_tem_2fa(int $usuarioId): bool
{
    $linha = q1('SELECT dois_fatores FROM usuarios WHERE id = ?', [$usuarioId]);
    return $linha !== null && (int) $linha['dois_fatores'] === 1;
}

function definir_2fa(int $usuarioId, bool $ativo): void
{
    exec_sql('UPDATE usuarios SET dois_fatores = ? WHERE id = ?', [$ativo ? 1 : 0, $usuarioId]);
}

function confirmar_senha_atual(int $usuarioId, string $senha): void
{
    $atual = q1('SELECT senha_hash FROM usuarios WHERE id = ?', [$usuarioId]);
    if ($atual === null || !password_verify($senha, $atual['senha_hash'])) {
        throw new ValidacaoException('A senha atual não confere.');
    }
}

function limpar_tokens_recuperacao_expirados(): void
{
    exec_sql('DELETE FROM recuperacao_senha WHERE expira_em < NOW()');
}

function pedir_recuperacao_senha(string $email): void
{
    limpar_tokens_recuperacao_expirados();
    $email = mb_strtolower(trim($email));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new ValidacaoException('Informe um e-mail válido.');
    }
    $usuario = q1(
        'SELECT id, nome, email, ativo FROM usuarios WHERE email = ?',
        [$email]
    );
    // Resposta igual nos dois casos para não revelar se o e-mail existe.
    if ($usuario === null || !(int) $usuario['ativo']) {
        return;
    }
    $recente = q1(
        'SELECT id FROM recuperacao_senha
         WHERE usuario_id = ? AND criado_em > DATE_SUB(NOW(), INTERVAL 1 MINUTE)',
        [(int) $usuario['id']]
    );
    if ($recente !== null) {
        return;
    }
    exec_sql('DELETE FROM recuperacao_senha WHERE usuario_id = ?', [(int) $usuario['id']]);
    $token = bin2hex(random_bytes(32));
    exec_sql(
        'INSERT INTO recuperacao_senha (usuario_id, token_hash, expira_em)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))',
        [(int) $usuario['id'], hash('sha256', $token)]
    );
    $link = url_absoluta('/recuperar-senha/' . $token);
    $corpo = "Olá, {$usuario['nome']}.\n\n"
        . "Recebemos um pedido para redefinir a senha da sua conta na Escola de Vôlei.\n\n"
        . "Abra este link em até 1 hora:\n{$link}\n\n"
        . "Se você não pediu isso, ignore este e-mail.\n";
    enviar_email((string) $usuario['email'], 'Recuperação de senha', $corpo);
}

function buscar_recuperacao_por_token(string $token): ?array
{
    limpar_tokens_recuperacao_expirados();
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    return q1(
        'SELECT r.id, r.usuario_id, u.nome, u.email, u.ativo
         FROM recuperacao_senha r
         JOIN usuarios u ON u.id = r.usuario_id
         WHERE r.token_hash = ? AND r.expira_em >= NOW()',
        [hash('sha256', $token)]
    );
}

function concluir_recuperacao_senha(string $token): void
{
    $pedido = buscar_recuperacao_por_token($token);
    if ($pedido === null || !(int) $pedido['ativo']) {
        throw new ValidacaoException('Este link de recuperação é inválido ou expirou. Peça um novo.');
    }
    $hash = validar_nova_senha(true);
    $usuarioId = (int) $pedido['usuario_id'];
    exec_sql(
        'UPDATE usuarios SET senha_hash = ?, sessao_versao = sessao_versao + 1 WHERE id = ?',
        [$hash, $usuarioId]
    );
    exec_sql('DELETE FROM recuperacao_senha WHERE usuario_id = ?', [$usuarioId]);
    limpar_pendencia_2fa();
}
