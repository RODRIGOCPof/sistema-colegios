<?php
/** @var array $anomalias @var array $resumen @var array $tipos @var string $tipo @var string $estado @var array $errors @var string|null $success */
$etiquetasEstado = ['pendientes' => 'Pendientes', 'revisadas' => 'Revisadas', 'todas' => 'Todas'];
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Conciliación de pagos</h1>
        <p class="page-subtitle">Duplicados, sobrepagos y cuentas con estados inconsistentes</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('reportes', ['tipo' => 'antiguedad'])) ?>">Antigüedad de deuda</a>
        <a class="btn" href="<?= e(url('reportes', ['tipo' => 'recaudacion'])) ?>">Recaudación</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3l9 16H3z"/><path d="M12 9v4m0 3h.01"/></svg></span>
        <span><span class="stat-label">Anomalías</span><span class="stat-value"><?= (int) $resumen['total'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg></span>
        <span><span class="stat-label">Pendientes</span><span class="stat-value"><?= (int) $resumen['pendientes'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 6L9 17l-5-5"/></svg></span>
        <span><span class="stat-label">Revisadas</span><span class="stat-value"><?= (int) $resumen['revisadas'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7h18v10H3z"/><path d="M7 7v10m10-10v10"/></svg></span>
        <span><span class="stat-label">Cuentas afectadas</span><span class="stat-value"><?= (int) $resumen['cuentas'] ?></span></span>
    </div>
</div>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Filtros</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="conciliacion">
            <label>Tipo
                <select name="tipo">
                    <option value="todos">Todos</option>
                    <?php foreach ($tipos as $clave => $etiqueta): ?>
                        <option value="<?= e($clave) ?>" <?= $tipo === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Estado
                <select name="estado">
                    <?php foreach ($etiquetasEstado as $clave => $etiqueta): ?>
                        <option value="<?= e($clave) ?>" <?= $estado === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn btn-primary-solid" type="submit">Aplicar</button>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Anomalías detectadas</h2>
            <p class="card-panel-sub"><?= count($anomalias) ?> resultado<?= count($anomalias) === 1 ? '' : 's' ?> · la revisión no modifica los pagos, solo deja constancia</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Tipo</th><th>Alumno / referencia</th><th>Detalle</th><th class="num">Monto observado</th><th>Estado</th><th>Acción</th></tr>
            </thead>
            <tbody>
            <?php foreach ($anomalias as $a): ?>
                <tr>
                    <td>
                        <span class="badge <?= $a['severidad'] === 'alta' ? 'badge-danger' : 'badge-warning' ?>"><?= e($a['etiqueta']) ?></span>
                        <span class="cell-sub"><?= e(strtoupper($a['severidad'])) ?></span>
                    </td>
                    <td class="cell-main">
                        <?= e($a['alumno'] ?: '—') ?>
                        <span class="cell-sub"><?= e(trim(($a['curso'] ? $a['curso'] . ' · ' : '') . $a['referencia'], ' ·')) ?></span>
                    </td>
                    <td>
                        <?= e($a['detalle']) ?>
                        <?php if ($a['concepto']): ?><span class="cell-sub"><?= e($a['concepto']) ?></span><?php endif; ?>
                    </td>
                    <td class="num"><?= e($a['monto_etiqueta']) ?></td>
                    <td>
                        <?php if ($a['revisado']): ?>
                            <span class="badge badge-success">Revisada</span>
                            <span class="cell-sub"><?= e($a['revisor'] ?: 'Sistema') ?> · <?= e(substr((string) $a['revisado_en'], 0, 16)) ?></span>
                            <?php if ($a['nota']): ?><span class="cell-sub"><?= e($a['nota']) ?></span><?php endif; ?>
                        <?php else: ?>
                            <span class="badge badge-warning">Pendiente</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$a['revisado']): ?>
                            <form method="post" action="<?= e(url('conciliacion/revisar')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="clave" value="<?= e($a['clave']) ?>">
                                <input type="hidden" name="tipo" value="<?= e($a['tipo']) ?>">
                                <input type="text" name="nota" maxlength="255" placeholder="Nota (opcional)" style="min-width:130px">
                                <button class="btn btn-sm btn-primary-solid" type="submit">Marcar revisada</button>
                            </form>
                        <?php else: ?>
                            <span class="cell-sub">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($anomalias === []): ?>
                <tr><td colspan="6" class="empty-state">No hay anomalías para los filtros elegidos.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
