<?php
/** @var array $pagos @var array $periodos @var array $filtros */
$u = static fn(array $f): string => base_url('index.php?' . http_build_query(['r' => 'comprobantes'] + $f));
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Control de PDF</h1>
        <p class="page-subtitle">Comprobantes de pago individuales y exportación masiva</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary-solid" href="<?= e(base_url('index.php?' . http_build_query(['r' => 'comprobantes/lote'] + $filtros))) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h6M9 17h6"/></svg>
            Descargar lote (PDF)
        </a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Filtros</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="comprobantes">
            <label>Periodo
                <select name="periodo_id">
                    <option value="0">Todos</option>
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>" <?= (int) $filtros['periodo_id'] === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Desde<input type="date" name="desde" value="<?= e($filtros['desde']) ?>"></label>
            <label>Hasta<input type="date" name="hasta" value="<?= e($filtros['hasta']) ?>"></label>
            <label>Método
                <select name="metodo">
                    <?php foreach (['todos' => 'Todos', 'efectivo' => 'Efectivo', 'yape_plin' => 'Yape / Plin', 'transferencia' => 'Transferencia', 'tarjeta' => 'Tarjeta'] as $valor => $etiqueta): ?>
                        <option value="<?= e($valor) ?>" <?= $filtros['metodo'] === $valor ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn btn-primary-solid" type="submit">Filtrar</button>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Comprobantes</h2>
            <p class="card-panel-sub"><?= count($pagos) ?> pago<?= count($pagos) === 1 ? '' : 's' ?> · máximo 200 por lote</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>N°</th><th>Fecha</th><th>Alumno</th><th>Concepto</th><th>Método</th><th class="num">Monto</th><th class="num"></th></tr></thead>
            <tbody>
            <?php foreach ($pagos as $pago): ?>
                <tr>
                    <td class="cell-mono"><?= str_pad((string) $pago['id'], 6, '0', STR_PAD_LEFT) ?></td>
                    <td><?= e(substr((string) $pago['fecha_pago'], 0, 16)) ?></td>
                    <td class="cell-main"><?= e($pago['alumno']) ?><span class="cell-sub"><?= e($pago['dni']) ?></span></td>
                    <td><?= e($pago['concepto']) ?></td>
                    <td><?= e(str_replace('_', ' / ', ucfirst((string) $pago['metodo_pago']))) ?></td>
                    <td class="num"><?= e(money($pago['monto_pagado'])) ?></td>
                    <td class="num">
                        <a class="btn btn-sm btn-primary-solid" href="<?= e(base_url('index.php?r=comprobantes/pdf&id=' . (int) $pago['id'])) ?>">PDF</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($pagos === []): ?>
                <tr><td colspan="7" class="empty-state">No hay pagos registrados con estos filtros.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
