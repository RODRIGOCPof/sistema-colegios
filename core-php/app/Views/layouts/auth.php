<?php
/** @var string $content */
?>
<!doctype html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Acceso al sistema escolar multi-tenant">
    <title>Iniciar sesión · <?= e(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(asset('css/styles.css')) ?>">
</head>
<body class="auth-split-body">
    <div class="auth-split">
        <aside class="auth-split-brand" aria-label="Identidad del sistema">
            <div class="auth-split-glow" aria-hidden="true"></div>
            <div class="auth-split-brand-inner">
                <img src="<?= e(asset('img/logo-codexproj-dark.png')) ?>"
                     alt="Codexproj · Software & Systems"
                     class="auth-brand-img auth-brand-img-dark">
                <img src="<?= e(asset('img/logo-codexproj.jpg')) ?>"
                     alt="Codexproj · Software & Systems"
                     class="auth-brand-img auth-brand-img-light">
                <p class="auth-split-desc">
                    Plataforma integral multi-colegio para gestión académica, matrículas, tesorería y control de asistencia QR en tiempo real.
                </p>
                <div class="auth-split-pills">
                    <span>Multi-tenant</span>
                    <span>Pensiones</span>
                    <span>Portería QR</span>
                </div>
            </div>
        </aside>

        <main class="auth-split-panel">
            <button type="button" class="icon-btn auth-theme-btn" data-theme-toggle title="Cambiar tema" aria-label="Cambiar tema">
                <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
                </svg>
                <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/>
                </svg>
            </button>

            <div class="auth-shell">
                <?= $content ?>
                <p class="auth-footer">Sistema escolar multi-tenant · PHP 8 + PDO</p>
            </div>
        </main>
    </div>
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
