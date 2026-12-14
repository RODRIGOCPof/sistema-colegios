<?php
/** @var string|null $error */
/** @var string|null $success */
?>
<section class="auth-card">
    <div class="auth-card-head">
        <h1 class="auth-title">Iniciar sesión</h1>
        <p class="auth-subtitle">Accede al panel de tu institución</p>
    </div>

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

    <form method="post" action="<?= e(url('login')) ?>" class="auth-form" autocomplete="on">
        <?= csrf_field() ?>

        <label class="field-label" for="subdominio">Colegio (subdominio)</label>
        <div class="field-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M15 9h.01M9 13h.01M15 13h.01M9 17h.01M15 17h.01"/>
            </svg>
            <input id="subdominio" name="subdominio" type="text" required
                   value="<?= old('subdominio', (string) env('DEFAULT_SUBDOMINIO', 'demo')) ?>"
                   placeholder="demo" spellcheck="false" autocomplete="organization">
        </div>

        <label class="field-label" for="email">Correo electrónico</label>
        <div class="field-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>
            </svg>
            <input id="email" name="email" type="email" required
                   value="<?= old('email') ?>" placeholder="admin@demo.local" autocomplete="username">
        </div>

        <label class="field-label" for="password">Contraseña</label>
        <div class="field-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>
            </svg>
            <input id="password" name="password" type="password" required
                   placeholder="••••••••" autocomplete="current-password">
            <button type="button" class="field-action" data-toggle-password aria-label="Mostrar contraseña">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
                </svg>
            </button>
        </div>

        <button type="submit" class="btn-primary">
            <span>Ingresar al sistema</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M5 12h14m-6-6 6 6-6 6"/>
            </svg>
        </button>
    </form>

    <div class="demo-hint">
        <span class="demo-dot"></span>
        Demo: <strong>demo</strong> · <strong>admin@demo.local</strong> · <strong>admin123</strong>
    </div>
</section>
