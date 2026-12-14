<?php
/** @var array $conceptos @var array $periodos @var array $errors */
$editId = (int) ($_GET['edit'] ?? 0);
$editar = null;
foreach ($conceptos as $concepto) {
    if ((int) $concepto['id'] === $editId) {
        $editar = $concepto;
        break;
    }
}
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Conceptos de pago</h1>
        <p class="page-subtitle">Define matrícula, pensiones y otros cobros del periodo</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('cuentas')) ?>">Ver cuentas →</a>
        <a class="btn" href="<?= e(url('matriculas')) ?>">← Matrículas</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title"><?= $editar ? 'Editar concepto' : 'Nuevo concepto' ?></h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('conceptos/store')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($editar['id'] ?? old('id', '0')) ?>">
            <label>Periodo
                <select name="periodo_id" required>
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>"
                            <?= (int) old('periodo_id', (string) ($editar['periodo_id'] ?? $periodo['id'])) === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field">Nombre
                <input name="nombre" required value="<?= old('nombre', (string) ($editar['nombre'] ?? '')) ?>" placeholder="Pensión Marzo">
            </label>
            <label>Monto<input type="number" step="0.01" name="monto" required value="<?= old('monto', (string) ($editar['monto'] ?? '')) ?>"></label>
            <label>Vencimiento<input type="date" name="fecha_vencimiento" value="<?= old('fecha_vencimiento', (string) ($editar['fecha_vencimiento'] ?? '')) ?>"></label>
            <button class="btn btn-primary-solid" type="submit"><?= $editar ? 'Guardar' : 'Crear' ?></button>
            <?php if ($editar): ?>
                <a class="btn btn-soft" href="<?= e(url('conceptos')) ?>">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Conceptos registrados</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Concepto</th><th>Periodo</th><th class="num">Monto</th><th>Vencimiento</th><th class="num">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($conceptos as $concepto): ?>
                <tr>
                    <td class="cell-main"><?= e($concepto['nombre']) ?></td>
                    <td><?= e($concepto['periodo']) ?></td>
                    <td class="num"><?= e(money($concepto['monto'])) ?></td>
                    <td><?= e($concepto['fecha_vencimiento'] ?: '—') ?></td>
                    <td class="num">
                        <div class="actions">
                            <form method="get" action="<?= e(base_url('index.php')) ?>">
                                <input type="hidden" name="r" value="conceptos">
                                <input type="hidden" name="edit" value="<?= e($concepto['id']) ?>">
                                <button class="btn btn-sm" type="submit">Editar</button>
                            </form>
                            <form method="post" action="<?= e(url('conceptos/delete')) ?>" onsubmit="return confirm('¿Eliminar este concepto?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($concepto['id']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($conceptos === []): ?>
                <tr><td colspan="5" class="empty-state">Aún no hay conceptos de pago.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
