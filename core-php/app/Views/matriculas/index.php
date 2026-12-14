<?php
/** @var array $matriculas @var int $total @var int $page @var int $perPage @var string $q
 *  @var string $estado @var array $periodos @var int|null $periodoId @var array $stats @var int $conceptos */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Matriculados</h1>
        <p class="page-subtitle">Registro de matrículas y generación de pensiones por periodo</p>
    </div>
    <div class="page-actions">
        <form method="post" action="<?= e(url('matriculas/generar')) ?>" onsubmit="return confirm('¿Generar las cuentas pendientes de todas las matrículas vigentes?');">
            <?= csrf_field() ?>
            <input type="hidden" name="periodo_id" value="<?= e($periodoId ?? 0) ?>">
            <button class="btn" type="submit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2v4m0 12v4M4.9 4.9l2.8 2.8m8.6 8.6 2.8 2.8M2 12h4m12 0h4M4.9 19.1l2.8-2.8m8.6-8.6 2.8-2.8"/><circle cx="12" cy="12" r="3"/></svg>
                Generar pensiones
            </button>
        </form>
        <a class="btn btn-primary-solid" href="<?= e(url('matriculas/create', ['periodo_id' => $periodoId])) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            Nueva matrícula
        </a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/></svg></span>
        <span><span class="stat-label">Matrículas vigentes</span><span class="stat-value"><?= (int) $stats['vigentes'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 6 6 18M6 6l12 12"/></svg></span>
        <span><span class="stat-label">Anuladas</span><span class="stat-value"><?= (int) $stats['anuladas'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h7M9 17h7"/></svg></span>
        <span><span class="stat-label">Conceptos del periodo</span><span class="stat-value"><?= (int) $conceptos ?></span></span>
    </div>
</div>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Matrículas registradas</h2>
            <p class="card-panel-sub"><?= (int) $total ?> resultado<?= $total === 1 ? '' : 's' ?></p>
        </div>
        <a class="btn btn-sm" href="<?= e(url('conceptos')) ?>">Conceptos de pago →</a>
    </div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="matriculas">
            <label class="search-field">Buscar
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Alumno, DNI o carné">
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
                    <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
                    <option value="vigente" <?= $estado === 'vigente' ? 'selected' : '' ?>>Vigente</option>
                    <option value="anulada" <?= $estado === 'anulada' ? 'selected' : '' ?>>Anulada</option>
                </select>
            </label>
            <button class="btn" type="submit">Filtrar</button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Alumno</th><th>Curso</th><th>Periodo</th><th>Fecha</th><th>Condición</th><th>Estado</th><th class="num">Cuentas</th><th class="num">Acciones</th></tr>
            </thead>
            <tbody>
            <?php foreach ($matriculas as $matricula): ?>
                <tr>
                    <td>
                        <a class="cell-main" href="<?= e(url('matriculas/show', ['id' => $matricula['id']])) ?>">
                            <?= e($matricula['apellidos'] . ', ' . $matricula['nombres']) ?>
                        </a>
                        <span class="cell-sub"><?= e($matricula['dni']) ?> · <?= e($matricula['codigo_carnet'] ?: '—') ?></span>
                    </td>
                    <td><?= e($matricula['curso']) ?></td>
                    <td><?= e($matricula['periodo']) ?></td>
                    <td><?= e($matricula['fecha_matricula']) ?></td>
                    <td><?= e(ucfirst($matricula['condicion'])) ?></td>
                    <td><span class="badge <?= $matricula['estado'] === 'vigente' ? 'badge-success' : 'badge-danger' ?>"><?= e(ucfirst($matricula['estado'])) ?></span></td>
                    <td class="num"><?= (int) $matricula['num_cuentas'] ?></td>
                    <td class="num">
                        <div class="actions">
                            <a class="btn btn-sm btn-primary-solid" href="<?= e(url('matriculas/show', ['id' => $matricula['id']])) ?>">Ver</a>
                            <?php if ($matricula['estado'] === 'vigente'): ?>
                            <form method="post" action="<?= e(url('matriculas/anular')) ?>" onsubmit="return confirm('¿Anular la matrícula?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($matricula['id']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Anular</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($matriculas === []): ?>
                <tr><td colspan="8" class="empty-state">No hay matrículas con estos filtros.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($total, $perPage, $page, 'matriculas', ['q' => $q, 'estado' => $estado, 'periodo_id' => $periodoId]) ?>
</section>
