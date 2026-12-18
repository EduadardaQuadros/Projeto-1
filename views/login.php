<div class="cartao-login card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="marca-login">
            <span class="bola" aria-hidden="true"></span>
            <h1><?= e(nome_app()) ?></h1>
            <p>Turmas, horários e matrículas</p>
        </div>
        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger flash flash-erro" role="alert"><?= e($erro) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/login')) ?>" class="form">
            <?= csrf_field() ?>
            <?php if (!empty($depois)): ?>
                <input type="hidden" name="depois" value="<?= e($depois) ?>">
            <?php endif; ?>
            <label class="form-label" for="email">E-mail</label>
            <input class="form-control" id="email" name="email" type="email" inputmode="email" autocomplete="username" required maxlength="180" value="<?= e($email ?? '') ?>">
            <label class="form-label" for="senha">Senha</label>
            <input class="form-control" id="senha" name="senha" type="password" autocomplete="current-password" required>
            <button class="btn btn-primary" type="submit">Entrar</button>
        </form>
        <p class="dica"><a href="<?= e(url('/recuperar-senha')) ?>">Esqueci minha senha</a></p>
    </div>
</div>
