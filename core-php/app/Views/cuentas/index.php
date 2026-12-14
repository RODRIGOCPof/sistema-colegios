<?php
/** @var array $cuentas @var int $total @var int $page @var int $perPage @var string $q
 *  @var string $estado @var array $periodos @var int $periodoId @var array $stats */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Pagos y cobros</h1>
        <p class="page-subtitle">Cuentas por cobrar generadas automáticamente desde las matrículas</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('conceptos')) ?>">Conceptos de pago</a>
        <a class="btn btn-primary-solid" href="<?= e(url('matriculas')) ?>">Ir a matrículas →</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h7M9 17h7"/></svg></span>
        <span><span class="stat-label">Total emitido</span><span class="stat-value"><?= e(money($stats['emitido'] ?? 0)) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span>
        <span><span class="stat-label">Cobrado</span><span class="stat-value"><?= e(money($stats['cobrado'] ?? 0)) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
        <span><span class="stat-label">Por cobrar</span><span class="stat-value"><?= e(money(($stats['emitido'] ?? 0) - ($stats['cobrado'] ?? 0))) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg></span>
        <span><span class="stat-label">Pendientes</span><span class="stat-value"><?= (int) ($stats['pendientes'] ?? 0) ?></span></span>
    </div>
</div>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Cuentas por cobrar</h2>
            <p class="card-panel-sub"><?= (int) $total ?> resultado<?= $total === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="cuentas">
            <label class="search-field">Buscar
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Alumno, DNI o concepto">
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
            <label>Estado
                <select name="estado">
                    <?php foreach (['todos' => 'Todos', 'pendiente' => 'Pendiente', 'parcial' => 'Parcial', 'pagado' => 'Pagado'] as $valor => $etiqueta): ?>
                        <option value="<?= e($valor) ?>" <?= $estado === $valor ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn" type="submit">Filtrar</button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Alumno</th><th>Concepto</th><th>Curso / Periodo</th><th class="num">Total</th><th class="num">Pagado</th><th class="num">Saldo</th><th>Estado</th><th class="num"></th></tr>
            </thead>
            <tbody>
            <?php foreach ($cuentas as $cuenta): ?>
                <?php
                $saldo = max(0, (float) $cuenta['monto_final'] - (float) $cuenta['pagado']);
                $clase = match ($cuenta['estado']) {
                    'pagado' => 'badge-success', 'parcial' => 'badge-warning', 'exonerado' => 'badge-info', default => 'badge-danger',
                };
                ?>
                <tr>
                    <td>
                        <span class="cell-main"><?= e($cuenta['alumno']) ?></span>
                        <span class="cell-sub"><?= e($cuenta['dni']) ?></span>
                    </td>
                    <td><?= e($cuenta['concepto']) ?></td>
                    <td><?= e($cuenta['curso']) ?><span class="cell-sub"><?= e($cuenta['periodo']) ?></span></td>
                    <td class="num"><?= e(money($cuenta['monto_final'])) ?></td>
                    <td class="num"><?= e(money($cuenta['pagado'])) ?></td>
                    <td class="num"><?= e(money($saldo)) ?></td>
                    <td><span class="badge <?= $clase ?>"><?= e(ucfirst($cuenta['estado'])) ?></span></td>
                    <td class="num"><a class="btn btn-sm btn-primary-solid" href="<?= e(url('cuentas/show', ['id' => $cuenta['id']])) ?>">Ver</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($cuentas === []): ?>
                <tr><td colspan="8" class="empty-state">No hay cuentas con estos filtros.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($total, $perPage, $page, 'cuentas', ['q' => $q, 'estado' => $estado, 'periodo_id' => $periodoId]) ?>
</section>
