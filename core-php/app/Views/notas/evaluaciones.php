<?php
/** @var array $periodos @var int $periodoId @var array $cargas @var int $cdId
 *  @var int $bimestre @var array $bimestres @var array $evaluaciones @var array $errors */
$filtros = ['periodo_id' => $periodoId, 'curso_docente_id' => $cdId, 'bimestre' => $bimestre];
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Evaluaciones</h1>
        <p class="page-subtitle">Configura las evaluaciones ponderadas de cada curso y bimestre</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('boletines', ['periodo_id' => $periodoId])) ?>">Boletines</a>
        <a class="btn btn-primary-solid" href="<?= e(url('notas', $filtros)) ?>">Registrar notas →</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Selección</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(url('evaluaciones')) ?>">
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
                    <?php foreach ($cargas as $carga): ?>
                        <option value="<?= e($carga['id']) ?>" <?= $cdId === (int) $carga['id'] ? 'selected' : '' ?>>
                            <?= e($carga['nivel']) ?> · <?= e($carga['seccion']) ?> · <?= e($carga['curso']) ?> · <?= e($carga['docente']) ?>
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

<?php if ($cdId > 0): ?>
<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Nueva evaluación</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('evaluaciones/store')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="periodo_id" value="<?= e($periodoId) ?>">
            <input type="hidden" name="curso_docente_id" value="<?= e($cdId) ?>">
            <input type="hidden" name="bimestre" value="<?= e($bimestre) ?>">
            <label class="search-field">Título<input name="titulo" required placeholder="Ej: Prueba parcial 1"></label>
            <label>Peso<input type="number" step="0.01" min="0.01" max="100" name="peso" value="1" required></label>
            <label>Fecha<input type="date" name="fecha" value="<?= e(date('Y-m-d')) ?>"></label>
            <button class="btn btn-primary-solid" type="submit">Agregar</button>
        </form>
    </div>
</section>
<?php endif; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Evaluaciones del bimestre</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Fecha</th><th>Evaluación</th><th class="num">Peso</th><th class="num">Notas</th><th class="num">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($evaluaciones as $ev): ?>
                <tr>
                    <td><?= e($ev['fecha'] ?: '—') ?></td>
                    <td class="cell-main"><?= e($ev['titulo']) ?></td>
                    <td class="num"><?= e($ev['peso']) ?></td>
                    <td class="num"><?= (int) $ev['num_notas'] ?></td>
                    <td class="num">
                        <form method="post" action="<?= e(url('evaluaciones/delete')) ?>" onsubmit="return confirm('¿Eliminar la evaluación y sus notas?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= e($ev['id']) ?>">
                            <?php foreach ($filtros as $k => $v): ?>
                                <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                            <?php endforeach; ?>
                            <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($evaluaciones === []): ?>
                <tr><td colspan="5" class="empty-state">No hay evaluaciones registradas para esta selección.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
