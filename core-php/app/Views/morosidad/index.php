<?php
/** @var array $deudores @var float $saldo @var int $dias @var array $errors @var string|null $success */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Morosidad</h1>
        <p class="page-subtitle">Deudores activos y recordatorios automáticos por WhatsApp</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('reportes', ['tipo' => 'morosidad'])) ?>">Reporte completo →</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/></svg></span><span><span class="stat-label">Deudores</span><span class="stat-value"><?= count($deudores) ?></span></span></div>
    <div class="stat-card"><span class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><span><span class="stat-label">Saldo pendiente</span><span class="stat-value"><?= e(money($saldo)) ?></span></span></div>
</div>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Enviar recordatorios</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('morosidad/enviar')) ?>">
            <?= csrf_field() ?>
            <label>Intervalo mínimo (días)
                <input type="number" name="dias" min="1" max="90" value="<?= (int) $dias ?>" required>
            </label>
            <label style="flex-direction:row;align-items:center;gap:6px">
                <input type="checkbox" name="force" value="1" style="width:auto;height:auto"> Ignorar intervalo (forzar)
            </label>
            <button class="btn btn-primary-solid" type="submit"
                    onclick="return confirm('¿Enviar recordatorios a todos los deudores?');">Enviar ahora</button>
        </form>
        <p class="card-panel-sub" style="margin-top:10px">
            También puedes programarlo con cron: <code>php core-php/bin/recordatorios.php --dias=<?= (int) $dias ?></code>
        </p>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Deudores</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Alumno</th><th>Curso</th><th>Apoderado</th><th>WhatsApp</th><th class="num">Cuentas</th><th class="num">Saldo</th></tr></thead>
            <tbody>
            <?php foreach ($deudores as $d): ?>
                <tr>
                    <td class="cell-main"><?= e($d['alumno']) ?><span class="cell-sub"><?= e($d['dni']) ?></span></td>
                    <td><?= e($d['curso']) ?></td>
                    <td><?= e($d['apoderado'] ?: '—') ?></td>
                    <td><?= e($d['telefono_whatsapp'] ?: '—') ?></td>
                    <td class="num"><?= (int) $d['cuentas_pendientes'] ?></td>
                    <td class="num"><?= e(money($d['saldo'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($deudores === []): ?>
                <tr><td colspan="6" class="empty-state">No hay alumnos con saldo pendiente.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
