<div class="cartao-login card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="marca-login">
            <span class="bola" aria-hidden="true"></span>
            <h1>Verificação</h1>
            <p>Enviamos um código para<br><strong><?= e($email) ?></strong></p>
        </div>
        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger flash flash-erro" role="alert"><?= e($erro) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/login/2fa')) ?>" class="form">
            <?= csrf_field() ?>
            <label class="form-label" for="codigo">Código de 6 dígitos</label>
            <input class="form-control" id="codigo" name="codigo" inputmode="numeric" autocomplete="one-time-code" required maxlength="6" pattern="[0-9]{6}" autofocus>
            <button class="btn btn-primary" type="submit">Confirmar e entrar</button>
        </form>
        <form method="post" action="<?= e(url('/login/2fa')) ?>" class="form mt-2">
            <?= csrf_field() ?>
            <input type="hidden" name="acao" value="reenviar">
            <button class="btn btn-secundario" type="submit">Reenviar código</button>
        </form>
        <p class="dica"><a href="<?= e(url('/login')) ?>">Voltar ao login</a></p>
    </div>
</div>
