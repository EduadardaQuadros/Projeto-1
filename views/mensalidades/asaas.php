<?php
$baseUrl = old($old, 'base_url', (string) ($config['base_url'] ?? 'https://api-sandbox.asaas.com/v3'));
$webhookToken = old($old, 'webhook_token', (string) ($config['webhook_token'] ?? ''));
$sandbox = 'https://api-sandbox.asaas.com/v3';
$producao = 'https://api.asaas.com/v3';
?>
<?php parte('menu_mensalidades'); ?>
<h1>Configuração Asaas</h1>
<?php if (!empty($erro)): ?>
    <p class="flash flash-erro" role="alert"><?= e($erro) ?></p>
<?php endif; ?>
<?php if (!empty($configurado)): ?>
    <p class="aviso aviso-ok">Asaas conectado. Chave atual: <?= e($chave_mascarada) ?></p>
<?php else: ?>
    <p class="aviso">Asaas ainda não está configurado. Sem a chave, ninguém consegue pagar pela área de pagamentos.</p>
<?php endif; ?>
<form method="post" action="<?= e(url('/mensalidades/asaas')) ?>" class="form bloco">
    <?= csrf_field() ?>
    <label for="api_key">Chave da API</label>
    <input id="api_key" name="api_key" type="password" autocomplete="off" maxlength="200" placeholder="<?= !empty($configurado) ? 'Deixe em branco para manter a atual' : '$aact_...' ?>">
    <p class="estado">A chave começa com <strong>$aact_</strong>. Você encontra em Integrações → API Key no painel do Asaas.</p>
    <label for="base_url">Ambiente</label>
    <select id="base_url" name="base_url" required>
        <option value="<?= e($sandbox) ?>"<?= $baseUrl === $sandbox ? ' selected' : '' ?>>Sandbox (testes)</option>
        <option value="<?= e($producao) ?>"<?= $baseUrl === $producao ? ' selected' : '' ?>>Produção</option>
    </select>
    <label for="webhook_token">Token do webhook</label>
    <input id="webhook_token" name="webhook_token" required minlength="32" maxlength="120" value="<?= e($webhookToken) ?>" autocomplete="off">
    <p class="estado">Use um token aleatório com pelo menos 32 caracteres e cadastre o mesmo no webhook do Asaas. Endereço:</p>
    <label for="webhook_url">URL do webhook</label>
    <input id="webhook_url" type="text" readonly value="<?= e($webhook_url) ?>">
    <button class="btn" type="submit">Salvar configuração</button>
</form>
<p><a href="<?= e(url('/mensalidades')) ?>">Voltar às mensalidades</a></p>
