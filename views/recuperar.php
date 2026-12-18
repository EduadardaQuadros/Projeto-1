<div class="cartao-login card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="marca-login">
            <span class="bola" aria-hidden="true"></span>
            <h1>Recuperar senha</h1>
            <p><?= !empty($enviado) ? 'Confira a caixa de entrada' : 'Informe o e-mail da sua conta' ?></p>
        </div>
        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger flash flash-erro" role="alert"><?= e($erro) ?></div>
        <?php endif; ?>
        <?php if (!empty($enviado)): ?>
            <div class="alert alert-success flash flash-ok" role="status">
                Se existir uma conta ativa com esse e-mail, enviamos um link para redefinir a senha. Confira também a caixa de spam.
            </div>
            <p class="dica"><a href="<?= e(url('/login')) ?>">Voltar ao login</a></p>
        <?php else: ?>
            <form method="post" action="<?= e(url('/recuperar-senha')) ?>" class="form">
                <?= csrf_field() ?>
                <label class="form-label" for="email">E-mail da conta</label>
                <input class="form-control" id="email" name="email" type="email" inputmode="email" autocomplete="username" required maxlength="180" value="<?= e($email ?? '') ?>">
                <button class="btn btn-primary" type="submit">Enviar link</button>
            </form>
            <p class="dica"><a href="<?= e(url('/login')) ?>">Voltar ao login</a></p>
        <?php endif; ?>
    </div>
</div>
