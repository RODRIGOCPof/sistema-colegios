<?php
/** @var array $alumnos @var string $q @var string $baseUrl */
?>
<section class="page-head no-print">
    <div>
        <h1 class="page-title">Carnéts QR</h1>
        <p class="page-subtitle">Generación e impresión masiva de carnéts para lectura de asistencia</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('asistencia')) ?>">← Asistencias</a>
        <button class="btn btn-primary-solid" type="button" onclick="window.print()">Imprimir carnéts</button>
    </div>
</section>

<section class="card-panel no-print">
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="asistencia/carnets">
            <label class="search-field">Buscar alumno
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nombre, DNI o carné">
            </label>
            <button class="btn" type="submit">Filtrar</button>
        </form>
    </div>
</section>

<div class="carnet-grid">
    <?php foreach ($alumnos as $alumno): ?>
        <?php if (($alumno['codigo_carnet'] ?? '') === '') { continue; } ?>
        <article class="carnet">
            <div class="carnet-header">
                <span class="carnet-logo"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg></span>
                <span><?= e(APP_NAME) ?></span>
            </div>
            <div class="carnet-body">
                <div class="qr" data-codigo="<?= e($alumno['codigo_carnet']) ?>"></div>
                <div class="carnet-info">
                    <strong><?= e($alumno['apellidos'] . ', ' . $alumno['nombres']) ?></strong>
                    <span>DNI: <?= e($alumno['dni']) ?></span>
                    <span class="carnet-code"><?= e($alumno['codigo_carnet']) ?></span>
                </div>
            </div>
            <div class="carnet-footer">Presenta este código en la puerta · <?= e($baseUrl) ?></div>
        </article>
    <?php endforeach; ?>
    <?php if ($alumnos === []): ?>
        <p class="empty-state">No hay alumnos activos.</p>
    <?php endif; ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof QRCode !== 'function') return;
        document.querySelectorAll('.qr').forEach(function (el) {
            new QRCode(el, {
                text: el.dataset.codigo,
                width: 110, height: 110,
                colorDark: '#0f1b2d', colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        });
    });
</script>
