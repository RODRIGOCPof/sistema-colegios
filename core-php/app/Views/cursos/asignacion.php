<?php
/** @var array $asignaciones @var array $periodos @var int $periodoId @var array $grados
 *  @var array $cursos @var array $docentes @var int $gradoId @var int $docenteId */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Cursos y Docentes</h1>
        <p class="page-subtitle">Carga académica por periodo, grado y sección</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('docentes')) ?>">Docentes</a>
        <a class="btn" href="<?= e(url('cursos')) ?>">Catálogo de cursos</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Asignar docente a curso y sección</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('cursos/asignar')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="periodo_id" value="<?= (int) $periodoId ?>">
            <label>Grado / Sección
                <select name="grado_id" required>
                    <option value="">Seleccionar</option>
                    <?php foreach ($grados as $g): ?>
                        <option value="<?= e($g['id']) ?>" <?= $gradoId === (int) $g['id'] ? 'selected' : '' ?>>
                            <?= e($g['nivel']) ?>: <?= e($g['grado']) ?> - <?= e($g['seccion']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field">Curso
                <select name="curso_id" required>
                    <option value="">Seleccionar curso</option>
                    <?php foreach ($cursos as $c): ?>
                        <option value="<?= e($c['id']) ?>">
                            <?= e($c['nombre']) ?><?= $c['nivel'] ? ' (' . e($c['nivel']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field">Docente
                <select name="docente_id" required>
                    <option value="">Seleccionar docente</option>
                    <?php foreach ($docentes as $d): ?>
                        <option value="<?= e($d['id']) ?>" <?= $docenteId === (int) $d['id'] ? 'selected' : '' ?>>
                            <?= e($d['nombre']) ?><?= $d['especialidad'] ? ' · ' . e($d['especialidad']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Horas/sem
                <input type="number" name="horas_semana" min="1" max="40" value="4" style="width:86px" required>
            </label>
            <button class="btn btn-primary-solid" type="submit">Asignar</button>
        </form>
        <?php if ($docentes === [] || $cursos === []): ?>
            <p class="hint" style="margin-top:8px">
                Necesitas al menos un docente activo y un curso activo para realizar asignaciones.
            </p>
        <?php endif; ?>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Carga académica asignada</h2>
            <p class="card-panel-sub"><?= count($asignaciones) ?> asignación<?= count($asignaciones) === 1 ? '' : 'es' ?></p>
        </div>
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="cursos/asignacion">
            <label>Periodo
                <select name="periodo_id" onchange="this.form.submit()">
                    <?php foreach ($periodos as $p): ?>
                        <option value="<?= e($p['id']) ?>" <?= $periodoId === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= e($p['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Sección
                <select name="grado_id" onchange="this.form.submit()">
                    <option value="0">Todas</option>
                    <?php foreach ($grados as $g): ?>
                        <option value="<?= e($g['id']) ?>" <?= $gradoId === (int) $g['id'] ? 'selected' : '' ?>>
                            <?= e($g['nivel']) ?>: <?= e($g['grado']) ?> - <?= e($g['seccion']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Docente
                <select name="docente_id" onchange="this.form.submit()">
                    <option value="0">Todos</option>
                    <?php foreach ($docentes as $d): ?>
                        <option value="<?= e($d['id']) ?>" <?= $docenteId === (int) $d['id'] ? 'selected' : '' ?>>
                            <?= e($d['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Nivel</th><th>Sección</th><th>Curso</th><th>Docente</th><th class="num">Horas/sem</th><th class="num">Acción</th></tr>
            </thead>
            <tbody>
            <?php foreach ($asignaciones as $a): ?>
                <tr>
                    <td><?= e($a['nivel']) ?></td>
                    <td class="cell-main"><?= e($a['seccion']) ?></td>
                    <td>
                        <span class="cell-main"><?= e($a['curso']) ?></span>
                        <span class="cell-sub"><?= e(($a['codigo'] ? $a['codigo'] . ' · ' : '') . ($a['area'] ?: '')) ?></span>
                    </td>
                    <td>
                        <span class="cell-main"><?= e($a['docente']) ?></span>
                        <span class="cell-sub"><?= e($a['especialidad'] ?: '') ?></span>
                    </td>
                    <td class="num cell-mono"><?= (int) $a['horas_semana'] ?> h</td>
                    <td class="num">
                        <form method="post" action="<?= e(url('cursos/desasignar')) ?>" onsubmit="return confirm('¿Quitar esta asignación?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                            <input type="hidden" name="periodo_id" value="<?= (int) $periodoId ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Quitar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($asignaciones === []): ?>
                <tr><td colspan="6" class="empty-state">Aún no hay cursos asignados para estos filtros.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
