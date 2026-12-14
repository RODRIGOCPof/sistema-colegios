<?php
/** @var array $alumnos @var int $total @var int $page @var int $perPage
 *  @var string $q @var string $estado @var array $stats */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Inscripción</h1>
        <p class="page-subtitle">Gestión completa de estudiantes y sus apoderados</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary-solid" href="<?= e(url('inscripcion/create')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Nuevo alumno
        </a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg></span>
        <span><span class="stat-label">Total alumnos</span><span class="stat-value"><?= (int) $stats['total'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/></svg></span>
        <span><span class="stat-label">Activos</span><span class="stat-value"><?= (int) $stats['activos'] ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 6 6 18M6 6l12 12"/></svg></span>
        <span><span class="stat-label">Retirados</span><span class="stat-value"><?= (int) $stats['retirados'] ?></span></span>
    </div>
</div>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Alumnos registrados</h2>
            <p class="card-panel-sub"><?= (int) $total ?> resultado<?= $total === 1 ? '' : 's' ?> en total</p>
        </div>
    </div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="inscripcion">
            <label class="search-field">Buscar
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nombre, DNI o código de carné">
            </label>
            <label>Estado
                <select name="estado">
                    <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
                    <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activo</option>
                    <option value="retirado" <?= $estado === 'retirado' ? 'selected' : '' ?>>Retirado</option>
                    <option value="trasladado" <?= $estado === 'trasladado' ? 'selected' : '' ?>>Trasladado</option>
                </select>
            </label>
            <button class="btn" type="submit">Filtrar</button>
            <a class="btn btn-soft" href="<?= e(url('inscripcion')) ?>">Limpiar</a>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Código carné</th><th>Alumno</th><th>DNI</th><th>Nacimiento</th>
                    <th>Estado</th><th class="num">Matrículas</th><th class="num">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($alumnos as $alumno): ?>
                <?php
                $clase = match ($alumno['estado']) {
                    'activo' => 'badge-success', 'retirado' => 'badge-danger', default => 'badge-muted',
                };
                ?>
                <tr>
                    <td><span class="cell-mono"><?= e($alumno['codigo_carnet'] ?: '—') ?></span></td>
                    <td>
                        <a class="cell-main" href="<?= e(url('inscripcion/show', ['id' => $alumno['id']])) ?>">
                            <?= e($alumno['apellidos'] . ', ' . $alumno['nombres']) ?>
                        </a>
                        <span class="cell-sub"><?= e($alumno['sexo'] === 'F' ? 'Femenino' : 'Masculino') ?></span>
                    </td>
                    <td><?= e($alumno['dni']) ?></td>
                    <td><?= e($alumno['fecha_nacimiento'] ?: '—') ?></td>
                    <td><span class="badge <?= $clase ?>"><?= e(ucfirst($alumno['estado'])) ?></span></td>
                    <td class="num"><?= (int) $alumno['num_matriculas'] ?></td>
                    <td class="num">
                        <div class="actions">
                            <a class="btn btn-sm" href="<?= e(url('inscripcion/edit', ['id' => $alumno['id']])) ?>">Editar</a>
                            <a class="btn btn-sm btn-primary-solid" href="<?= e(url('inscripcion/show', ['id' => $alumno['id']])) ?>">Ver</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($alumnos === []): ?>
                <tr><td colspan="7" class="empty-state">No hay alumnos que coincidan con la búsqueda.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($total, $perPage, $page, 'inscripcion', ['q' => $q, 'estado' => $estado]) ?>
</section>
