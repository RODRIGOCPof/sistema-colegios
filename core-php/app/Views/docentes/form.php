<?php
/** @var array|null $docente @var array $usuarios @var array $errors */
$esEdicion = $docente !== null;
$action = $esEdicion ? url('docentes/update') : url('docentes/store');
$valor = static fn(string $key, string $default = ''): string => old($key, $default);
?>
<section class="page-head">
    <div>
        <h1 class="page-title"><?= $esEdicion ? 'Editar docente' : 'Nuevo docente' ?></h1>
        <p class="page-subtitle">Datos del profesor y vínculo opcional con su usuario del sistema</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('docentes')) ?>">← Volver al listado</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<form method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($docente['id'] ?? 0) ?>">

    <section class="card-panel">
        <div class="card-panel-head"><h2 class="card-panel-title">Ficha del docente</h2></div>
        <div class="card-panel-body">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="dni">DNI *</label>
                    <input id="dni" name="dni" required value="<?= $valor('dni', (string) ($docente['dni'] ?? '')) ?>">
                    <?= field_error('dni', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="especialidad">Especialidad</label>
                    <input id="especialidad" name="especialidad" value="<?= $valor('especialidad', (string) ($docente['especialidad'] ?? '')) ?>" placeholder="Ej. Matemática, Comunicación">
                </div>
                <div class="form-group">
                    <label for="nombres">Nombres *</label>
                    <input id="nombres" name="nombres" required value="<?= $valor('nombres', (string) ($docente['nombres'] ?? '')) ?>">
                    <?= field_error('nombres', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="apellidos">Apellidos *</label>
                    <input id="apellidos" name="apellidos" required value="<?= $valor('apellidos', (string) ($docente['apellidos'] ?? '')) ?>">
                    <?= field_error('apellidos', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="email">Correo</label>
                    <input id="email" name="email" type="email" value="<?= $valor('email', (string) ($docente['email'] ?? '')) ?>">
                    <?= field_error('email', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="telefono">Teléfono / WhatsApp</label>
                    <input id="telefono" name="telefono" value="<?= $valor('telefono', (string) ($docente['telefono'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label for="usuario_id">Cuenta de usuario (rol docente)</label>
                    <select id="usuario_id" name="usuario_id">
                        <?php $uidSel = (int) old('usuario_id', (string) ($docente['usuario_id'] ?? '0')); ?>
                        <option value="">Sin vincular</option>
                        <?php foreach ($usuarios as $u): ?>
                            <option value="<?= e($u['id']) ?>" <?= $uidSel === (int) $u['id'] ? 'selected' : '' ?>>
                                <?= e($u['nombre']) ?> (<?= e($u['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('usuario_id', $errors) ?>
                    <span class="hint">Puedes crear cuentas con rol «Docente» desde el módulo Usuarios.</span>
                </div>
                <div class="form-group">
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado">
                        <?php $estSel = old('estado', (string) ($docente['estado'] ?? 'activo')); ?>
                        <option value="activo" <?= $estSel === 'activo' ? 'selected' : '' ?>>Activo</option>
                        <option value="inactivo" <?= $estSel === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>
            </div>
        </div>
    </section>

    <div class="form-actions">
        <button class="btn btn-primary-solid" type="submit"><?= $esEdicion ? 'Guardar cambios' : 'Registrar docente' ?></button>
        <a class="btn" href="<?= e(url('docentes')) ?>">Cancelar</a>
    </div>
</form>
