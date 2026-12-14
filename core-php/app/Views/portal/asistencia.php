<?php
/** @var array $hijos @var int $alumnoId @var array|null $alumno @var array $registros */
require BASE_PATH . '/app/Views/partials/child-select.php';
require BASE_PATH . '/app/Views/partials/alerts.php';
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Asistencia</h1>
        <p class="page-subtitle">Ingresos registrados de <?= e($alumno['alumno'] ?? '—') ?></p>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Últimos registros</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Fecha</th><th>Hora</th><th>Curso</th><th>Estado</th><th>Observación</th></tr></thead>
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
                    <td><?= e($registro['curso']) ?></td>
                    <td><span class="badge <?= $clase ?>"><?= e(ucfirst($registro['estado'])) ?></span></td>
                    <td><?= e($registro['observacion'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($registros === []): ?>
                <tr><td colspan="5" class="empty-state">Aún no hay registros de asistencia.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
