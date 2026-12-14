<?php
use App\Core\Auth;

/** @var array $usuarios @var int $total @var int $page @var int $perPage
 *  @var string $q @var string $rol @var string $estado @var array $roles @var array $stats */
$etiquetasRol = [
    'superadmin' => 'Superadmin',
    'director'   => 'Director',
    'secretaria' => 'Secretaría',
    'tesoreria'  => 'Tesorería',
    'docente'    => 'Docente',
    'apoderado'  => 'Apoderado',
];
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Usuarios</h1>
        <p class="page-subtitle">Administración de cuentas y roles de acceso del colegio</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary-solid" href="<?= e(url('usuarios/create')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Nuevo usuario
        </a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg></span>
        <span><span class="stat-label">Total usuarios</span><span class="stat-value"><?= (int) $stats['total'] ?></span></span>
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
            <h2 class="card-panel-title">Cuentas registradas</h2>
            <p class="card-panel-sub"><?= (int) $total ?> resultado<?= $total === 1 ? '' : 's' ?> en total</p>
        </div>
    </div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="usuarios">
            <label class="search-field">Buscar
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nombre, apellido o correo">
            </label>
            <label>Rol
                <select name="rol">
                    <option value="todos" <?= $rol === 'todos' ? 'selected' : '' ?>>Todos</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= e($r) ?>" <?= $rol === $r ? 'selected' : '' ?>>
                            <?= e($etiquetasRol[$r] ?? ucfirst($r)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Estado
                <select name="estado">
                    <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
                    <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activos</option>
                    <option value="inactivo" <?= $estado === 'inactivo' ? 'selected' : '' ?>>Inactivos</option>
                </select>
            </label>
            <button class="btn" type="submit">Filtrar</button>
            <a class="btn btn-soft" href="<?= e(url('usuarios')) ?>">Limpiar</a>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Usuario</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Registro</th><th class="num">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
                <?php
                $esActual = (int) $u['id'] === Auth::id();
                $puedeEditar = $u['rol'] !== 'superadmin' || Auth::hasRole('superadmin');
                $rolBadge = match ($u['rol']) {
                    'superadmin' => 'badge-info',
                    'director'   => 'badge-success',
                    'tesoreria'  => 'badge-warning',
                    default      => 'badge-muted',
                };
                ?>
                <tr>
                    <td>
                        <span class="cell-main"><?= e($u['apellidos'] . ', ' . $u['nombres']) ?></span>
                        <?php if ($esActual): ?>
                            <span class="cell-sub">Tu sesión actual</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge <?= $rolBadge ?>"><?= e($etiquetasRol[$u['rol']] ?? ucfirst($u['rol'])) ?></span></td>
                    <td>
                        <span class="badge <?= (bool) $u['activo'] ? 'badge-success' : 'badge-danger' ?>">
                            <?= (bool) $u['activo'] ? 'Activo' : 'Inactivo' ?>
                        </span>
                    </td>
                    <td class="cell-mono"><?= e(substr((string) $u['creado_en'], 0, 10)) ?></td>
                    <td class="num">
                        <div class="actions">
                            <?php if ($puedeEditar): ?>
                                <a class="btn btn-sm" href="<?= e(url('usuarios/edit', ['id' => $u['id']])) ?>">Editar</a>
                            <?php endif; ?>
                            <?php if ($puedeEditar && !$esActual): ?>
                                <form method="post" action="<?= e(url('usuarios/toggle')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                                    <button class="btn btn-sm <?= (bool) $u['activo'] ? 'btn-danger' : 'btn-primary-solid' ?>" type="submit">
                                        <?= (bool) $u['activo'] ? 'Desactivar' : 'Activar' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($usuarios === []): ?>
                <tr><td colspan="6" class="empty-state">No hay usuarios que coincidan con la búsqueda.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($total, $perPage, $page, 'usuarios', ['q' => $q, 'rol' => $rol, 'estado' => $estado]) ?>
</section>
