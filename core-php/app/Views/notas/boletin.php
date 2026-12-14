<?php
/** @var array|null $colegio @var array $periodos @var int $periodoId @var array $grados
 *  @var int $gradoId @var array $matriculas @var int $matriculaId @var array $boletin */
?>
<section class="page-head no-print">
    <div>
        <h1 class="page-title">Boletines de Notas</h1>
        <p class="page-subtitle">Consolidado por alumno, curso y bimestre</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('notas', ['periodo_id' => $periodoId])) ?>">← Notas</a>
        <?php if ($boletin !== []): ?>
            <button class="btn btn-primary-solid" type="button" onclick="window.print()">Imprimir boletín</button>
        <?php endif; ?>
    </div>
</section>

<section class="card-panel no-print">
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(url('boletines')) ?>">
            <label>Periodo
                <select name="periodo_id" onchange="this.form.submit()">
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>" <?= $periodoId === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Sección
                <select name="grado_id" onchange="this.form.submit()">
                    <option value="0">Todas</option>
                    <?php foreach ($grados as $grado): ?>
                        <option value="<?= e($grado['id']) ?>" <?= $gradoId === (int) $grado['id'] ? 'selected' : '' ?>>
                            <?= e($grado['nivel']) ?>: <?= e($grado['grado']) ?> - <?= e($grado['seccion']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field">Alumno
                <select name="matricula_id" onchange="this.form.submit()">
                    <?php foreach ($matriculas as $matricula): ?>
                        <option value="<?= e($matricula['id']) ?>" <?= $matriculaId === (int) $matricula['id'] ? 'selected' : '' ?>>
                            <?= e($matricula['apellidos'] . ', ' . $matricula['nombres']) ?> · <?= e($matricula['curso']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>
    </div>
</section>

<?php if ($boletin === []): ?>
    <section class="card-panel"><p class="empty-state">No hay datos para mostrar. Selecciona un alumno matriculado.</p></section>
<?php else: ?>
    <?php $m = $boletin['matricula']; ?>
    <section class="card-panel boletin">
        <div class="card-panel-head">
            <div>
                <h2 class="card-panel-title"><?= e($colegio['nombre'] ?? APP_NAME) ?></h2>
                <p class="card-panel-sub">Boletín de calificaciones · <?= e($m['periodo']) ?></p>
            </div>
        </div>
        <div class="card-panel-body">
            <div class="detail-grid">
                <div class="detail-item"><span>Alumno</span><strong><?= e($m['apellidos'] . ', ' . $m['nombres']) ?></strong></div>
                <div class="detail-item"><span>DNI / Carné</span><strong><?= e($m['dni'] . ' / ' . ($m['codigo_carnet'] ?: '—')) ?></strong></div>
                <div class="detail-item"><span>Sección</span><strong><?= e($m['curso']) ?></strong></div>
                <div class="detail-item"><span>Condición</span><strong><?= e(ucfirst($m['condicion'])) ?></strong></div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Curso</th><th>Docente</th><th class="num">I</th><th class="num">II</th><th class="num">III</th><th class="num">IV</th><th class="num">Final</th><th>Logro</th></tr>
                </thead>
                <tbody>
                <?php foreach ($boletin['cursos'] as $curso): ?>
                    <tr>
                        <td class="cell-main"><?= e($curso['curso']) ?><span class="cell-sub"><?= e($curso['area'] ?: $curso['codigo']) ?></span></td>
                        <td><?= e($curso['docente']) ?></td>
                        <?php foreach ([1, 2, 3, 4] as $b): ?>
                            <td class="num"><?= $curso['bimestres'][$b] !== null ? e(number_format((float) $curso['bimestres'][$b], 2)) : '—' ?></td>
                        <?php endforeach; ?>
                        <td class="num"><strong><?= $curso['final'] !== null ? e(number_format((float) $curso['final'], 2)) : '—' ?></strong></td>
                        <td><span class="badge <?= $curso['final'] !== null && $curso['final'] >= 11 ? 'badge-success' : 'badge-warning' ?>"><?= e(\App\Models\Nota::literal($curso['final'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($boletin['cursos'] === []): ?>
                    <tr><td colspan="8" class="empty-state">Aún no hay cursos asignados a esta sección.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-panel-body">
            <p class="card-panel-sub">
                Asistencia: <?= (int) ($boletin['asistencia']['puntuales'] ?? 0) ?> puntuales ·
                <?= (int) ($boletin['asistencia']['tardanzas'] ?? 0) ?> tardanzas ·
                <?= (int) ($boletin['asistencia']['faltas'] ?? 0) ?> faltas ·
                <?= (int) ($boletin['asistencia']['justificadas'] ?? 0) ?> justificadas
            </p>
        </div>
    </section>
<?php endif; ?>
