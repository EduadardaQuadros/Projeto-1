<h1>Segurança</h1>
<?php if (!empty($erro)): ?>
    <p class="flash flash-erro" role="alert"><?= e($erro) ?></p>
<?php endif; ?>

<section class="bloco">
    <h2>Trocar senha</h2>
    <form method="post" action="<?= e(url('/senha')) ?>" class="form">
        <?= csrf_field() ?>
        <label for="senha_atual">Senha atual</label>
        <input id="senha_atual" name="senha_atual" type="password" autocomplete="current-password" required>
        <label for="senha">Nova senha</label>
        <input id="senha" name="senha" type="password" autocomplete="new-password" required minlength="6">
        <label for="senha_confirmacao">Confirmar nova senha</label>
        <input id="senha_confirmacao" name="senha_confirmacao" type="password" autocomplete="new-password" required minlength="6">
        <button class="btn" type="submit">Salvar senha</button>
    </form>
</section>

<section class="bloco">
    <h2>Verificação em dois fatores</h2>
    <p class="estado">Quando ativa, depois da senha você recebe um código por e-mail para concluir o login. Fica desativada por padrão.</p>

    <?php if (!empty($desafio)): ?>
        <p class="aviso aviso-ok">Digite o código enviado para <?= e($email_mascarado ?? '') ?>.</p>
        <form method="post" action="<?= e(url($desafio === 'ativar' ? '/senha/2fa/ativar/confirmar' : '/senha/2fa/desativar/confirmar')) ?>" class="form">
            <?= csrf_field() ?>
            <label for="codigo">Código de 6 dígitos</label>
            <input id="codigo" name="codigo" inputmode="numeric" autocomplete="one-time-code" required maxlength="6" pattern="[0-9]{6}" autofocus>
            <button class="btn" type="submit"><?= $desafio === 'ativar' ? 'Confirmar ativação' : 'Confirmar desativação' ?></button>
        </form>
        <div class="linha-acoes mt-2">
            <form method="post" action="<?= e(url($desafio === 'ativar' ? '/senha/2fa/ativar/confirmar' : '/senha/2fa/desativar/confirmar')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="acao" value="reenviar">
                <button class="btn btn-secundario btn-linha" type="submit">Reenviar código</button>
            </form>
            <form method="post" action="<?= e(url($desafio === 'ativar' ? '/senha/2fa/ativar/confirmar' : '/senha/2fa/desativar/confirmar')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="acao" value="cancelar">
                <button class="btn btn-perigo" type="submit">Cancelar</button>
            </form>
        </div>
    <?php elseif (!empty($dois_fatores)): ?>
        <p class="aviso aviso-ok">Dois fatores está ativo neste login.</p>
        <form method="post" action="<?= e(url('/senha/2fa/desativar')) ?>" class="form">
            <?= csrf_field() ?>
            <label for="senha_atual_2fa_off">Senha atual</label>
            <input id="senha_atual_2fa_off" name="senha_atual" type="password" autocomplete="current-password" required>
            <button class="btn btn-secundario" type="submit">Desativar dois fatores</button>
        </form>
    <?php else: ?>
        <p class="aviso">Dois fatores está desativado.</p>
        <form method="post" action="<?= e(url('/senha/2fa/ativar')) ?>" class="form">
            <?= csrf_field() ?>
            <label for="senha_atual_2fa_on">Senha atual</label>
            <input id="senha_atual_2fa_on" name="senha_atual" type="password" autocomplete="current-password" required>
            <button class="btn" type="submit">Ativar dois fatores</button>
        </form>
    <?php endif; ?>
</section>
