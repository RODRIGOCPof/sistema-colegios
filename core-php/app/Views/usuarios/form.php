<?php
use App\Core\Auth;

/** @var array|null $usuario @var array $roles @var array $errors */
$esEdicion = $usuario !== null;
$action = $esEdicion ? url('usuarios/update') : url('usuarios/store');
$valor = static fn(string $key, string $default = ''): string => old($key, $default);
$etiquetasRol = [
    'superadmin' => 'Superadmin (acceso total)',
    'director'   => 'Director',
    'secretaria' => 'Secretaría',
    'tesoreria'  => 'Tesorería',
    'docente'    => 'Docente',
    'apoderado'  => 'Apoderado',
];
?>
<section class="page-head">
    <div>
        <h1 class="page-title"><?= $esEdicion ? 'Editar usuario' : 'Nuevo usuario' ?></h1>
        <p class="page-subtitle">Define los datos de acceso y el rol dentro de la institución</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('usuarios')) ?>">← Volver al listado</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<form method="post" action="<?= e($action) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($usuario['id'] ?? 0) ?>">

    <section class="card-panel">
        <div class="card-panel-head"><h2 class="card-panel-title">Cuenta y permisos</h2></div>
        <div class="card-panel-body">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="nombres">Nombres *</label>
                    <input id="nombres" name="nombres" required value="<?= $valor('nombres', (string) ($usuario['nombres'] ?? '')) ?>">
                    <?= field_error('nombres', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="apellidos">Apellidos *</label>
                    <input id="apellidos" name="apellidos" required value="<?= $valor('apellidos', (string) ($usuario['apellidos'] ?? '')) ?>">
                    <?= field_error('apellidos', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="email">Correo electrónico *</label>
                    <input id="email" name="email" type="email" required value="<?= $valor('email', (string) ($usuario['email'] ?? '')) ?>" placeholder="usuario@colegio.local">
                    <?= field_error('email', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="rol">Rol *</label>
                    <select id="rol" name="rol" required>
                        <?php $rolSel = old('rol', (string) ($usuario['rol'] ?? 'docente')); ?>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= e($r) ?>" <?= $rolSel === $r ? 'selected' : '' ?>>
                                <?= e($etiquetasRol[$r] ?? ucfirst($r)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('rol', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="password"><?= $esEdicion ? 'Nueva contraseña (opcional)' : 'Contraseña *' ?></label>
                    <input id="password" name="password" type="password" <?= $esEdicion ? '' : 'required' ?> minlength="6" placeholder="<?= $esEdicion ? 'Dejar vacío para mantener la actual' : 'Mínimo 6 caracteres' ?>">
                    <?= field_error('password', $errors) ?>
                </div>
                <div class="form-group" style="justify-content:center">
                    <?php
                    $activoChecked = old('activo', $esEdicion ? ((bool) $usuario['activo'] ? '1' : '0') : '1') === '1';
                    $esActual = $esEdicion && (int) $usuario['id'] === Auth::id();
                    ?>
                    <label style="flex-direction:row;align-items:center;gap:8px;margin-top:18px">
                        <input type="checkbox" name="activo" value="1" style="width:auto;height:auto"
                            <?= $activoChecked ? 'checked' : '' ?>
                            <?= $esActual ? 'onclick="return false;"' : '' ?>>
                        Usuario activo (puede iniciar sesión)
                    </label>
                    <?= field_error('activo', $errors) ?>
                </div>
            </div>
        </div>
    </section>

    <div class="form-actions">
        <button class="btn btn-primary-solid" type="submit"><?= $esEdicion ? 'Guardar cambios' : 'Crear usuario' ?></button>
        <a class="btn" href="<?= e(url('usuarios')) ?>">Cancelar</a>
    </div>
</form>
