<?php
use App\Core\Auth;

/** @var string $content */
$initials = '';
foreach (preg_split('/\s+/', trim(Auth::nombre())) ?: [] as $part) {
    $initials .= mb_substr($part, 0, 1);
}
$initials = mb_strtoupper(mb_substr($initials, 0, 2));
$seccion = (string) ($_GET['r'] ?? 'portal');
$nav = [
    'portal'            => 'Resumen',
    'portal/pagos'      => 'Pagos',
    'portal/asistencia' => 'Asistencia',
    'portal/notas'      => 'Notas',
    'portal/perfil'     => 'Mi perfil',
];
?>
<!doctype html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal del Apoderado · <?= e(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(asset('css/styles.css')) ?>">
</head>
<body class="app-body">
<div class="app-shell">
    <header class="topbar">
        <div class="topbar-left">
            <a class="topbar-brand" href="<?= e(url('portal')) ?>">
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
                </span>
                <span class="brand-word"><?= e(APP_NAME) ?></span>
                <span class="badge badge-info" style="margin-left:6px">Portal Apoderado</span>
            </a>
        </div>
        <div class="topbar-right">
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
        <nav class="tabs portal-tabs">
            <?php foreach ($nav as $ruta => $etiqueta): ?>
                <a class="tab <?= $seccion === $ruta ? 'active' : '' ?>" href="<?= e(url($ruta)) ?>"><?= e($etiqueta) ?></a>
            <?php endforeach; ?>
        </nav>
        <?= $content ?>
    </main>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
