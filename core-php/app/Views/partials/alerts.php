<?php
/** Mensajes flash compartidos. Variables: $errors (array), $success (string). */
$errors = $errors ?? [];
$success = $success ?? '';
?>
<?php if (!empty($errors)): ?>
    <?php foreach ((array) $errors as $mensaje): ?>
        <div class="alert alert-error" role="alert">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/>
            </svg>
            <span><?= e(is_array($mensaje) ? implode(' ', $mensaje) : $mensaje) ?></span>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success" role="alert">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>
        </svg>
        <span><?= e($success) ?></span>
    </div>
<?php endif; ?>
