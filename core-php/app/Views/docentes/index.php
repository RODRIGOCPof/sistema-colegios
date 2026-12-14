<?php
/** @var array $docentes @var int $total @var int $page @var int $perPage
 *  @var string $q @var string $estado @var array $stats */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Docentes</h1>
        <p class="page-subtitle">Plana docente y vinculación con cuentas de acceso</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('cursos/asignacion')) ?>">Cursos y Docentes →</a>
        <a class="btn btn-primary-solid" href="<?= e(url('docentes/create')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Nuevo docente
        </a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg></span>
        <span><span class="stat-label">Total docentes</span><span class="stat-value"><?= (int) $stats['total'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/></svg></span>
        <span><span class="stat-label">Activos</span><span class="stat-value"><?= (int) $stats['activos'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 6 6 18M6 6l12 12"/></svg></span>
        <span><span class="stat-label">Inactivos</span><span class="stat-value"><?= (int) $stats['inactivos'] ?></span></span>
    </div>
</div>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Docentes registrados</h2>
            <p class="card-panel-sub"><?= (int) $total ?> resultado<?= $total === 1 ? '' : 's' ?> en total</p>
        </div>
    </div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="docentes">
            <label class="search-field">Buscar
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nombre, DNI o especialidad">
            </label>
            <label>Estado
                <select name="estado">
                    <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
                    <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activos</option>
                    <option value="inactivo" <?= $estado === 'inactivo' ? 'selected' : '' ?>>Inactivos</option>
                </select>
            </label>
            <button class="btn" type="submit">Filtrar</button>
            <a class="btn btn-soft" href="<?= e(url('docentes')) ?>">Limpiar</a>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Docente</th><th>DNI</th><th>Especialidad</th><th>Contacto</th>
                    <th class="num">Cursos</th><th>Estado</th><th class="num">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($docentes as $d): ?>
                <tr>
                    <td>
                        <span class="cell-main"><?= e($d['apellidos'] . ', ' . $d['nombres']) ?></span>
                        <span class="cell-sub"><?= e($d['usuario_email'] ? 'Usuario: ' . $d['usuario_email'] : 'Sin cuenta vinculada') ?></span>
                    </td>
                    <td class="cell-mono"><?= e($d['dni']) ?></td>
                    <td><?= e($d['especialidad'] ?: '—') ?></td>
                    <td>
                        <span class="cell-main"><?= e($d['email'] ?: '—') ?></span>
                        <span class="cell-sub"><?= e($d['telefono'] ?: '') ?></span>
                    </td>
                    <td class="num"><?= (int) $d['num_cursos'] ?></td>
                    <td>
                        <span class="badge <?= $d['estado'] === 'activo' ? 'badge-success' : 'badge-danger' ?>">
                            <?= e(ucfirst($d['estado'])) ?>
                        </span>
                    </td>
                    <td class="num">
                        <div class="actions">
                            <a class="btn btn-sm" href="<?= e(url('docentes/edit', ['id' => $d['id']])) ?>">Editar</a>
                            <form method="post" action="<?= e(url('docentes/toggle')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($d['id']) ?>">
                                <button class="btn btn-sm <?= $d['estado'] === 'activo' ? 'btn-danger' : 'btn-primary-solid' ?>" type="submit">
                                    <?= $d['estado'] === 'activo' ? 'Desactivar' : 'Activar' ?>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($docentes === []): ?>
                <tr><td colspan="7" class="empty-state">No hay docentes registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($total, $perPage, $page, 'docentes', ['q' => $q, 'estado' => $estado]) ?>
</section>
