<?php
/** @var array|null $apoderado @var array $hijos */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Mi perfil</h1>
        <p class="page-subtitle">Datos de contacto y alumnos vinculados</p>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Datos del apoderado</h2></div>
    <div class="card-panel-body">
        <div class="detail-grid">
            <div class="detail-item"><span>Nombres</span><strong><?= e(trim((string) ($apoderado['nombres'] ?? '') . ' ' . (string) ($apoderado['apellidos'] ?? ''))) ?></strong></div>
            <div class="detail-item"><span>DNI</span><strong><?= e($apoderado['dni'] ?? '—') ?></strong></div>
            <div class="detail-item"><span>WhatsApp</span><strong><?= e($apoderado['telefono_whatsapp'] ?? '—') ?></strong></div>
            <div class="detail-item"><span>Correo</span><strong><?= e($apoderado['email'] ?? '—') ?></strong></div>
        </div>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Alumnos vinculados</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Alumno</th><th>DNI</th><th>Curso</th><th class="num"></th></tr></thead>
            <tbody>
            <?php foreach ($hijos as $hijo): ?>
                <tr>
                    <td class="cell-main"><?= e($hijo['alumno']) ?></td>
                    <td><?= e($hijo['dni']) ?></td>
                    <td><?= e($hijo['curso']) ?></td>
                    <td class="num"><a class="btn btn-sm" href="<?= e(url('portal/notas', ['alumno_id' => $hijo['id']])) ?>">Ver notas</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($hijos === []): ?>
                <tr><td colspan="4" class="empty-state">No hay alumnos vinculados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
