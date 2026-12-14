<?php
/** @var array $becas @var array $asignaciones @var array $alumnos @var array $periodos
 *  @var int $periodoId @var array $errors */
$editId = (int) ($_GET['edit'] ?? old('id', '0'));
$editar = null;
foreach ($becas as $beca) {
    if ((int) $beca['id'] === $editId) {
        $editar = $beca;
        break;
    }
}
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Becas</h1>
        <p class="page-subtitle">Descuentos que se aplican al generar las pensiones</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('matriculas')) ?>">← Matrículas</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title"><?= $editar ? 'Editar beca' : 'Nueva beca' ?></h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('becas/store')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($editar['id'] ?? 0) ?>">
            <label class="search-field">Nombre<input name="nombre" required value="<?= old('nombre', (string) ($editar['nombre'] ?? '')) ?>" placeholder="Beca por mérito"></label>
            <label>Tipo
                <select name="tipo">
                    <?php $tipo = old('tipo', (string) ($editar['tipo'] ?? 'porcentaje')); ?>
                    <option value="porcentaje" <?= $tipo === 'porcentaje' ? 'selected' : '' ?>>Porcentaje (%)</option>
                    <option value="fijo" <?= $tipo === 'fijo' ? 'selected' : '' ?>>Monto fijo</option>
                </select>
            </label>
            <label>Valor<input type="number" step="0.01" name="valor" required value="<?= old('valor', (string) ($editar['valor'] ?? '')) ?>"></label>
            <label style="flex-direction:row;align-items:center;gap:6px">
                <input type="checkbox" name="activo" value="1" style="width:auto;height:auto"
                    <?= $editar === null || (bool) $editar['activo'] ? 'checked' : '' ?>> Activa
            </label>
            <button class="btn btn-primary-solid" type="submit"><?= $editar ? 'Guardar' : 'Crear beca' ?></button>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Catálogo de becas</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Beca</th><th>Tipo</th><th class="num">Valor</th><th>Estado</th><th class="num">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($becas as $beca): ?>
                <tr>
                    <td class="cell-main"><?= e($beca['nombre']) ?></td>
                    <td><?= e($beca['tipo'] === 'porcentaje' ? 'Porcentaje' : 'Monto fijo') ?></td>
                    <td class="num"><?= e($beca['tipo'] === 'porcentaje' ? $beca['valor'] . '%' : money($beca['valor'])) ?></td>
                    <td><span class="badge <?= (bool) $beca['activo'] ? 'badge-success' : 'badge-muted' ?>"><?= (bool) $beca['activo'] ? 'Activa' : 'Inactiva' ?></span></td>
                    <td class="num">
                        <div class="actions">
                            <a class="btn btn-sm" href="<?= e(url('becas', ['edit' => $beca['id'], 'periodo_id' => $periodoId])) ?>">Editar</a>
                            <form method="post" action="<?= e(url('becas/delete')) ?>" onsubmit="return confirm('¿Eliminar esta beca?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($beca['id']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($becas === []): ?>
                <tr><td colspan="5" class="empty-state">Aún no hay becas registradas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Asignar beca a un alumno</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('becas/assign')) ?>">
            <?= csrf_field() ?>
            <label class="search-field">Alumno
                <select name="alumno_id" required>
                    <option value="">Seleccionar</option>
                    <?php foreach ($alumnos as $alumno): ?>
                        <option value="<?= e($alumno['id']) ?>"><?= e($alumno['nombre']) ?> — <?= e($alumno['dni']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Beca
                <select name="beca_id" required>
                    <?php foreach ($becas as $beca): ?>
                        <option value="<?= e($beca['id']) ?>"><?= e($beca['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Periodo
                <select name="periodo_id">
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>" <?= (int) $periodoId === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn btn-primary-solid" type="submit">Asignar</button>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head">
        <h2 class="card-panel-title">Asignaciones del periodo</h2>
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="becas">
            <label>Periodo
                <select name="periodo_id" onchange="this.form.submit()">
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>" <?= (int) $periodoId === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Alumno</th><th>Beca</th><th>Periodo</th><th>Estado</th><th class="num">Acción</th></tr></thead>
            <tbody>
            <?php foreach ($asignaciones as $asignacion): ?>
                <tr>
                    <td class="cell-main"><?= e($asignacion['alumno']) ?><span class="cell-sub"><?= e($asignacion['dni']) ?></span></td>
                    <td><?= e($asignacion['beca']) ?><span class="cell-sub"><?= e($asignacion['tipo'] === 'porcentaje' ? $asignacion['valor'] . '%' : money($asignacion['valor'])) ?></span></td>
                    <td><?= e($asignacion['periodo']) ?></td>
                    <td><span class="badge <?= $asignacion['estado'] === 'activo' ? 'badge-success' : 'badge-muted' ?>"><?= e(ucfirst($asignacion['estado'])) ?></span></td>
                    <td class="num">
                        <form method="post" action="<?= e(url('becas/toggle')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="alumno_id" value="<?= e($asignacion['alumno_id']) ?>">
                            <input type="hidden" name="beca_id" value="<?= e($asignacion['beca_id']) ?>">
                            <input type="hidden" name="periodo_id" value="<?= e($asignacion['periodo_id']) ?>">
                            <input type="hidden" name="estado" value="<?= e($asignacion['estado']) ?>">
                            <button class="btn btn-sm" type="submit"><?= $asignacion['estado'] === 'activo' ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($asignaciones === []): ?>
                <tr><td colspan="5" class="empty-state">No hay becas asignadas en este periodo.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
