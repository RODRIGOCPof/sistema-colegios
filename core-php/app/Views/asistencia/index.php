<?php
/** @var array $registros @var int $total @var int $page @var int $perPage @var string $fecha
 *  @var string $estado @var int $gradoId @var string $q @var array $grados @var array $stats */
$params = ['fecha' => $fecha, 'estado' => $estado, 'grado_id' => $gradoId, 'q' => $q];
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Asistencias de Alumnos</h1>
        <p class="page-subtitle">Registro diario de ingresos por carné QR</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('asistencia/config')) ?>">Configuración</a>
        <a class="btn" href="<?= e(url('asistencia/carnets')) ?>">Carnéts QR</a>
        <a class="btn btn-primary-solid" href="<?= e(url('asistencia/porteria')) ?>">Abrir portería →</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <?php
    $tarjetas = [
        ['Registros', $stats['total'] ?? 0, '', ''],
        ['Puntuales', $stats['puntuales'] ?? 0, 'green', 'badge-success'],
        ['Tardanzas', $stats['tardanzas'] ?? 0, 'amber', 'badge-warning'],
        ['Justificadas', $stats['justificadas'] ?? 0, 'red', 'badge-info'],
    ];
    ?>
    <?php foreach ($tarjetas as $t): ?>
        <div class="stat-card">
            <span class="stat-icon <?= e($t[2]) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/></svg></span>
            <span><span class="stat-label"><?= e($t[0]) ?></span><span class="stat-value"><?= (int) $t[1] ?></span></span>
        </div>
    <?php endforeach; ?>
</div>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Registros</h2>
            <p class="card-panel-sub"><?= (int) $total ?> resultado<?= $total === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="asistencia">
            <label>Fecha<input type="date" name="fecha" value="<?= e($fecha) ?>"></label>
            <label class="search-field">Buscar
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Alumno, DNI o carné">
            </label>
            <label>Curso
                <select name="grado_id">
                    <option value="0">Todos</option>
                    <?php foreach ($grados as $grado): ?>
                        <option value="<?= e($grado['id']) ?>" <?= $gradoId === (int) $grado['id'] ? 'selected' : '' ?>>
                            <?= e($grado['nivel']) ?>: <?= e($grado['grado']) ?> - <?= e($grado['seccion']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Estado
                <select name="estado">
                    <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
                    <?php foreach (['puntual', 'tardanza', 'falta', 'justificada'] as $op): ?>
                        <option value="<?= e($op) ?>" <?= $estado === $op ? 'selected' : '' ?>><?= e(ucfirst($op)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn" type="submit">Filtrar</button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Fecha</th><th>Hora</th><th>Alumno</th><th>Curso</th><th>Origen</th><th>Registrado por</th><th>Estado</th><th class="num">Cambiar</th></tr>
            </thead>
            <tbody>
            <?php foreach ($registros as $registro): ?>
                <?php
                $clase = match ($registro['estado']) {
                    'puntual' => 'badge-success', 'tardanza' => 'badge-warning',
                    'justificada' => 'badge-info', default => 'badge-danger',
                };
                ?>
                <tr>
                    <td><?= e($registro['fecha']) ?></td>
                    <td class="cell-mono"><?= e(substr((string) $registro['hora_ingreso'], 0, 5)) ?></td>
                    <td>
                        <span class="cell-main"><?= e($registro['alumno']) ?></span>
                        <span class="cell-sub"><?= e($registro['codigo_carnet']) ?></span>
                    </td>
                    <td><?= e($registro['curso']) ?></td>
                    <td><?= e($registro['observacion'] === 'lector' ? 'Lector QR' : 'Web / Portería') ?></td>
                    <td><?= e($registro['registrado_por'] ?: '—') ?></td>
                    <td><span class="badge <?= $clase ?>"><?= e(ucfirst($registro['estado'])) ?></span></td>
                    <td class="num">
                        <form method="post" action="<?= e(url('asistencia/estado', $params)) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= e($registro['id']) ?>">
                            <select name="estado" class="mini-select" onchange="this.form.submit()">
                                <?php foreach (['puntual', 'tardanza', 'falta', 'justificada'] as $op): ?>
                                    <option value="<?= e($op) ?>" <?= $registro['estado'] === $op ? 'selected' : '' ?>><?= e(ucfirst($op)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($registros === []): ?>
                <tr><td colspan="8" class="empty-state">No hay registros para los filtros elegidos.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($total, $perPage, $page, 'asistencia', $params) ?>
</section>
