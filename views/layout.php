<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#12355b">
    <title><?= e($titulo) ?> · <?= e(nome_app()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/app.css') ?>">
</head>
<body class="<?= !empty($publico) ? 'publico' : 'app' ?>">
<?php if (!empty($publico)): ?>
    <main class="container miolo-publico py-4">
        <?php if (!empty($flash) && is_array($flash)): ?>
            <div class="alert alert-<?= ($flash['tipo'] ?? '') === 'ok' ? 'success' : 'danger' ?> flash flash-<?= ($flash['tipo'] ?? '') === 'ok' ? 'ok' : 'erro' ?> mb-3" role="status">
                <?= e($flash['msg'] ?? '') ?>
            </div>
        <?php endif; ?>
        <?= $conteudo ?>
    </main>
<?php else: ?>
    <nav class="navbar navbar-expand-lg navbar-dark topo sticky-top">
        <div class="container-fluid px-3">
            <a class="navbar-brand fw-bold marca-topo" href="<?= e(url('/')) ?>"><?= e(nome_app()) ?></a>
            <?php if (!empty($usuario)): ?>
                <div class="d-flex align-items-center gap-2 ms-auto topo-acoes">
                    <div class="quem text-end d-none d-sm-block">
                        <strong class="d-block text-white"><?= e($usuario['nome']) ?></strong>
                        <span class="small"><?= e(papel_label($usuario['papel'])) ?></span>
                    </div>
                    <?php if ($usuario['papel'] === 'equipe'): ?>
                        <a class="btn btn-sm btn-outline-light" href="<?= e(url('/senha')) ?>">Segurança</a>
                    <?php endif; ?>
                    <form class="topo-sair m-0" method="post" action="<?= e(url('/sair')) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-light" type="submit">Sair</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </nav>
    <main class="container miolo py-3 py-md-4">
        <?php if (!empty($flash) && is_array($flash)): ?>
            <div class="alert alert-<?= ($flash['tipo'] ?? '') === 'ok' ? 'success' : 'danger' ?> flash flash-<?= ($flash['tipo'] ?? '') === 'ok' ? 'ok' : 'erro' ?>" role="status">
                <?= e($flash['msg'] ?? '') ?>
            </div>
        <?php endif; ?>
        <?= $conteudo ?>
    </main>
    <?php if (!empty($usuario)): ?>
        <nav class="nav-app navbar fixed-bottom bg-white border-top" aria-label="Principal">
            <div class="container-fluid px-0">
                <div class="d-flex w-100">
                    <?php
                    if ($usuario['papel'] === 'equipe') {
                        $itens = [['/', 'Início'], ['/turmas', 'Turmas'], ['/alunos', 'Alunos'], ['/professores', 'Professores'], ['/responsaveis', 'Responsáveis'], ['/mensalidades', 'Mensalidades']];
                    } elseif ($usuario['papel'] === 'professor') {
                        $itens = [['/', 'Início'], ['/senha', 'Segurança']];
                    } else {
                        $itens = [['/', 'Início'], ['/pagamentos', 'Pagamentos'], ['/senha', 'Segurança']];
                    }
                    foreach ($itens as [$href, $rotulo]):
                    ?>
                        <a class="nav-app-link flex-fill<?= nav_ativo($href) ? ' active' : '' ?>" href="<?= e(url($href)) ?>"<?= nav_ativo($href) ? ' aria-current="page"' : '' ?>><?= e($rotulo) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
<script src="<?= e(url('/assets/js/app.js')) ?>?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
