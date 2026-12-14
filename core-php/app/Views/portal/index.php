<?php
/** @var array $resumen @var array|null $apoderado @var string|null $success @var array $errors */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Hola, <?= e(explode(' ', (string) ($apoderado['nombres'] ?? ''))[0] ?: 'apoderado') ?></h1>
        <p class="page-subtitle">Aquí puedes seguir el desempeño y situación de tus hijos</p>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<?php if ($resumen === []): ?>
    <section class="card-panel"><p class="empty-state">Aún no hay alumnos vinculados a tu cuenta.</p></section>
<?php else: ?>
<div class="carnet-grid">
    <?php foreach ($resumen as $item): ?>
        <?php $hijo = $item['alumno']; ?>
        <section class="card-panel portal-child">
            <div class="card-panel-head">
                <div>
                    <h2 class="card-panel-title"><?= e($hijo['alumno']) ?></h2>
                    <p class="card-panel-sub"><?= e($hijo['curso']) ?> · <?= e($hijo['periodo']) ?></p>
                </div>
            </div>
            <div class="card-panel-body">
                <div class="detail-grid">
                    <div class="detail-item"><span>Por pagar</span><strong><?= e(money($item['saldo'])) ?></strong></div>
                    <div class="detail-item"><span>Cuentas pendientes</span><strong><?= (int) $item['pendientes'] ?></strong></div>
                    <div class="detail-item"><span>Asistencias (30 d)</span><strong><?= (int) $item['asistencias'] ?></strong></div>
                    <div class="detail-item"><span>Tardanzas</span><strong><?= (int) $item['tardanzas'] ?></strong></div>
                </div>
                <div class="page-actions" style="margin-top:16px">
                    <a class="btn btn-sm" href="<?= e(url('portal/pagos', ['alumno_id' => $hijo['id']])) ?>">Pagos</a>
                    <a class="btn btn-sm" href="<?= e(url('portal/asistencia', ['alumno_id' => $hijo['id']])) ?>">Asistencia</a>
                    <a class="btn btn-sm btn-primary-solid" href="<?= e(url('portal/notas', ['alumno_id' => $hijo['id']])) ?>">Notas</a>
                </div>
            </div>
        </section>
    <?php endforeach; ?>
</div>
<?php endif; ?>
