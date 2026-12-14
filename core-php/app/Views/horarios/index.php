<?php
/** @var array $dias @var array $porDia @var int $total @var array $cargas @var array $periodos
 *  @var int $periodoId @var array $grados @var array $docentes @var int $gradoId @var int $docenteId */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Horarios</h1>
        <p class="page-subtitle">Programación semanal de clases con validación automática de cruces por sección y docente</p>
    </div>
    <div class="page-actions no-print">
        <a class="btn" href="<?= e(url('cursos/asignacion', ['periodo_id' => $periodoId])) ?>">Cursos y Docentes</a>
        <button class="btn btn-primary-solid" type="button" onclick="window.print()">Imprimir horario</button>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel no-print">
    <div class="card-panel-head"><h2 class="card-panel-title">Agregar bloque horario</h2></div>
    <div class="card-panel-body">
        <?php if ($cargas === []): ?>
            <p class="empty-state" style="padding:10px 0">
                Aún no hay cursos asignados a secciones en este periodo.
                <a class="btn btn-sm btn-primary-solid" href="<?= e(url('cursos/asignacion', ['periodo_id' => $periodoId])) ?>" style="margin-left:8px">Asignar cursos y docentes →</a>
            </p>
        <?php else: ?>
            <form class="filters" method="post" action="<?= e(url('horarios/store')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="periodo_id" value="<?= (int) $periodoId ?>">
                <input type="hidden" name="grado_id" value="<?= (int) $gradoId ?>">
                <input type="hidden" name="docente_id" value="<?= (int) $docenteId ?>">
                <label class="search-field">Sección · Curso · Docente
                    <select name="curso_docente_id" required>
                        <option value="">Seleccionar asignación</option>
                        <?php foreach ($cargas as $c): ?>
                            <?php if ($gradoId > 0 && (int) $c['grado_seccion_id'] !== $gradoId) { continue; } ?>
                            <?php if ($docenteId > 0 && (int) $c['docente_id'] !== $docenteId) { continue; } ?>
                            <option value="<?= e($c['id']) ?>">
                                <?= e($c['nivel']) ?>: <?= e($c['seccion']) ?> · <?= e($c['curso']) ?> — <?= e($c['docente']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Día
                    <select name="dia_semana" required>
                        <?php foreach ($dias as $num => $nombre): ?>
                            <option value="<?= (int) $num ?>"><?= e($nombre) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Inicio<input type="time" name="hora_inicio" value="08:00" required></label>
                <label>Fin<input type="time" name="hora_fin" value="09:30" required></label>
                <label>Aula<input name="aula" placeholder="Aula 101" style="width:120px"></label>
                <button class="btn btn-primary-solid" type="submit">Agregar bloque</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Grilla semanal</h2>
            <p class="card-panel-sub"><?= (int) $total ?> bloque<?= $total === 1 ? '' : 's' ?> programado<?= $total === 1 ? '' : 's' ?></p>
        </div>
        <form class="filters no-print" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="horarios">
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

    <div class="card-panel-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
            <?php foreach ($dias as $num => $nombre): ?>
                <?php $items = $porDia[$num] ?? []; ?>
                <?php if ($num === 6 && $items === []) { continue; } ?>
                <div style="border:1px solid var(--border);border-radius:14px;background:var(--input);display:flex;flex-direction:column;overflow:hidden">
                    <div style="padding:10px 14px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;background:var(--surface)">
                        <strong style="font-size:13px"><?= e($nombre) ?></strong>
                        <span class="badge badge-muted"><?= count($items) ?></span>
                    </div>
                    <div style="padding:10px;display:flex;flex-direction:column;gap:8px;flex:1">
                        <?php foreach ($items as $b): ?>
                            <div style="padding:10px 11px;border:1px solid var(--border);border-left:3px solid var(--brand);border-radius:10px;background:var(--surface-solid)">
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
                                    <span class="cell-mono" style="font-size:11px;color:var(--brand);font-weight:700">
                                        <?= e(substr((string) $b['hora_inicio'], 0, 5)) ?> – <?= e(substr((string) $b['hora_fin'], 0, 5)) ?>
                                    </span>
                                    <?php if (($b['aula'] ?? '') !== '' && $b['aula'] !== null): ?>
                                        <span class="badge badge-info" style="font-size:10px"><?= e($b['aula']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:13px;font-weight:700;margin-top:4px"><?= e($b['curso']) ?></div>
                                <div style="font-size:11.5px;color:var(--text-soft);margin-top:2px"><?= e($b['nivel'] . ' · ' . $b['seccion']) ?></div>
                                <div style="font-size:11px;color:var(--muted);margin-top:2px"><?= e($b['docente']) ?></div>
                                <form method="post" action="<?= e(url('horarios/delete')) ?>" class="no-print" style="margin-top:8px;text-align:right">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($b['id']) ?>">
                                    <input type="hidden" name="periodo_id" value="<?= (int) $periodoId ?>">
                                    <input type="hidden" name="grado_id" value="<?= (int) $gradoId ?>">
                                    <input type="hidden" name="docente_id" value="<?= (int) $docenteId ?>">
                                    <button class="btn btn-sm btn-danger" type="submit" style="padding:3px 8px;font-size:11px">Quitar</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($items === []): ?>
                            <p style="margin:auto;padding:18px 8px;text-align:center;font-size:12px;color:var(--muted)">Sin clases</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
