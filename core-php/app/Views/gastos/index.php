<?php
/** @var array $gastos @var int $total @var int $page @var int $perPage
 *  @var array $periodos @var int $periodoId @var string $estado @var string $categoria
 *  @var string $search @var array $cajas @var array $categorias @var array $comprobantes
 *  @var array $metodos @var array $resumen @var array $porCategoria @var array $errors @var string|null $success */
$estados = ['todos' => 'Todos', 'registrado' => 'Registrados', 'anulado' => 'Anulados'];
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Gastos</h1>
        <p class="page-subtitle">Egresos del colegio, comprobantes y cargos a caja chica</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('caja_chica')) ?>">Caja chica</a>
        <a class="btn" href="<?= e(url('presupuesto')) ?>">Presupuesto →</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v18M5 10l7-7 7 7"/></svg></span>
        <span><span class="stat-label">Egresos registrados</span><span class="stat-value"><?= e(money($resumen['total'])) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16v10H4z"/><path d="M8 7v10"/></svg></span>
        <span><span class="stat-label">Comprobantes</span><span class="stat-value"><?= (int) $resumen['cantidad'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3l9 16H3z"/><path d="M12 9v4m0 3h.01"/></svg></span>
        <span><span class="stat-label">Anulados</span><span class="stat-value"><?= (int) $resumen['cantidad_anulada'] ?></span></span>
    </div>
</div>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Registrar gasto</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('gastos/store')) ?>">
            <?= csrf_field() ?>
            <label>Periodo
                <select name="periodo_id" required>
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>"
                            <?= (int) old('periodo_id', (string) $periodoId) === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Categoría
                <select name="categoria" required>
                    <?php $catSel = old('categoria', 'Servicios'); ?>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $catSel === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field">Descripción
                <input name="descripcion" required maxlength="180" value="<?= old('descripcion') ?>" placeholder="Reparación de proyector">
            </label>
            <label>Proveedor
                <input name="proveedor" maxlength="120" value="<?= old('proveedor') ?>" placeholder="Opcional">
            </label>
            <label>Comprobante
                <select name="comprobante_tipo">
                    <?php $compSel = old('comprobante_tipo', 'boleta'); ?>
                    <?php foreach ($comprobantes as $clave => $etiqueta): ?>
                        <option value="<?= e($clave) ?>" <?= $compSel === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>N.º comprobante
                <input name="comprobante_numero" maxlength="40" value="<?= old('comprobante_numero') ?>" placeholder="Opcional">
            </label>
            <label>Monto
                <input type="number" step="0.01" min="0.01" name="monto" required value="<?= old('monto') ?>">
            </label>
            <label>Método
                <select name="metodo_pago">
                    <?php $metSel = old('metodo_pago', 'efectivo'); ?>
                    <?php foreach ($metodos as $clave => $etiqueta): ?>
                        <option value="<?= e($clave) ?>" <?= $metSel === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Caja chica
                <select name="caja_chica_id">
                    <option value="0">Sin cargo a caja</option>
                    <?php $cajaSel = old('caja_chica_id', '0'); ?>
                    <?php foreach ($cajas as $caja): ?>
                        <option value="<?= e($caja['id']) ?>" <?= $cajaSel === (string) $caja['id'] ? 'selected' : '' ?>>
                            <?= e($caja['nombre']) ?> — <?= e(money($caja['saldo'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Fecha
                <input type="date" name="fecha_gasto" required value="<?= old('fecha_gasto', date('Y-m-d')) ?>">
            </label>
            <button class="btn btn-primary-solid" type="submit">Registrar gasto</button>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Filtros</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="gastos">
            <label>Periodo
                <select name="periodo_id">
                    <option value="0">Todos</option>
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>" <?= $periodoId === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Estado
                <select name="estado">
                    <?php foreach ($estados as $clave => $etiqueta): ?>
                        <option value="<?= e($clave) ?>" <?= $estado === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Categoría
                <select name="categoria">
                    <option value="todas">Todas</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $categoria === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field">Buscar
                <input name="q" value="<?= e($search) ?>" placeholder="Descripción, proveedor o comprobante">
            </label>
            <button class="btn btn-primary-solid" type="submit">Aplicar</button>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Gastos registrados</h2>
            <p class="card-panel-sub"><?= (int) $total ?> resultado<?= $total === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Fecha</th><th>Gasto</th><th>Periodo / caja</th><th>Comprobante</th><th class="num">Monto</th><th>Estado</th><th>Acción</th></tr>
            </thead>
            <tbody>
            <?php foreach ($gastos as $gasto): ?>
                <tr>
                    <td><?= e($gasto['fecha_gasto']) ?></td>
                    <td class="cell-main">
                        <?= e($gasto['descripcion']) ?>
                        <span class="cell-sub"><?= e($gasto['categoria']) ?><?= $gasto['proveedor'] ? ' · ' . e($gasto['proveedor']) : '' ?></span>
                    </td>
                    <td>
                        <?= e($gasto['periodo']) ?>
                        <span class="cell-sub"><?= e($gasto['caja'] ?: 'Sin caja chica') ?></span>
                    </td>
                    <td>
                        <?= e($comprobantes[$gasto['comprobante_tipo']] ?? ucfirst($gasto['comprobante_tipo'])) ?>
                        <span class="cell-sub"><?= e($gasto['comprobante_numero'] ?: 'Sin número') ?></span>
                    </td>
                    <td class="num"><?= e(money($gasto['monto'])) ?></td>
                    <td>
                        <?php if ($gasto['estado'] === 'anulado'): ?>
                            <span class="badge badge-danger">Anulado</span>
                            <span class="cell-sub"><?= e($gasto['motivo_anulacion'] ?: 'Sin motivo') ?></span>
                            <span class="cell-sub"><?= e($gasto['anulado_por_nombre'] ?: '—') ?> · <?= e(substr((string) $gasto['anulado_en'], 0, 16)) ?></span>
                        <?php else: ?>
                            <span class="badge badge-success">Registrado</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($gasto['estado'] === 'registrado'): ?>
                            <form method="post" action="<?= e(url('gastos/anular')) ?>" class="inline-form"
                                  onsubmit="return confirm('¿Anular este gasto? Si salió de caja chica, el monto se revertirá.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($gasto['id']) ?>">
                                <input type="text" name="motivo" maxlength="255" required placeholder="Motivo" style="min-width:120px">
                                <button class="btn btn-sm btn-danger" type="submit">Anular</button>
                            </form>
                        <?php else: ?>
                            <span class="cell-sub">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($gastos === []): ?>
                <tr><td colspan="7" class="empty-state">No hay gastos para los filtros elegidos.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($total, $perPage, $page, 'gastos', [
        'periodo_id' => $periodoId, 'estado' => $estado, 'categoria' => $categoria, 'q' => $search,
    ]) ?>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Egresos por categoría</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Categoría</th><th class="num">Comprobantes</th><th class="num">Total</th></tr></thead>
            <tbody>
            <?php foreach ($porCategoria as $fila): ?>
                <tr>
                    <td class="cell-main"><?= e($fila['categoria']) ?></td>
                    <td class="num"><?= (int) $fila['cantidad'] ?></td>
                    <td class="num"><?= e(money($fila['total'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($porCategoria === []): ?>
                <tr><td colspan="3" class="empty-state">Sin gastos registrados en el periodo.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
