<?php
/** @var array $presupuestos @var array|null $presupuesto @var array $periodos @var array $partidas
 *  @var array $resumen @var array $categorias @var array $sinPartida @var array $estados
 *  @var array $errors @var string|null $success */
$estado = $presupuesto['estado'] ?? '';
$pid = $presupuesto ? (int) $presupuesto['id'] : 0;
$badgeEstado = [
    'borrador' => 'badge-warning',
    'aprobado' => 'badge-success',
    'cerrado'  => 'badge-muted',
];
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Presupuesto</h1>
        <p class="page-subtitle">Planificación por partidas y control de la ejecución de gastos</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('gastos')) ?>">Gastos →</a>
        <a class="btn" href="<?= e(url('caja_chica')) ?>">Caja chica</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19V5m0 14h16"/><path d="M8 15l4-5 3 3 4-6"/></svg></span>
        <span><span class="stat-label">Monto aprobado</span><span class="stat-value"><?= e(money($resumen['aprobado'])) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
        <span><span class="stat-label">Ejecutado</span><span class="stat-value"><?= e(money($resumen['ejecutado'])) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v18m7-14-7 7-7-7"/></svg></span>
        <span><span class="stat-label">Disponible</span><span class="stat-value"><?= e(money($resumen['disponible'])) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 17l6-6 4 4 8-8"/></svg></span>
        <span><span class="stat-label">Avance / excedidas</span><span class="stat-value"><?= (int) $resumen['avance'] ?>% <small>· <?= (int) $resumen['excedidas'] ?></small></span></span>
    </div>
</div>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Presupuestos del colegio</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Presupuesto</th><th>Periodo</th><th>Partidas</th><th>Estado</th><th class="num">Acción</th></tr></thead>
            <tbody>
            <?php foreach ($presupuestos as $p): ?>
                <tr>
                    <td class="cell-main">
                        <?= e($p['nombre']) ?>
                        <?php if ($p['descripcion']): ?><span class="cell-sub"><?= e($p['descripcion']) ?></span><?php endif; ?>
                    </td>
                    <td><?= e($p['periodo']) ?></td>
                    <td class="num"><?= (int) $p['partidas'] ?></td>
                    <td>
                        <span class="badge <?= $badgeEstado[$p['estado']] ?? 'badge-muted' ?>"><?= e($estados[$p['estado']] ?? $p['estado']) ?></span>
                        <?php if ($p['aprobado_por_nombre']): ?>
                            <span class="cell-sub"><?= e($p['aprobado_por_nombre']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="num">
                        <a class="btn btn-sm" href="<?= e(url('presupuesto', ['id' => $p['id']])) ?>">Ver</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($presupuestos === []): ?>
                <tr><td colspan="5" class="empty-state">Aún no hay presupuestos. Crea el primero más abajo.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Nuevo presupuesto</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('presupuesto/crear')) ?>">
            <?= csrf_field() ?>
            <label>Periodo
                <select name="periodo_id" required>
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>"
                            <?= (int) old('periodo_id', '0') === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field">Nombre
                <input name="nombre" required minlength="3" maxlength="80" value="<?= old('nombre') ?>" placeholder="Presupuesto 2026">
            </label>
            <label class="search-field">Descripción
                <input name="descripcion" maxlength="255" value="<?= old('descripcion') ?>" placeholder="Opcional">
            </label>
            <button class="btn btn-primary-solid" type="submit">Crear presupuesto</button>
        </form>
    </div>
</section>

<?php if ($presupuesto !== null): ?>
    <section class="card-panel">
        <div class="card-panel-head">
            <div>
                <h2 class="card-panel-title"><?= e($presupuesto['nombre']) ?></h2>
                <p class="card-panel-sub">
                    <?= e($presupuesto['periodo']) ?> ·
                    <span class="badge <?= $badgeEstado[$estado] ?? 'badge-muted' ?>"><?= e($estados[$estado] ?? $estado) ?></span>
                    · <?= (int) $resumen['partidas'] ?> partidas
                </p>
            </div>
            <div class="page-actions">
                <?php if ($estado === 'borrador'): ?>
                    <form method="post" action="<?= e(url('presupuesto/aprobar')) ?>"
                          onsubmit="return confirm('¿Aprobar este presupuesto? Ya no se podrán editar sus partidas.');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="presupuesto_id" value="<?= e($pid) ?>">
                        <button class="btn btn-primary-solid" type="submit">Aprobar</button>
                    </form>
                    <form method="post" action="<?= e(url('presupuesto/eliminar')) ?>"
                          onsubmit="return confirm('¿Eliminar este presupuesto y sus partidas?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="presupuesto_id" value="<?= e($pid) ?>">
                        <button class="btn btn-danger" type="submit">Eliminar</button>
                    </form>
                <?php elseif ($estado === 'aprobado'): ?>
                    <form method="post" action="<?= e(url('presupuesto/cerrar')) ?>"
                          onsubmit="return confirm('¿Cerrar este presupuesto? Los gastos dejarán de validarse contra él.');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="presupuesto_id" value="<?= e($pid) ?>">
                        <button class="btn btn-primary-solid" type="submit">Cerrar</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($estado === 'borrador'): ?>
            <div class="card-panel-body">
                <form class="filters" method="post" action="<?= e(url('presupuesto/partida')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="presupuesto_id" value="<?= e($pid) ?>">
                    <label>Categoría
                        <select name="categoria" required>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= old('categoria') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Monto aprobado
                        <input type="number" step="0.01" min="0.01" name="monto" required value="<?= old('monto') ?>">
                    </label>
                    <label class="search-field">Notas
                        <input name="notas" maxlength="255" value="<?= old('notas') ?>" placeholder="Opcional">
                    </label>
                    <button class="btn btn-primary-solid" type="submit">Agregar partida</button>
                </form>
            </div>
        <?php endif; ?>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Categoría</th><th class="num">Aprobado</th><th class="num">Ejecutado</th><th class="num">Disponible</th><th>Avance</th><th>Notas</th><th class="num">Acciones</th></tr>
                </thead>
                <tbody>
                <?php foreach ($partidas as $p): ?>
                    <tr>
                        <td class="cell-main"><?= e($p['categoria']) ?></td>
                        <td class="num"><?= e(money($p['monto_aprobado'])) ?></td>
                        <td class="num"><?= e(money($p['ejecutado'])) ?></td>
                        <td class="num">
                            <span class="badge <?= $p['excedida'] ? 'badge-danger' : 'badge-success' ?>">
                                <?= e(money($p['disponible'])) ?>
                            </span>
                        </td>
                        <td>
                            <div class="budget-bar <?= $p['excedida'] ? 'excedida' : '' ?>">
                                <span style="width: <?= min(100, max(0, (int) $p['avance'])) ?>%"></span>
                            </div>
                            <span class="cell-sub"><?= (int) $p['avance'] ?>%<?= $p['excedida'] ? ' · excedida' : '' ?></span>
                        </td>
                        <td><?= e($p['notas'] ?: '—') ?></td>
                        <td class="num">
                            <?php if ($estado === 'borrador'): ?>
                                <div class="actions">
                                    <form method="post" action="<?= e(url('presupuesto/editar-partida')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="presupuesto_id" value="<?= e($pid) ?>">
                                        <input type="hidden" name="partida_id" value="<?= e($p['id']) ?>">
                                        <input type="number" step="0.01" min="0.01" name="monto" value="<?= e($p['monto_aprobado']) ?>" style="width:90px">
                                        <input type="text" name="notas" maxlength="255" value="<?= e($p['notas']) ?>" placeholder="Notas" style="width:110px">
                                        <button class="btn btn-sm" type="submit">Guardar</button>
                                    </form>
                                    <form method="post" action="<?= e(url('presupuesto/eliminar-partida')) ?>"
                                          onsubmit="return confirm('¿Eliminar esta partida?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="presupuesto_id" value="<?= e($pid) ?>">
                                        <input type="hidden" name="partida_id" value="<?= e($p['id']) ?>">
                                        <button class="btn btn-sm btn-danger" type="submit">×</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="cell-sub">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($partidas === []): ?>
                    <tr><td colspan="7" class="empty-state">Este presupuesto aún no tiene partidas.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php if ($sinPartida !== []): ?>
        <section class="card-panel">
            <div class="card-panel-head">
                <div>
                    <h2 class="card-panel-title">Gastos del periodo sin partida</h2>
                    <p class="card-panel-sub">Categorías con gastos registrados que no están controladas por este presupuesto</p>
                </div>
            </div>
            <table class="data-table">
                <thead><tr><th>Categoría</th><th class="num">Comprobantes</th><th class="num">Total gastado</th></tr></thead>
                <tbody>
                <?php foreach ($sinPartida as $f): ?>
                    <tr>
                        <td class="cell-main"><?= e($f['categoria']) ?></td>
                        <td class="num"><?= (int) $f['cantidad'] ?></td>
                        <td class="num"><?= e(money($f['total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>
<?php endif; ?>
