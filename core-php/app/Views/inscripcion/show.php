<?php
/** @var array $alumno @var array $apoderados @var array $matriculas @var array $becas @var array|null $periodo */
?>
<section class="page-head">
    <div>
        <h1 class="page-title"><?= e($alumno['apellidos'] . ', ' . $alumno['nombres']) ?></h1>
        <p class="page-subtitle">Ficha del alumno · CARNÉ <?= e($alumno['codigo_carnet'] ?: '—') ?></p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('inscripcion')) ?>">← Volver</a>
        <a class="btn" href="<?= e(url('inscripcion/edit', ['id' => $alumno['id']])) ?>">Editar</a>
        <?php if ($periodo !== null): ?>
            <a class="btn btn-primary-solid" href="<?= e(url('matriculas/create', ['alumno_id' => $alumno['id'], 'periodo_id' => $periodo['id']])) ?>">
                Matricular
            </a>
        <?php endif; ?>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Datos personales</h2></div>
    <div class="card-panel-body">
        <div class="detail-grid">
            <div class="detail-item"><span>DNI</span><strong><?= e($alumno['dni']) ?></strong></div>
            <div class="detail-item"><span>Nacimiento</span><strong><?= e($alumno['fecha_nacimiento'] ?: '—') ?></strong></div>
            <div class="detail-item"><span>Sexo</span><strong><?= e($alumno['sexo'] === 'F' ? 'Femenino' : 'Masculino') ?></strong></div>
            <div class="detail-item"><span>Estado</span><strong><?= e(ucfirst($alumno['estado'])) ?></strong></div>
        </div>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Apoderados</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Apoderado</th><th>DNI</th><th>Parentesco</th><th>WhatsApp</th><th>Responsable pago</th></tr></thead>
            <tbody>
            <?php foreach ($apoderados as $apoderado): ?>
                <tr>
                    <td class="cell-main"><?= e($apoderado['apellidos'] . ', ' . $apoderado['nombres']) ?></td>
                    <td><?= e($apoderado['dni']) ?></td>
                    <td><?= e($apoderado['parentesco']) ?></td>
                    <td><?= e($apoderado['telefono_whatsapp'] ?: '—') ?></td>
                    <td>
                        <span class="badge <?= (bool) $apoderado['es_responsable_pago'] ? 'badge-success' : 'badge-muted' ?>">
                            <?= (bool) $apoderado['es_responsable_pago'] ? 'Sí' : 'No' ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($apoderados === []): ?>
                <tr><td colspan="5" class="empty-state">Sin apoderados registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Matrículas</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Periodo</th><th>Curso</th><th>Fecha</th><th>Condición</th><th>Estado</th><th class="num">Cuentas</th></tr></thead>
            <tbody>
            <?php foreach ($matriculas as $matricula): ?>
                <tr>
                    <td><?= e($matricula['periodo']) ?></td>
                    <td class="cell-main"><?= e($matricula['grado'] . ' - ' . $matricula['seccion']) ?></td>
                    <td><?= e($matricula['fecha_matricula']) ?></td>
                    <td><?= e(ucfirst($matricula['condicion'])) ?></td>
                    <td><span class="badge <?= $matricula['estado'] === 'vigente' ? 'badge-success' : 'badge-danger' ?>"><?= e(ucfirst($matricula['estado'])) ?></span></td>
                    <td class="num"><a href="<?= e(url('matriculas/show', ['id' => $matricula['id']])) ?>">Ver detalle →</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($matriculas === []): ?>
                <tr><td colspan="6" class="empty-state">Aún no tiene matrículas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($becas !== []): ?>
<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Becas del periodo</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Beca</th><th>Tipo</th><th>Valor</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($becas as $beca): ?>
                <tr>
                    <td class="cell-main"><?= e($beca['nombre']) ?></td>
                    <td><?= e($beca['tipo'] === 'porcentaje' ? 'Porcentaje' : 'Monto fijo') ?></td>
                    <td><?= e($beca['tipo'] === 'porcentaje' ? $beca['valor'] . '%' : money($beca['valor'])) ?></td>
                    <td><span class="badge <?= $beca['asignacion'] === 'activo' ? 'badge-success' : 'badge-muted' ?>"><?= e(ucfirst($beca['asignacion'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
