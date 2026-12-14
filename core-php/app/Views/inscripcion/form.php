<?php
/** @var array|null $alumno @var array|null $apoderado @var array $errors */
$esEdicion = $alumno !== null;
$action = $esEdicion ? url('inscripcion/update') : url('inscripcion/store');
$valor = static fn(string $key, string $default = ''): string => old($key, (string) ($default));
?>
<section class="page-head">
    <div>
        <h1 class="page-title"><?= $esEdicion ? 'Editar alumno' : 'Nueva inscripción' ?></h1>
        <p class="page-subtitle">Datos del estudiante y del apoderado responsable</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('inscripcion')) ?>">← Volver al listado</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<form method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($alumno['id'] ?? 0) ?>">
    <input type="hidden" name="apoderado_id" value="<?= e($apoderado['id'] ?? 0) ?>">

    <section class="card-panel">
        <div class="card-panel-head"><h2 class="card-panel-title">Datos del alumno</h2></div>
        <div class="card-panel-body">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="dni">DNI *</label>
                    <input id="dni" name="dni" required value="<?= $valor('dni', (string) ($alumno['dni'] ?? '')) ?>">
                    <?= field_error('dni', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="codigo_carnet">Código de carné</label>
                    <input id="codigo_carnet" name="codigo_carnet"
                           value="<?= $valor('codigo_carnet', (string) ($alumno['codigo_carnet'] ?? '')) ?>"
                           placeholder="Se genera automáticamente">
                    <span class="hint">Se usará para la lectura QR en la Fase 3.</span>
                </div>
                <div class="form-group">
                    <label for="nombres">Nombres *</label>
                    <input id="nombres" name="nombres" required value="<?= $valor('nombres', (string) ($alumno['nombres'] ?? '')) ?>">
                    <?= field_error('nombres', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="apellidos">Apellidos *</label>
                    <input id="apellidos" name="apellidos" required value="<?= $valor('apellidos', (string) ($alumno['apellidos'] ?? '')) ?>">
                    <?= field_error('apellidos', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="fecha_nacimiento">Fecha de nacimiento *</label>
                    <input id="fecha_nacimiento" name="fecha_nacimiento" type="date" required
                           value="<?= $valor('fecha_nacimiento', (string) ($alumno['fecha_nacimiento'] ?? '')) ?>">
                    <?= field_error('fecha_nacimiento', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="sexo">Sexo *</label>
                    <select id="sexo" name="sexo" required>
                        <?php $sexo = old('sexo', (string) ($alumno['sexo'] ?? '')); ?>
                        <option value="">Seleccionar</option>
                        <option value="M" <?= $sexo === 'M' ? 'selected' : '' ?>>Masculino</option>
                        <option value="F" <?= $sexo === 'F' ? 'selected' : '' ?>>Femenino</option>
                    </select>
                    <?= field_error('sexo', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="foto_url">URL de foto</label>
                    <input id="foto_url" name="foto_url" value="<?= $valor('foto_url', (string) ($alumno['foto_url'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado">
                        <?php $estado = old('estado', (string) ($alumno['estado'] ?? 'activo')); ?>
                        <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activo</option>
                        <option value="retirado" <?= $estado === 'retirado' ? 'selected' : '' ?>>Retirado</option>
                        <option value="trasladado" <?= $estado === 'trasladado' ? 'selected' : '' ?>>Trasladado</option>
                    </select>
                </div>
            </div>
        </div>
    </section>

    <section class="card-panel">
        <div class="card-panel-head"><h2 class="card-panel-title">Datos del apoderado</h2></div>
        <div class="card-panel-body">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="apo_dni">DNI *</label>
                    <input id="apo_dni" name="apo_dni" required value="<?= $valor('apo_dni', (string) ($apoderado['dni'] ?? '')) ?>">
                    <?= field_error('apo_dni', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="apo_nombres">Nombres *</label>
                    <input id="apo_nombres" name="apo_nombres" required value="<?= $valor('apo_nombres', (string) ($apoderado['nombres'] ?? '')) ?>">
                    <?= field_error('apo_nombres', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="apo_apellidos">Apellidos *</label>
                    <input id="apo_apellidos" name="apo_apellidos" required value="<?= $valor('apo_apellidos', (string) ($apoderado['apellidos'] ?? '')) ?>">
                    <?= field_error('apo_apellidos', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="apo_telefono">WhatsApp</label>
                    <input id="apo_telefono" name="apo_telefono" value="<?= $valor('apo_telefono', (string) ($apoderado['telefono_whatsapp'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label for="apo_email">Correo</label>
                    <input id="apo_email" name="apo_email" type="email" value="<?= $valor('apo_email', (string) ($apoderado['email'] ?? '')) ?>">
                    <?= field_error('apo_email', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="parentesco">Parentesco *</label>
                    <select id="parentesco" name="parentesco">
                        <?php $parentesco = old('parentesco', (string) ($apoderado['parentesco'] ?? 'Madre')); ?>
                        <?php foreach (['Madre', 'Padre', 'Tutor', 'Abuelo(a)', 'Otro'] as $opcion): ?>
                            <option value="<?= e($opcion) ?>" <?= $parentesco === $opcion ? 'selected' : '' ?>><?= e($opcion) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full">
                    <label style="flex-direction:row;align-items:center;gap:8px">
                        <input type="checkbox" name="responsable_pago" value="1" style="width:auto;height:auto"
                            <?= old('responsable_pago', (string) ($apoderado['es_responsable_pago'] ?? '1')) === '1' ? 'checked' : '' ?>>
                        Es responsable de pago
                    </label>
                </div>
                <div class="form-group full" style="border-top:1px solid var(--border);padding-top:14px">
                    <label style="flex-direction:row;align-items:center;gap:8px">
                        <input type="checkbox" name="crear_acceso" value="1" style="width:auto;height:auto"
                            <?= old('crear_acceso', '0') === '1' ? 'checked' : '' ?>>
                        Dar acceso al portal del apoderado
                    </label>
                    <span class="hint">El correo del apoderado será su usuario. Podrá ver notas, pagos y asistencia de sus hijos.</span>
                </div>
                <div class="form-group">
                    <label for="apo_password">Contraseña del portal</label>
                    <input id="apo_password" name="apo_password" type="password" minlength="6"
                           autocomplete="new-password" placeholder="Mínimo 6 caracteres">
                    <?= field_error('apo_password', $errors) ?>
                </div>
            </div>
        </div>
    </section>

    <div class="form-actions">
        <button class="btn btn-primary-solid" type="submit"><?= $esEdicion ? 'Guardar cambios' : 'Inscribir alumno' ?></button>
        <a class="btn" href="<?= e(url('inscripcion')) ?>">Cancelar</a>
    </div>
</form>
