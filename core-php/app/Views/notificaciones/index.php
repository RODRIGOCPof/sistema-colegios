<?php
/** @var array $registros @var int $total @var int $page @var int $perPage @var string $tipo
 *  @var string $estado @var array $stats @var array $apoderados @var array $alumnos */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Notificaciones</h1>
        <p class="page-subtitle">Envío de avisos a apoderados por WhatsApp y registro de entregas</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('portal')) ?>">Ver portal →</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg></span><span><span class="stat-label">Enviadas</span><span class="stat-value"><?= (int) ($stats['total'] ?? 0) ?></span></span></div>
    <div class="stat-card"><span class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/></svg></span><span><span class="stat-label">Entregadas al servicio</span><span class="stat-value"><?= (int) ($stats['enviadas'] ?? 0) ?></span></span></div>
    <div class="stat-card"><span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 6 6 18M6 6l12 12"/></svg></span><span><span class="stat-label">Fallidas</span><span class="stat-value"><?= (int) ($stats['fallidas'] ?? 0) ?></span></span></div>
</div>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Nuevo aviso</h2></div>
    <div class="card-panel-body">
        <form class="form-grid-2" method="post" action="<?= e(url('notificaciones/send')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="apoderado_id">Apoderado *</label>
                <select id="apoderado_id" name="apoderado_id" required>
                    <option value="">Seleccionar</option>
                    <?php foreach ($apoderados as $apoderado): ?>
                        <option value="<?= e($apoderado['id']) ?>" <?= old('apoderado_id') === (string) $apoderado['id'] ? 'selected' : '' ?>>
                            <?= e($apoderado['nombre']) ?> · <?= e($apoderado['telefono_whatsapp'] ?: 'sin WhatsApp') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('apoderado_id', $errors) ?>
            </div>
            <div class="form-group">
                <label for="alumno_id">Alumno (opcional)</label>
                <select id="alumno_id" name="alumno_id">
                    <option value="0">Ninguno</option>
                    <?php foreach ($alumnos as $alumno): ?>
                        <option value="<?= e($alumno['id']) ?>" <?= old('alumno_id', '0') === (string) $alumno['id'] ? 'selected' : '' ?>>
                            <?= e($alumno['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo">
                    <?php $tipoActual = old('tipo', 'aviso'); ?>
                    <?php foreach (['aviso' => 'Aviso general', 'pago' => 'Pago / pensiones', 'asistencia' => 'Asistencia', 'morosidad' => 'Morosidad'] as $valor => $etiqueta): ?>
                        <option value="<?= e($valor) ?>" <?= $tipoActual === $valor ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="titulo">Título *</label>
                <input id="titulo" name="titulo" required value="<?= old('titulo') ?>" placeholder="Ej: Recordatorio de pago">
                <?= field_error('titulo', $errors) ?>
            </div>
            <div class="form-group full">
                <label for="mensaje">Mensaje *</label>
                <textarea id="mensaje" name="mensaje" rows="3" required placeholder="Escribe el aviso..."><?= old('mensaje') ?></textarea>
                <?= field_error('mensaje', $errors) ?>
            </div>
            <div class="form-actions full">
                <button class="btn btn-primary-solid" type="submit">Enviar aviso</button>
            </div>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head">
        <h2 class="card-panel-title">Historial</h2>
        <form class="filters" method="get" action="<?= e(url('notificaciones')) ?>">
            <label>Tipo
                <select name="tipo">
                    <option value="todos">Todos</option>
                    <?php foreach (['aviso', 'pago', 'asistencia', 'morosidad'] as $op): ?>
                        <option value="<?= e($op) ?>" <?= $tipo === $op ? 'selected' : '' ?>><?= e(ucfirst($op)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Estado
                <select name="estado">
                    <option value="todos">Todos</option>
                    <?php foreach (['enviado', 'pendiente', 'fallido'] as $op): ?>
                        <option value="<?= e($op) ?>" <?= $estado === $op ? 'selected' : '' ?>><?= e(ucfirst($op)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn btn-sm" type="submit">Filtrar</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Fecha</th><th>Tipo</th><th>Apoderado</th><th>Alumno</th><th>Título</th><th>Canal</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($registros as $registro): ?>
                <?php $clase = match ($registro['estado']) { 'enviado' => 'badge-success', 'pendiente' => 'badge-warning', default => 'badge-danger' }; ?>
                <tr>
                    <td><?= e($registro['creado_en']) ?></td>
                    <td><?= e(ucfirst($registro['tipo'])) ?></td>
                    <td><?= e($registro['apoderado'] ?: '—') ?><span class="cell-sub"><?= e($registro['telefono_whatsapp'] ?: '') ?></span></td>
                    <td><?= e($registro['alumno'] ?: '—') ?></td>
                    <td class="cell-main"><?= e($registro['titulo']) ?></td>
                    <td><?= e(ucfirst($registro['canal'])) ?></td>
                    <td><span class="badge <?= $clase ?>"><?= e(ucfirst($registro['estado'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($registros === []): ?>
                <tr><td colspan="7" class="empty-state">No hay notificaciones registradas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($total, $perPage, $page, 'notificaciones', ['tipo' => $tipo, 'estado' => $estado]) ?>
</section>
