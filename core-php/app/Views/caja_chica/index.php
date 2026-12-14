<?php
/** @var array $cajas @var int $cajaId @var array|null $caja @var array $movimientos
 *  @var array $resumen @var array $errors @var string|null $success */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Caja chica</h1>
        <p class="page-subtitle">Fondos menores, reposiciones y movimientos</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('gastos')) ?>">← Gastos</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16v10H4z"/><path d="M8 7v10"/></svg></span>
        <span><span class="stat-label">Fondo inicial</span><span class="stat-value"><?= e(money($resumen['fondo'])) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 19V5m-7 7 7-7 7 7"/></svg></span>
        <span><span class="stat-label">Ingresos</span><span class="stat-value"><?= e(money($resumen['ingresos'])) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 5v14m7-7-7 7-7-7"/></svg></span>
        <span><span class="stat-label">Egresos</span><span class="stat-value"><?= e(money($resumen['egresos'])) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v10m-3-5h6"/></svg></span>
        <span><span class="stat-label">Saldo disponible</span><span class="stat-value"><?= e(money($resumen['saldo'])) ?></span></span>
    </div>
</div>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Nueva caja chica</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('caja_chica/crear')) ?>">
            <?= csrf_field() ?>
            <label class="search-field">Nombre
                <input name="nombre" required maxlength="80" value="<?= old('nombre') ?>" placeholder="Caja de portería">
            </label>
            <label>Responsable
                <input name="responsable" maxlength="120" value="<?= old('responsable') ?>" placeholder="Opcional">
            </label>
            <label>Fondo inicial
                <input type="number" step="0.01" min="0" name="fondo_inicial" value="<?= old('fondo_inicial', '0.00') ?>">
            </label>
            <button class="btn btn-primary-solid" type="submit">Crear caja</button>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Registrar ingreso / reposición</h2></div>
    <div class="card-panel-body">
        <?php if ($cajas === []): ?>
            <p class="card-panel-sub">Primero crea una caja chica.</p>
        <?php else: ?>
            <form class="filters" method="post" action="<?= e(url('caja_chica/ingreso')) ?>">
                <?= csrf_field() ?>
                <label>Caja
                    <select name="caja_id" required>
                        <?php foreach ($cajas as $c): ?>
                            <option value="<?= e($c['id']) ?>" <?= (int) old('caja_id', (string) $cajaId) === (int) $c['id'] ? 'selected' : '' ?>>
                                <?= e($c['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Monto
                    <input type="number" step="0.01" min="0.01" name="monto" required value="<?= old('monto') ?>">
                </label>
                <label class="search-field">Descripción
                    <input name="descripcion" required maxlength="180" value="<?= old('descripcion') ?>" placeholder="Reposición de fondo">
                </label>
                <label>Fecha
                    <input type="date" name="fecha" required value="<?= old('fecha', date('Y-m-d')) ?>">
                </label>
                <button class="btn btn-primary-solid" type="submit">Registrar ingreso</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Cajas del colegio</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Caja</th><th>Responsable</th><th class="num">Fondo</th><th class="num">Saldo</th><th>Estado</th><th class="num">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($cajas as $c): ?>
                <tr>
                    <td class="cell-main"><?= e($c['nombre']) ?></td>
                    <td><?= e($c['responsable'] ?: '—') ?></td>
                    <td class="num"><?= e(money($c['fondo_inicial'])) ?></td>
                    <td class="num"><?= e(money($c['saldo'])) ?></td>
                    <td>
                        <span class="badge <?= (bool) $c['activo'] ? 'badge-success' : 'badge-muted' ?>">
                            <?= (bool) $c['activo'] ? 'Activa' : 'Inactiva' ?>
                        </span>
                    </td>
                    <td class="num">
                        <div class="actions">
                            <a class="btn btn-sm" href="<?= e(url('caja_chica', ['caja' => $c['id']])) ?>">Movimientos</a>
                            <form method="post" action="<?= e(url('caja_chica/toggle')) ?>"
                                  onsubmit="return confirm('¿<?= (bool) $c['activo'] ? 'Desactivar' : 'Activar' ?> esta caja?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                                <button class="btn btn-sm" type="submit"><?= (bool) $c['activo'] ? 'Desactivar' : 'Activar' ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($cajas === []): ?>
                <tr><td colspan="6" class="empty-state">Aún no hay cajas chicas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Movimientos<?= $caja ? ' · ' . e($caja['nombre']) : '' ?></h2>
            <?php if ($caja): ?>
                <p class="card-panel-sub">Saldo actual: <?= e(money($caja['saldo'])) ?></p>
            <?php endif; ?>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Fecha</th><th>Tipo</th><th>Descripción</th><th>Registrado por</th><th class="num">Monto</th></tr></thead>
            <tbody>
            <?php foreach ($movimientos as $mov): ?>
                <tr>
                    <td><?= e($mov['fecha']) ?></td>
                    <td>
                        <span class="badge <?= $mov['tipo'] === 'ingreso' ? 'badge-success' : 'badge-danger' ?>">
                            <?= $mov['tipo'] === 'ingreso' ? 'Ingreso' : 'Egreso' ?>
                        </span>
                    </td>
                    <td class="cell-main">
                        <?= e($mov['descripcion']) ?>
                        <?php if ($mov['gasto_id']): ?><span class="cell-sub">Gasto #<?= (int) $mov['gasto_id'] ?></span><?php endif; ?>
                    </td>
                    <td><?= e($mov['usuario']) ?></td>
                    <td class="num"><?= $mov['tipo'] === 'ingreso' ? '+' : '−' ?> <?= e(money($mov['monto'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($movimientos === []): ?>
                <tr><td colspan="5" class="empty-state">Esta caja todavía no tiene movimientos.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
