<?php
use App\Core\Auth;

/** @var array $db @var array $node @var array $metricas @var array $actividad
 *  @var string $nodeUrl @var string $socketToken */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Monitoreo</h1>
        <p class="page-subtitle">Salud del sistema, métricas y eventos en tiempo real</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('morosidad')) ?>">Recordatorios</a>
        <button class="btn btn-primary-solid" type="button" onclick="location.reload()">Actualizar</button>
    </div>
</section>

<section class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon <?= $db['ok'] ? 'green' : 'red' ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M4 12h16M4 17h16"/></svg></span>
        <span><span class="stat-label">Base de datos · MySQL</span><span class="stat-value" style="font-size:14px"><?= e($db['ok'] ? 'ONLINE · ' . $db['version'] : 'OFFLINE') ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon <?= $node['ok'] ? 'green' : 'red' ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2v4m0 12v4M4.9 4.9l2.8 2.8m8.6 8.6 2.8 2.8M2 12h4m12 0h4"/></svg></span>
        <span><span class="stat-label">Microservicio Node</span><span class="stat-value" style="font-size:14px"><?= e($node['ok'] ? 'ONLINE · ' . (int) ($node['data']['clients'] ?? 0) . ' sockets' : 'OFFLINE') ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20V10m6 10V4M6 20v-6"/></svg></span>
        <span><span class="stat-label">Saldo por cobrar</span><span class="stat-value" id="m-saldo" style="font-size:16px"><?= e(money($metricas['saldo'])) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
        <span><span class="stat-label">Última verificación</span><span class="stat-value" id="m-time" style="font-size:14px"><?= e(date('H:i:s')) ?></span></span>
    </div>
</section>

<div class="stat-grid">
    <div class="stat-card"><span><span class="stat-label">Alumnos activos</span><span class="stat-value" id="m-alumnos"><?= (int) $metricas['alumnos'] ?></span></span></div>
    <div class="stat-card"><span><span class="stat-label">Matrículas vigentes</span><span class="stat-value" id="m-matriculas"><?= (int) $metricas['matriculas'] ?></span></span></div>
    <div class="stat-card"><span><span class="stat-label">Cuentas pendientes</span><span class="stat-value" id="m-cuentas"><?= (int) $metricas['cuentas_pendientes'] ?></span></span></div>
    <div class="stat-card"><span><span class="stat-label">Asistencias hoy</span><span class="stat-value" id="m-asistencias"><?= (int) $metricas['asistencias_hoy'] ?></span></span></div>
    <div class="stat-card"><span><span class="stat-label">Notificaciones hoy</span><span class="stat-value" id="m-notificaciones"><?= (int) $metricas['notificaciones_hoy'] ?></span></span></div>
</div>

<section class="card-panel">
    <div class="card-panel-head">
        <h2 class="card-panel-title">Actividad reciente</h2>
        <span class="connection-badge"><span class="connection-dot online" id="mon-dot"></span><span id="mon-label">EN VIVO</span></span>
    </div>
    <div class="card-panel-body">
        <div class="live-feed" id="mon-feed">
            <?php foreach ($actividad as $item): ?>
                <div class="live-item">
                    <span class="live-time"><?= e(substr((string) $item['fecha'], -8, 5)) ?></span>
                    <span class="live-name"><?= e($item['titulo']) ?></span>
                    <span class="live-curso"><?= e($item['evento']) ?></span>
                    <span class="badge badge-muted"><?= e($item['detalle']) ?></span>
                </div>
            <?php endforeach; ?>
            <?php if ($actividad === []): ?>
                <p class="empty-state" id="mon-empty">Aún no hay actividad registrada.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<script src="<?= e($nodeUrl) ?>/socket.io/socket.io.js"></script>
<script>
(function () {
    const $ = function (id) { return document.getElementById(id); };
    const money = function (n) { return 'S/ ' + Number(n).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };

    function refresh() {
        fetch('<?= e(url('monitoreo/health')) ?>', {credentials: 'same-origin'})
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || !d.metricas) return;
                $('m-alumnos').textContent = d.metricas.alumnos;
                $('m-matriculas').textContent = d.metricas.matriculas;
                $('m-cuentas').textContent = d.metricas.cuentas_pendientes;
                $('m-asistencias').textContent = d.metricas.asistencias_hoy;
                $('m-notificaciones').textContent = d.metricas.notificaciones_hoy;
                $('m-saldo').textContent = money(d.metricas.saldo);
                $('m-time').textContent = d.servidor.substring(11, 19);
            })
            .catch(function () { $('mon-label').textContent = 'SIN CONEXIÓN'; $('mon-dot').classList.remove('online'); });
    }
    setInterval(refresh, 15000);

    function addEvent(evento, titulo, detalle, hora) {
        const feed = $('mon-feed');
        if (!feed) return;
        const empty = $('mon-empty');
        if (empty) empty.remove();
        const item = document.createElement('div');
        item.className = 'live-item is-new';
        item.innerHTML = '<span class="live-time"></span><span class="live-name"></span><span class="live-curso"></span><span class="badge badge-info"></span>';
        item.querySelector('.live-time').textContent = (hora || new Date().toTimeString().substring(0, 5));
        item.querySelector('.live-name').textContent = titulo || '';
        item.querySelector('.live-curso').textContent = evento;
        item.querySelector('.badge').textContent = detalle || '';
        feed.prepend(item);
        while (feed.children.length > 20) feed.removeChild(feed.lastChild);
    }

    if (typeof io === 'function') {
        const socket = io('<?= e($nodeUrl) ?>', {
            auth: { colegio_id: <?= (int) (Auth::colegioId() ?? 0) ?>, token: '<?= e($socketToken) ?>' },
            reconnectionAttempts: 10
        });
        socket.on('connect', function () { $('mon-label').textContent = 'EN VIVO'; $('mon-dot').classList.add('online'); });
        socket.on('disconnect', function () { $('mon-label').textContent = 'SIN CONEXIÓN'; $('mon-dot').classList.remove('online'); });
        socket.on('asistencia:nueva', function (p) {
            const d = p && p.data ? p.data : {};
            addEvent('asistencia:nueva', d.alumno || '', d.estado || '', d.hora || '');
        });
        socket.on('notificacion:whatsapp', function (p) {
            const d = p && p.data ? p.data : {};
            addEvent('notificacion:whatsapp', d.titulo || d.alumno || '', d.tipo || '', '');
            refresh();
        });
    }
})();
</script>
