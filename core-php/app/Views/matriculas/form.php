<?php
/** @var array $periodos @var array $grados @var array $alumnos
 *  @var int|null $periodoId @var int $alumnoId @var array $errors */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Nueva matrícula</h1>
        <p class="page-subtitle">Elige alumno, periodo y sección. Las pensiones se generan al guardar.</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('matriculas')) ?>">← Volver al listado</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<form method="post" action="<?= e(url('matriculas/store')) ?>">
    <?= csrf_field() ?>
    <section class="card-panel">
        <div class="card-panel-head"><h2 class="card-panel-title">Datos de la matrícula</h2></div>
        <div class="card-panel-body">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="periodo_id">Periodo escolar *</label>
                    <select id="periodo_id" name="periodo_id" required>
                        <?php foreach ($periodos as $periodo): ?>
                            <option value="<?= e($periodo['id']) ?>"
                                <?= (int) old('periodo_id', (string) $periodoId) === (int) $periodo['id'] ? 'selected' : '' ?>>
                                <?= e($periodo['nombre']) ?> (<?= e($periodo['anio']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('periodo_id', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="alumno_id">Alumno *</label>
                    <select id="alumno_id" name="alumno_id" required>
                        <option value="">Seleccionar alumno</option>
                        <?php foreach ($alumnos as $alumno): ?>
                            <option value="<?= e($alumno['id']) ?>"
                                <?= (int) old('alumno_id', (string) $alumnoId) === (int) $alumno['id'] ? 'selected' : '' ?>>
                                <?= e($alumno['nombre']) ?> — <?= e($alumno['dni']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('alumno_id', $errors) ?>
                    <span class="hint">Solo aparecen alumnos activos sin matrícula en este periodo.</span>
                </div>
                <div class="form-group">
                    <label for="grado_id">Grado y sección *</label>
                    <select id="grado_id" name="grado_id" required>
                        <option value="">Seleccionar curso</option>
                        <?php foreach ($grados as $grado): ?>
                            <option value="<?= e($grado['id']) ?>"
                                <?= (int) old('grado_id', '') === (int) $grado['id'] ? 'selected' : '' ?>>
                                <?= e($grado['nivel']) ?>: <?= e($grado['grado']) ?> - <?= e($grado['seccion']) ?>
                                (<?= (int) $grado['vacantes'] - (int) $grado['matriculados'] ?> libres)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('grado_id', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="fecha_matricula">Fecha de matrícula *</label>
                    <input id="fecha_matricula" name="fecha_matricula" type="date" required
                           value="<?= old('fecha', date('Y-m-d')) ?>">
                    <?= field_error('fecha_matricula', $errors) ?>
                </div>
                <div class="form-group">
                    <label for="condicion">Condición</label>
                    <select id="condicion" name="condicion">
                        <?php $condicion = old('condicion', 'nuevo'); ?>
                        <?php foreach (['nuevo', 'promovido', 'repitente', 'traslado'] as $opcion): ?>
                            <option value="<?= e($opcion) ?>" <?= $condicion === $opcion ? 'selected' : '' ?>><?= e(ucfirst($opcion)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label style="flex-direction:row;align-items:center;gap:8px">
                        <input type="checkbox" name="generar_pensiones" value="1" style="width:auto;height:auto" checked>
                        Generar pensiones automáticamente
                    </label>
                    <span class="hint">Crea una cuenta por cada concepto de pago del periodo, aplicando becas vigentes.</span>
                </div>
            </div>
        </div>
    </section>

    <div class="form-actions">
        <button class="btn btn-primary-solid" type="submit">Guardar matrícula</button>
        <a class="btn" href="<?= e(url('matriculas')) ?>">Cancelar</a>
    </div>
</form>

<script>
    (function () {
        const periodo = document.getElementById('periodo_id');
        const alumno = document.getElementById('alumno_id');
        if (!periodo) return;
        periodo.addEventListener('change', function () {
            const params = new URLSearchParams({
                r: 'matriculas/create',
                periodo_id: this.value,
                alumno_id: alumno ? alumno.value : ''
            });
            window.location.href = '<?= e(base_url('index.php')) ?>?' + params.toString();
        });
    })();
</script>
