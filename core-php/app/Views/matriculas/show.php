<?php
/** @var array $matricula @var array $cuentas */
$saldoTotal = 0.0;
foreach ($cuentas as $cuenta) {
    $saldoTotal += max(0, (float) $cuenta['monto_final'] - (float) $cuenta['pagado']);
}
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Matrícula #<?= (int) $matricula['id'] ?></h1>
        <p class="page-subtitle"><?= e($matricula['apellidos'] . ', ' . $matricula['nombres']) ?> · <?= e($matricula['curso']) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('matriculas')) ?>">← Volver</a>
        <?php if ($matricula['estado'] === 'vigente'): ?>
        <form method="post" action="<?= e(url('matriculas/generar-una')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($matricula['id']) ?>">
            <button class="btn" type="submit">Generar cuentas</button>
        </form>
        <form method="post" action="<?= e(url('matriculas/anular')) ?>" onsubmit="return confirm('¿Anular esta matrícula?');">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($matricula['id']) ?>">
            <button class="btn btn-danger" type="submit">Anular</button>
        </form>
        <?php endif; ?>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Detalle de la matrícula</h2></div>
    <div class="card-panel-body">
        <div class="detail-grid">
            <div class="detail-item"><span>Alumno</span><strong><?= e($matricula['apellidos'] . ', ' . $matricula['nombres']) ?></strong></div>
            <div class="detail-item"><span>DNI / Carné</span><strong><?= e($matricula['dni'] . ' / ' . ($matricula['codigo_carnet'] ?: '—')) ?></strong></div>
            <div class="detail-item"><span>Curso</span><strong><?= e($matricula['curso']) ?></strong></div>
            <div class="detail-item"><span>Periodo</span><strong><?= e($matricula['periodo']) ?></strong></div>
            <div class="detail-item"><span>Fecha</span><strong><?= e($matricula['fecha_matricula']) ?></strong></div>
            <div class="detail-item"><span>Condición</span><strong><?= e(ucfirst($matricula['condicion'])) ?></strong></div>
            <div class="detail-item"><span>Estado</span><strong><?= e(ucfirst($matricula['estado'])) ?></strong></div>
            <div class="detail-item"><span>Saldo pendiente</span><strong><?= e(money($saldoTotal)) ?></strong></div>
        </div>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head">
        <h2 class="card-panel-title">Cuentas generadas</h2>
        <span class="badge badge-info"><?= count($cuentas) ?> cuentas</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Concepto</th><th class="num">Monto</th><th class="num">Beca</th><th class="num">Total</th><th class="num">Pagado</th><th class="num">Saldo</th><th>Estado</th><th class="num"></th></tr>
            </thead>
            <tbody>
            <?php foreach ($cuentas as $cuenta): ?>
                <?php
                $saldo = max(0, (float) $cuenta['monto_final'] - (float) $cuenta['pagado']);
                $clase = match ($cuenta['estado']) {
                    'pagado' => 'badge-success', 'parcial' => 'badge-warning', 'exonerado' => 'badge-info', default => 'badge-danger',
                };
                ?>
                <tr>
                    <td class="cell-main"><?= e($cuenta['concepto']) ?></td>
                    <td class="num"><?= e(money($cuenta['monto_original'])) ?></td>
                    <td class="num"><?= e(money($cuenta['descuento_beca'])) ?></td>
                    <td class="num"><?= e(money($cuenta['monto_final'])) ?></td>
                    <td class="num"><?= e(money($cuenta['pagado'])) ?></td>
                    <td class="num"><?= e(money($saldo)) ?></td>
                    <td><span class="badge <?= $clase ?>"><?= e(ucfirst($cuenta['estado'])) ?></span></td>
                    <td class="num"><a class="btn btn-sm" href="<?= e(url('cuentas/show', ['id' => $cuenta['id']])) ?>">Ver</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($cuentas === []): ?>
                <tr><td colspan="8" class="empty-state">Aún no hay cuentas. Usa «Generar cuentas».</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
