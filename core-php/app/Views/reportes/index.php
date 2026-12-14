<?php
/** @var array $tipos @var array $filtros @var array $reporte @var array $periodos @var array $cursos */

$pdfUrl = base_url('index.php?' . http_build_query(['r' => 'reportes/pdf'] + $filtros));
$csvUrl = base_url('index.php?' . http_build_query(['r' => 'reportes/csv'] + $filtros));
$vista = array_slice($reporte['rows'], 0, 30);
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Reportes</h1>
        <p class="page-subtitle">Generación de informes y estadísticas en PDF o CSV</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e($csvUrl) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h7M9 17h7"/></svg>
            Exportar CSV
        </a>
        <a class="btn btn-primary-solid" href="<?= e($pdfUrl) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h6M9 17h6"/></svg>
            Descargar PDF
        </a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="report-grid">
    <?php foreach ($tipos as $clave => $info): ?>
        <a class="report-card <?= $filtros['tipo'] === $clave ? 'active' : '' ?>"
           href="<?= e(base_url('index.php?' . http_build_query(['r' => 'reportes', 'tipo' => $clave] + $filtros))) ?>">
            <span class="report-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                    <path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 12h5M9 16h5"/>
                </svg>
            </span>
            <span class="report-text">
                <strong><?= e($info[0]) ?></strong>
                <small><?= e($info[1]) ?></small>
            </span>
        </a>
    <?php endforeach; ?>
</div>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Filtros</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="reportes">
            <input type="hidden" name="tipo" value="<?= e($filtros['tipo']) ?>">
            <label>Periodo
                <select name="periodo_id">
                    <option value="0">Todos</option>
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>" <?= (int) $filtros['periodo_id'] === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Curso
                <select name="curso_id">
                    <option value="0">Todos</option>
                    <?php foreach ($cursos as $curso): ?>
                        <option value="<?= e($curso['id']) ?>" <?= (int) $filtros['curso_id'] === (int) $curso['id'] ? 'selected' : '' ?>>
                            <?= e($curso['nivel']) ?>: <?= e($curso['grado']) ?> - <?= e($curso['seccion']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Estado
                <select name="estado">
                    <?php foreach (['todos' => 'Todos', 'vigente' => 'Vigente', 'anulada' => 'Anulada', 'pendiente' => 'Pendiente', 'parcial' => 'Parcial', 'pagado' => 'Pagado', 'puntual' => 'Puntual', 'tardanza' => 'Tardanza', 'justificada' => 'Justificada', 'activo' => 'Activo'] as $valor => $etiqueta): ?>
                        <option value="<?= e($valor) ?>" <?= $filtros['estado'] === $valor ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Método de pago
                <select name="metodo">
                    <?php foreach (['todos' => 'Todos', 'efectivo' => 'Efectivo', 'yape_plin' => 'Yape / Plin', 'transferencia' => 'Transferencia', 'tarjeta' => 'Tarjeta'] as $valor => $etiqueta): ?>
                        <option value="<?= e($valor) ?>" <?= $filtros['metodo'] === $valor ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Desde<input type="date" name="fecha_desde" value="<?= e($filtros['fecha_desde']) ?>"></label>
            <label>Hasta<input type="date" name="fecha_hasta" value="<?= e($filtros['fecha_hasta']) ?>"></label>
            <button class="btn btn-primary-solid" type="submit">Aplicar</button>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title"><?= e($reporte['titulo']) ?></h2>
            <p class="card-panel-sub"><?= count($reporte['rows']) ?> fila<?= count($reporte['rows']) === 1 ? '' : 's' ?> · <?= e($reporte['nota']) ?></p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><?php foreach ($reporte['headers'] as $header): ?><th><?= e($header) ?></th><?php endforeach; ?></tr>
            </thead>
            <tbody>
            <?php foreach ($vista as $row): ?>
                <tr>
                    <?php foreach ($row as $cell): ?>
                        <td><?= e($cell) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($vista === []): ?>
                <tr><td colspan="<?= count($reporte['headers']) ?>" class="empty-state">No hay datos para los filtros elegidos.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (count($reporte['rows']) > 30): ?>
        <div class="card-panel-body" style="padding-top:0">
            <span class="card-panel-sub">Mostrando las primeras 30 filas. El PDF y el CSV incluyen todas.</span>
        </div>
    <?php endif; ?>
</section>
