<?php
/** @var array $hijos @var int $alumnoId @var array|null $alumno @var array $cuentas @var array $errors @var string|null $success */
require BASE_PATH . '/app/Views/partials/child-select.php';
require BASE_PATH . '/app/Views/partials/alerts.php';
$total = 0.0;
$pagado = 0.0;
foreach ($cuentas as $cuenta) {
    $total += (float) $cuenta['monto_final'];
    $pagado += (float) $cuenta['pagado'];
}
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Pagos</h1>
        <p class="page-subtitle">Cuentas y pagos de <?= e($alumno['alumno'] ?? '—') ?></p>
    </div>
</section>

<section class="stat-grid">
    <div class="stat-card"><span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2h9l5 5v15H6z"/></svg></span><span><span class="stat-label">Total emitido</span><span class="stat-value"><?= e(money($total)) ?></span></span></div>
    <div class="stat-card"><span class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span><span><span class="stat-label">Pagado</span><span class="stat-value"><?= e(money($pagado)) ?></span></span></div>
    <div class="stat-card"><span class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><span><span class="stat-label">Saldo</span><span class="stat-value"><?= e(money($total - $pagado)) ?></span></span></div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Detalle de cuentas</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Concepto</th><th>Vencimiento</th><th class="num">Total</th><th class="num">Pagado</th><th class="num">Saldo</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($cuentas as $cuenta): ?>
                <?php
                $saldo = max(0, (float) $cuenta['monto_final'] - (float) $cuenta['pagado']);
                $clase = match ($cuenta['estado']) {
                    'pagado' => 'badge-success', 'parcial' => 'badge-warning', default => 'badge-danger',
                };
                ?>
                <tr>
                    <td class="cell-main"><?= e($cuenta['concepto']) ?></td>
                    <td><?= e($cuenta['fecha_vencimiento'] ?: '—') ?></td>
                    <td class="num"><?= e(money($cuenta['monto_final'])) ?></td>
                    <td class="num"><?= e(money($cuenta['pagado'])) ?></td>
                    <td class="num"><?= e(money($saldo)) ?></td>
                    <td><span class="badge <?= $clase ?>"><?= e(ucfirst($cuenta['estado'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($cuentas === []): ?>
                <tr><td colspan="6" class="empty-state">No hay cuentas registradas para este alumno.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
