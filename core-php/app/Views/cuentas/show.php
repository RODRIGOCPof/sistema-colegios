<?php
/** @var array $cuenta @var array $pagos @var array $errors */
$saldo = max(0, (float) $cuenta['monto_final'] - (float) $cuenta['pagado']);
$clase = match ($cuenta['estado']) {
    'pagado' => 'badge-success', 'parcial' => 'badge-warning', 'exonerado' => 'badge-info', default => 'badge-danger',
};
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Cuenta #<?= (int) $cuenta['id'] ?></h1>
        <p class="page-subtitle"><?= e($cuenta['alumno']) ?> · <?= e($cuenta['concepto']) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('cuentas')) ?>">← Volver a cuentas</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Resumen de la cuenta</h2></div>
    <div class="card-panel-body">
        <div class="detail-grid">
            <div class="detail-item"><span>Alumno</span><strong><?= e($cuenta['alumno']) ?></strong></div>
            <div class="detail-item"><span>DNI / Carné</span><strong><?= e($cuenta['dni'] . ' / ' . ($cuenta['codigo_carnet'] ?: '—')) ?></strong></div>
            <div class="detail-item"><span>Concepto</span><strong><?= e($cuenta['concepto']) ?></strong></div>
            <div class="detail-item"><span>Curso / Periodo</span><strong><?= e($cuenta['curso'] . ' · ' . $cuenta['periodo']) ?></strong></div>
            <div class="detail-item"><span>Monto original</span><strong><?= e(money($cuenta['monto_original'])) ?></strong></div>
            <div class="detail-item"><span>Descuento (beca)</span><strong><?= e(money($cuenta['descuento_beca'])) ?></strong></div>
            <div class="detail-item"><span>Total a pagar</span><strong><?= e(money($cuenta['monto_final'])) ?></strong></div>
            <div class="detail-item"><span>Pagado / Saldo</span><strong><?= e(money($cuenta['pagado'])) ?> / <?= e(money($saldo)) ?></strong></div>
            <div class="detail-item"><span>Estado</span><strong><span class="badge <?= $clase ?>"><?= e(ucfirst($cuenta['estado'])) ?></span></strong></div>
        </div>
    </div>
</section>

<?php if ($saldo > 0): ?>
<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Registrar pago</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('cuentas/pagar')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="cuenta_id" value="<?= e($cuenta['id']) ?>">
            <label>Monto<input type="number" step="0.01" name="monto" value="<?= e(number_format($saldo, 2, '.', '')) ?>" required></label>
            <label>Método
                <select name="metodo_pago" required>
                    <?php $metodo = old('metodo', 'efectivo'); ?>
                    <?php foreach (['efectivo' => 'Efectivo', 'yape_plin' => 'Yape / Plin', 'transferencia' => 'Transferencia', 'tarjeta' => 'Tarjeta'] as $valor => $etiqueta): ?>
                        <option value="<?= e($valor) ?>" <?= $metodo === $valor ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field">N.º de operación<input name="numero_operacion" value="<?= old('numero', '') ?>" placeholder="Opcional"></label>
            <button class="btn btn-primary-solid" type="submit">Registrar pago</button>
        </form>
        <?php if (isset($errors['monto'])): ?>
            <p class="field-error"><?= e($errors['monto']) ?></p>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Historial de pagos</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Fecha</th><th>Monto</th><th>Método</th><th>Operación</th><th>Cajero</th></tr></thead>
            <tbody>
            <?php foreach ($pagos as $pago): ?>
                <tr>
                    <td><?= e($pago['fecha_pago']) ?></td>
                    <td class="cell-main"><?= e(money($pago['monto_pagado'])) ?></td>
                    <td><?= e(str_replace('_', ' / ', ucfirst($pago['metodo_pago']))) ?></td>
                    <td><?= e($pago['numero_operacion'] ?: '—') ?></td>
                    <td><?= e($pago['cajero']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($pagos === []): ?>
                <tr><td colspan="5" class="empty-state">Aún no hay pagos registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
