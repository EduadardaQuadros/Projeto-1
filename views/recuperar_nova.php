<div class="cartao-login card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="marca-login">
            <span class="bola" aria-hidden="true"></span>
            <h1>Nova senha</h1>
            <?php if (!empty($email)): ?>
                <p>Conta <?= e($email) ?></p>
            <?php else: ?>
                <p>Redefina o acesso da sua conta</p>
            <?php endif; ?>
        </div>
        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger flash flash-erro" role="alert"><?= e($erro) ?></div>
        <?php endif; ?>
        <?php if (!empty($token)): ?>
            <form method="post" action="<?= e(url('/recuperar-senha/' . $token)) ?>" class="form">
                <?= csrf_field() ?>
                <label class="form-label" for="senha">Nova senha</label>
                <input class="form-control" id="senha" name="senha" type="password" autocomplete="new-password" required minlength="6">
                <label class="form-label" for="senha_confirmacao">Confirmar nova senha</label>
                <input class="form-control" id="senha_confirmacao" name="senha_confirmacao" type="password" autocomplete="new-password" required minlength="6">
                <button class="btn btn-primary" type="submit">Salvar nova senha</button>
            </form>
        <?php else: ?>
            <p class="dica"><a href="<?= e(url('/recuperar-senha')) ?>">Pedir um novo link</a></p>
        <?php endif; ?>
        <p class="dica"><a href="<?= e(url('/login')) ?>">Voltar ao login</a></p>
    </div>
</div>
