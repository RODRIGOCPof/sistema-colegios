<?php
/** @var Throwable $error */
/** @var string $content */
?>
<!doctype html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Error · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/styles.css')) ?>">
</head>
<body class="auth-body">
    <div class="auth-shell">
        <div class="auth-brand">
            <span class="brand-mark">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
            </span>
            <span class="brand-word"><?= e(APP_NAME) ?></span>
        </div>
        <section class="auth-card">
            <h1 class="auth-title">Algo salió mal</h1>
            <p class="auth-subtitle">No se pudo procesar la solicitud.</p>
            <?php if (env('APP_DEBUG', false) === true): ?>
                <pre class="error-detail"><?= e($error->getMessage()) ?></pre>
            <?php endif; ?>
            <a class="btn-primary" href="<?= e(url('dashboard')) ?>">Volver al panel</a>
        </section>
    </div>
</body>
</html>
