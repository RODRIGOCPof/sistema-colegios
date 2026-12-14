<?php
/** @var array $hijos @var int $alumnoId @var array|null $alumno @var array|null $boletin */
require BASE_PATH . '/app/Views/partials/child-select.php';
require BASE_PATH . '/app/Views/partials/alerts.php';
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Notas</h1>
        <p class="page-subtitle">Boletín de <?= e($alumno['alumno'] ?? '—') ?></p>
    </div>
    <div class="page-actions">
        <button class="btn btn-primary-solid" type="button" onclick="window.print()">Imprimir</button>
    </div>
</section>

<?php if ($boletin === null || $boletin === []): ?>
    <section class="card-panel"><p class="empty-state">Todavía no hay calificaciones para este alumno.</p></section>
<?php else: ?>
<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title"><?= e($boletin['matricula']['periodo']) ?></h2>
            <p class="card-panel-sub"><?= e($boletin['matricula']['curso']) ?></p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Curso</th><th>Docente</th><th class="num">I</th><th class="num">II</th><th class="num">III</th><th class="num">IV</th><th class="num">Final</th><th>Logro</th></tr></thead>
            <tbody>
            <?php foreach ($boletin['cursos'] as $curso): ?>
                <tr>
                    <td class="cell-main"><?= e($curso['curso']) ?></td>
                    <td><?= e($curso['docente']) ?></td>
                    <?php foreach ([1, 2, 3, 4] as $b): ?>
                        <td class="num"><?= $curso['bimestres'][$b] !== null ? e(number_format((float) $curso['bimestres'][$b], 2)) : '—' ?></td>
                    <?php endforeach; ?>
                    <td class="num"><strong><?= $curso['final'] !== null ? e(number_format((float) $curso['final'], 2)) : '—' ?></strong></td>
                    <td><span class="badge <?= $curso['final'] !== null && $curso['final'] >= 11 ? 'badge-success' : 'badge-warning' ?>"><?= e(\App\Models\Nota::literal($curso['final'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($boletin['cursos'] === []): ?>
                <tr><td colspan="8" class="empty-state">No hay cursos asignados todavía.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-panel-body">
        <p class="card-panel-sub">
            Asistencia: <?= (int) ($boletin['asistencia']['puntuales'] ?? 0) ?> puntuales ·
            <?= (int) ($boletin['asistencia']['tardanzas'] ?? 0) ?> tardanzas ·
            <?= (int) ($boletin['asistencia']['faltas'] ?? 0) ?> faltas
        </p>
    </div>
</section>
<?php endif; ?>
