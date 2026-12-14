<?php
/** @var array  $modulos */
/** @var int    $totalModulos */
/** @var string $rol */
/** @var array|null $colegio */
/** @var string|null $error */
/** @var string|null $success */
?>

<section class="panel-head">
    <div>
        <h1 class="panel-title">
            Panel de Módulos
            <span class="count-badge"><?= (int) $totalModulos ?> módulos</span>
        </h1>
        <p class="panel-subtitle">Accede rápidamente a las funciones principales del sistema</p>
    </div>
    <div class="panel-head-right">
        <span class="info-chip" title="Colegio activo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M15 9h.01M9 13h.01M15 13h.01"/>
            </svg>
            <?= e($colegio['nombre'] ?? APP_NAME) ?>
        </span>
        <span class="info-chip" title="Rol del usuario">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M12 2 4 6v6c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6l-8-4Z"/><path d="m9 12 2 2 4-4"/>
            </svg>
            <?= e(ucfirst($rol)) ?>
            <span class="chip-sep">·</span>
            <strong><?= count($modulos) ?></strong> disponibles
        </span>
    </div>
</section>

<?php if ($error): ?>
    <div class="alert alert-error" role="alert">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/>
        </svg>
        <span><?= e($error) ?></span>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success" role="alert">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>
        </svg>
        <span><?= e($success) ?></span>
    </div>
<?php endif; ?>

<div class="modules-grid" id="modules-grid">
    <?php foreach ($modulos as $modulo): ?>
        <button type="button"
                class="module-card"
                data-module="<?= e($modulo['nombre']) ?>"
                data-description="<?= e($modulo['descripcion'] ?? '') ?>"
                data-url="<?= e($modulo['ruta'] ?? '') ?>">
            <span class="module-icon"><?= folder_icon((string) $modulo['color']) ?></span>
            <span class="module-text">
                <span class="module-name"><?= e($modulo['nombre']) ?></span>
                <span class="module-desc"><?= e($modulo['descripcion'] ?? '') ?></span>
            </span>
            <svg class="module-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="m9 6 6 6-6 6"/>
            </svg>
        </button>
    <?php endforeach; ?>
</div>

<p class="empty-search" id="empty-search" hidden>No se encontraron módulos con ese nombre.</p>
