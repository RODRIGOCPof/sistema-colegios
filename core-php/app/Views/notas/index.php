<?php
/** @var array $periodos @var int $periodoId @var array $cargas @var int $cdId
 *  @var array|null $carga @var int $bimestre @var array $bimestres
 *  @var array $evaluaciones @var array $alumnos @var array $mapa @var array $errors */
$filtros = ['periodo_id' => $periodoId, 'curso_docente_id' => $cdId, 'bimestre' => $bimestre];
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Notas</h1>
        <p class="page-subtitle">Registro de calificaciones por evaluación (escala 0-20)</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('evaluaciones', $filtros)) ?>">Gestionar evaluaciones</a>
        <a class="btn btn-primary-solid" href="<?= e(url('boletines', ['periodo_id' => $periodoId])) ?>">Ver boletines →</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Selección</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(url('notas')) ?>">
            <label>Periodo
                <select name="periodo_id" onchange="this.form.submit()">
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>" <?= $periodoId === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field">Curso / sección
                <select name="curso_docente_id" onchange="this.form.submit()">
                    <?php foreach ($cargas as $cargaItem): ?>
                        <option value="<?= e($cargaItem['id']) ?>" <?= $cdId === (int) $cargaItem['id'] ? 'selected' : '' ?>>
                            <?= e($cargaItem['nivel']) ?> · <?= e($cargaItem['seccion']) ?> · <?= e($cargaItem['curso']) ?> · <?= e($cargaItem['docente']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Bimestre
                <select name="bimestre" onchange="this.form.submit()">
                    <?php foreach ($bimestres as $num => $nombre): ?>
                        <option value="<?= e($num) ?>" <?= $bimestre === (int) $num ? 'selected' : '' ?>><?= e($nombre) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>
    </div>
</section>

<?php if ($carga === null): ?>
    <section class="card-panel"><p class="empty-state">Aún no hay carga académica asignada para este periodo.</p></section>
<?php else: ?>
<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title"><?= e($carga['curso']) ?> · <?= e($carga['seccion']) ?></h2>
            <p class="card-panel-sub">Docente: <?= e($carga['docente']) ?> · <?= e($bimestres[$bimestre]) ?></p>
        </div>
    </div>

    <?php if ($evaluaciones === []): ?>
        <p class="empty-state">Crea evaluaciones para este curso y bimestre antes de registrar notas.</p>
    <?php else: ?>
    <form method="post" action="<?= e(url('notas/save')) ?>">
        <?= csrf_field() ?>
        <?php foreach ($filtros as $k => $v): ?>
            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
        <?php endforeach; ?>
        <div class="table-wrap">
            <table class="data-table notas-table">
                <thead>
                    <tr>
                        <th>Alumno</th>
                        <?php foreach ($evaluaciones as $ev): ?>
                            <th class="num" title="Peso <?= e($ev['peso']) ?>"><?= e($ev['titulo']) ?><span class="cell-sub">Peso <?= e($ev['peso']) ?></span></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($alumnos as $alumno): ?>
                    <tr>
                        <td class="cell-main"><?= e($alumno['alumno']) ?><span class="cell-sub"><?= e($alumno['dni']) ?></span></td>
                        <?php foreach ($evaluaciones as $ev): ?>
                            <?php
                            $evId = (int) $ev['id'];
                            $matId = (int) $alumno['matricula_id'];
                            $valor = $mapa[$matId][$evId] ?? '';
                            ?>
                            <td class="num">
                                <input class="nota-input" type="number" step="0.01" min="0" max="20"
                                       name="notas[<?= $evId ?>][<?= $matId ?>]"
                                       value="<?= e((string) $valor) ?>" placeholder="—" aria-label="Nota de <?= e($alumno['alumno']) ?>">
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if ($alumnos === []): ?>
                    <tr><td colspan="<?= count($evaluaciones) + 1 ?>" class="empty-state">No hay alumnos matriculados en esta sección.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="form-actions" style="padding:16px">
            <button class="btn btn-primary-solid" type="submit">Guardar calificaciones</button>
            <span class="card-panel-sub">Deja un campo vacío para eliminar esa nota.</span>
        </div>
    </form>
    <?php endif; ?>
</section>
<?php endif; ?>
