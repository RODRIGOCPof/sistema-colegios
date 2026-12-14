<?php
/** @var array $cuentas @var float $saldo @var int $dias @var array $errors @var string|null $success */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Vencimientos</h1>
        <p class="page-subtitle">Cuentas vencidas y avisos automáticos a apoderados</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('morosidad')) ?>">Ver morosidad</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><span><span class="stat-label">Cuentas vencidas</span><span class="stat-value"><?= count($cuentas) ?></span></span></div>
    <div class="stat-card"><span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2v20m-6-4h12"/></svg></span><span><span class="stat-label">Saldo vencido</span><span class="stat-value"><?= e(money($saldo)) ?></span></span></div>
</div>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Enviar avisos</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('vencimientos/enviar')) ?>">
            <?= csrf_field() ?>
            <label>Intervalo mínimo (días)
                <input type="number" name="dias" min="1" max="90" value="<?= (int) $dias ?>" required>
            </label>
            <label style="flex-direction:row;align-items:center;gap:6px">
                <input type="checkbox" name="force" value="1" style="width:auto;height:auto"> Ignorar intervalo
            </label>
            <button class="btn btn-primary-solid" type="submit"
                    onclick="return confirm('¿Enviar avisos de vencimiento a los apoderados?');">Enviar ahora</button>
        </form>
        <p class="card-panel-sub" style="margin-top:10px">
            Cron diario: <code>php core-php/bin/vencimientos.php --dias=<?= (int) $dias ?></code>
        </p>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Detalle</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Alumno</th><th>Concepto</th><th>Vencimiento</th><th class="num">Atraso</th><th>Apoderado</th><th class="num">Saldo</th></tr></thead>
            <tbody>
            <?php foreach ($cuentas as $cuenta): ?>
                <tr>
                    <td class="cell-main"><?= e($cuenta['alumno']) ?><span class="cell-sub"><?= e($cuenta['curso']) ?></span></td>
                    <td><?= e($cuenta['concepto']) ?></td>
                    <td><?= e($cuenta['fecha_vencimiento']) ?></td>
                    <td class="num"><span class="badge badge-warning"><?= (int) $cuenta['dias_atraso'] ?> d</span></td>
                    <td><?= e($cuenta['apoderado'] ?: '—') ?><span class="cell-sub"><?= e($cuenta['telefono_whatsapp'] ?: '') ?></span></td>
                    <td class="num"><?= e(money($cuenta['saldo'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($cuentas === []): ?>
                <tr><td colspan="6" class="empty-state">No hay cuentas vencidas con saldo pendiente.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
