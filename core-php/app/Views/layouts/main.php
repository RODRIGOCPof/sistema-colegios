<?php
use App\Core\Auth;

/** @var string $content */
$initials = '';
foreach (preg_split('/\s+/', trim(Auth::nombre())) ?: [] as $part) {
    $initials .= mb_substr($part, 0, 1);
}
$initials = mb_strtoupper(mb_substr($initials, 0, 2));
?>
<!doctype html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Panel de módulos del sistema escolar">
    <title><?= e(APP_NAME) ?> · Panel de Módulos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' };</script>
    <link rel="stylesheet" href="<?= e(asset('css/styles.css')) ?>">
</head>
<body class="app-body">
<div class="app-shell">
    <header class="topbar">
        <div class="topbar-left">
            <a class="topbar-brand" href="<?= e(url('dashboard')) ?>">
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
                </span>
                <span class="brand-word"><?= e(APP_NAME) ?></span>
            </a>

            <nav class="topbar-tools" aria-label="Herramientas">
                <button type="button" class="icon-btn" data-theme-toggle title="Cambiar tema" aria-label="Cambiar tema">
                    <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
                    </svg>
                    <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/>
                    </svg>
                </button>
                <button type="button" class="icon-btn" data-soon="Configuración" title="Configuración" aria-label="Configuración">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2 2-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21h-3v-.1A1.7 1.7 0 0 0 10.8 19a1.7 1.7 0 0 0-1.9.3l-.1.1-2-2 .1-.1A1.7 1.7 0 0 0 7.2 15a1.7 1.7 0 0 0-1.5-1H5v-3h.1A1.7 1.7 0 0 0 7 9.8a1.7 1.7 0 0 0-.3-1.9l-.1-.1 2-2 .1.1A1.7 1.7 0 0 0 10.6 6a1.7 1.7 0 0 0 1-1.5V4h3v.1A1.7 1.7 0 0 0 15.6 6a1.7 1.7 0 0 0 1.9-.3l.1-.1 2 2-.1.1A1.7 1.7 0 0 0 19.2 10a1.7 1.7 0 0 0 1.5 1H21v3h-.1a1.7 1.7 0 0 0-1.5 1Z"/>
                    </svg>
                </button>
                <button type="button" class="icon-btn" data-soon="Asistente IA" title="Asistente IA" aria-label="Asistente IA">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M9.5 3a2.5 2.5 0 0 0-2.5 2.5v.5A3 3 0 0 0 5 9H4a2 2 0 0 0 0 4h1a3 3 0 0 0 2 2.9v.6A2.5 2.5 0 0 0 9.5 19H10v2m4-18h.5A2.5 2.5 0 0 1 17 5.5V6a3 3 0 0 1 2 2.9h1a2 2 0 0 1 0 4h-1a3 3 0 0 1-2 2.9v.6a2.5 2.5 0 0 1-2.5 2.5H14v2"/>
                    </svg>
                </button>
                <button type="button" class="icon-btn" data-soon="Filtros" title="Filtros" aria-label="Filtros">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M4 6h16M7 12h10M10 18h4"/>
                    </svg>
                </button>
            </nav>
        </div>

        <div class="topbar-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
            </svg>
            <input id="module-search" type="search" placeholder="Buscar módulos, alumnos o pagos..." autocomplete="off" aria-label="Buscar módulos">
            <kbd>/</kbd>
        </div>

        <div class="topbar-right">
            <span class="online-badge"><span class="pulse-dot"></span> ONLINE</span>
            <div class="user-chip">
                <span class="avatar"><?= e($initials) ?></span>
                <span class="user-meta">
                    <span class="user-name"><?= e(Auth::nombre()) ?></span>
                    <span class="user-email"><?= e(Auth::email()) ?></span>
                </span>
            </div>
            <a class="btn-exit" href="<?= e(url('logout')) ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9"/>
                </svg>
                <span>Salir</span>
            </a>
        </div>
    </header>

    <main class="app-main">
        <?= $content ?>
    </main>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
