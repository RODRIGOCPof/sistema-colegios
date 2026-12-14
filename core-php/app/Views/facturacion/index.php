<?php
/** @var array $comprobantes @var int $total @var int $page @var int $perPage @var array $filtros
 *  @var array $series @var array $pagos @var array $resumen @var array $tipos
 *  @var array $estados @var array $errors @var string|null $success */
$badgeEstado = ['emitido' => 'badge-success', 'anulado' => 'badge-danger'];
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Facturación electrónica</h1>
        <p class="page-subtitle">Emisión desde pagos, series, correlativos y firma verificable</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('comprobantes')) ?>">Comprobantes de pago</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 3h10l3 3v15H4V3z"/><path d="M8 12h8m-8 4h5"/></svg></span>
        <span><span class="stat-label">Comprobantes emitidos</span><span class="stat-value"><?= (int) $resumen['emitidos'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v10m3-7.5c0-1.4-1.3-2.5-3-2.5s-3 1.1-3 2.5 1.3 2.5 3 2.5 3 1.1 3 2.5-1.3 2.5-3 2.5-3-1.1-3-2.5"/></svg></span>
        <span><span class="stat-label">Monto emitido</span><span class="stat-value"><?= e(money($resumen['emitido_monto'])) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></svg></span>
        <span><span class="stat-label">Anulados</span><span class="stat-value"><?= (int) $resumen['anulados'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7h18v10H3z"/><path d="M7 7v10"/></svg></span>
        <span><span class="stat-label">Series activas</span><span class="stat-value"><?= (int) $resumen['series'] ?></span></span>
    </div>
</div>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Series y correlativos</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Tipo</th><th>Serie</th><th class="num">Correlativo actual</th><th class="num">Comprobantes</th><th>Estado</th><th class="num">Acción</th></tr></thead>
            <tbody>
            <?php foreach ($series as $s): ?>
                <tr>
                    <td class="cell-main"><?= e($tipos[$s['tipo']] ?? ucfirst($s['tipo'])) ?></td>
                    <td><?= e($s['serie']) ?></td>
                    <td class="num"><?= (int) $s['correlativo'] ?></td>
                    <td class="num"><?= (int) $s['emitidos'] ?></td>
                    <td><span class="badge <?= (bool) $s['activo'] ? 'badge-success' : 'badge-muted' ?>"><?= (bool) $s['activo'] ? 'Activa' : 'Inactiva' ?></span></td>
                    <td class="num">
                        <form method="post" action="<?= e(url('facturacion/toggle-serie')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="serie_id" value="<?= e($s['id']) ?>">
                            <button class="btn btn-sm" type="submit"><?= (bool) $s['activo'] ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($series === []): ?>
                <tr><td colspan="6" class="empty-state">No hay series configuradas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('facturacion/crear-serie')) ?>">
            <?= csrf_field() ?>
            <label>Tipo
                <select name="tipo">
                    <?php $tipoSel = old('tipo', 'boleta'); ?>
                    <?php foreach ($tipos as $clave => $etiqueta): ?>
                        <option value="<?= e($clave) ?>" <?= $tipoSel === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Serie
                <input name="serie" maxlength="10" required value="<?= old('serie') ?>" placeholder="B002">
            </label>
            <button class="btn btn-primary-solid" type="submit">Crear serie</button>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Emitir comprobante</h2></div>
    <div class="card-panel-body">
        <?php if ($pagos === []): ?>
            <p class="card-panel-sub">No hay pagos pendientes de facturación.</p>
        <?php else: ?>
            <form class="filters" method="post" action="<?= e(url('facturacion/emitir')) ?>">
                <?= csrf_field() ?>
                <label class="search-field">Pago
                    <select name="pago_id" required>
                        <option value="">Seleccionar pago</option>
                        <?php foreach ($pagos as $pago): ?>
                            <option value="<?= e($pago['id']) ?>" <?= old('pago_id') === (string) $pago['id'] ? 'selected' : '' ?>>
                                #<?= e($pago['id']) ?> · <?= e($pago['alumno']) ?> · <?= e($pago['concepto']) ?> · <?= e(money($pago['monto_pagado'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Tipo
                    <select name="tipo">
                        <?php $tipoSel = old('tipo', 'boleta'); ?>
                        <?php foreach ($tipos as $clave => $etiqueta): ?>
                            <option value="<?= e($clave) ?>" <?= $tipoSel === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="btn btn-primary-solid" type="submit">Emitir</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Comprobantes electrónicos</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="facturacion">
            <label>Tipo
                <select name="tipo">
                    <option value="todos">Todos</option>
                    <?php foreach ($tipos as $clave => $etiqueta): ?>
                        <option value="<?= e($clave) ?>" <?= $filtros['tipo'] === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Estado
                <select name="estado">
                    <option value="todos">Todos</option>
                    <?php foreach ($estados as $clave => $etiqueta): ?>
                        <option value="<?= e($clave) ?>" <?= $filtros['estado'] === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Desde<input type="date" name="desde" value="<?= e($filtros['desde']) ?>"></label>
            <label>Hasta<input type="date" name="hasta" value="<?= e($filtros['hasta']) ?>"></label>
            <label class="search-field">Buscar<input name="q" value="<?= e($filtros['q']) ?>" placeholder="Número, cliente o documento"></label>
            <button class="btn btn-primary-solid" type="submit">Aplicar</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Número</th><th>Cliente</th><th>Fecha</th><th>Pago</th><th class="num">Monto</th><th>Estado</th><th>Firma</th><th class="num">Acciones</th></tr>
            </thead>
            <tbody>
            <?php foreach ($comprobantes as $c): ?>
                <tr>
                    <td class="cell-main">
                        <?= e($c['numero']) ?>
                        <span class="cell-sub"><?= e($tipos[$c['tipo']] ?? ucfirst($c['tipo'])) ?> · <?= e(strtoupper($c['moneda'])) ?></span>
                    </td>
                    <td>
                        <?= e($c['cliente_nombre']) ?>
                        <span class="cell-sub"><?= e($c['cliente_documento']) ?></span>
                    </td>
                    <td><?= e($c['fecha_emision']) ?></td>
                    <td>#<?= (int) $c['pago_id'] ?></td>
                    <td class="num"><?= e(money($c['monto'])) ?></td>
                    <td>
                        <span class="badge <?= $badgeEstado[$c['estado']] ?? 'badge-muted' ?>"><?= e($estados[$c['estado']] ?? $c['estado']) ?></span>
                        <?php if ($c['estado'] === 'anulado'): ?>
                            <span class="cell-sub"><?= e($c['motivo_anulacion']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="cell-sub" title="<?= e($c['firma']) ?>"><?= e(substr($c['firma'], 0, 12)) ?>…</span>
                    </td>
                    <td class="num">
                        <div class="actions">
                            <a class="btn btn-sm" href="<?= e(url('facturacion/pdf', ['id' => $c['id']])) ?>">PDF</a>
                            <form method="post" action="<?= e(url('facturacion/verificar')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                                <button class="btn btn-sm" type="submit">Verificar</button>
                            </form>
                            <?php if ($c['estado'] === 'emitido'): ?>
                                <form method="post" action="<?= e(url('facturacion/anular')) ?>" class="inline-form"
                                      onsubmit="return confirm('¿Anular este comprobante? El correlativo no se reutilizará.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                                    <input type="text" name="motivo" maxlength="255" required placeholder="Motivo" style="min-width:110px">
                                    <button class="btn btn-sm btn-danger" type="submit">Anular</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($comprobantes === []): ?>
                <tr><td colspan="8" class="empty-state">No hay comprobantes con estos filtros.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($total, $perPage, $page, 'facturacion', $filtros) ?>
</section>
