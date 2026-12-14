<?php
use App\Core\Auth;

/** @var string $nodeUrl @var string $socketToken @var array $recientes @var array $config
 *  @var string|null $error @var array $errors @var string|null $success */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Control de Ingreso</h1>
        <p class="page-subtitle">Lectura QR en vivo · ventana de puntualidad <?= e(substr((string) $config['hora_limite'], 0, 5)) ?> + <?= (int) $config['tolerancia_minutos'] ?> min</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('asistencia/carnets')) ?>">Carnéts QR</a>
        <a class="btn" href="<?= e(url('asistencia/config')) ?>">Configuración</a>
        <a class="btn btn-primary-solid" href="<?= e(url('asistencia')) ?>">Ver reportes →</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>
<?php if ($error): ?>
    <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
<?php endif; ?>

<div class="porteria-grid">
    <section class="card-panel">
        <div class="card-panel-head"><h2 class="card-panel-title">Escáner de carné</h2></div>
        <div class="card-panel-body">
            <form method="post" action="<?= e(url('asistencia/escanear')) ?>" autocomplete="off" id="scan-form">
                <?= csrf_field() ?>
                <label class="field-label" for="codigo">Código del carné</label>
                <input id="codigo" name="codigo" class="scanner-input" required autofocus
                       placeholder="AL-XXXXXXXXXX" spellcheck="false"
                       value="<?= old('codigo', '') ?>">
                <div class="scanner-help">Acerca el QR o escriba el código y pulse Enter.</div>
                <?= field_error('codigo', $errors) ?>
                <button class="btn btn-primary-solid" type="submit" style="width:100%;margin-top:16px">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/>
                    </svg>
                    Registrar ingreso
                </button>
            </form>
        </div>
    </section>

    <section class="card-panel">
        <div class="card-panel-head">
            <h2 class="card-panel-title">En vivo</h2>
            <span class="connection-badge" id="connection-badge">
                <span class="connection-dot" id="connection-dot"></span>
                <span id="connection-label">Conectando…</span>
            </span>
        </div>
        <div class="card-panel-body">
            <div class="live-feed" id="live-feed">
                <?php foreach ($recientes as $registro): ?>
                    <div class="live-item" data-id="<?= (int) $registro['id'] ?>">
                        <span class="live-time"><?= e(substr((string) $registro['hora_ingreso'], 0, 5)) ?></span>
                        <span class="live-name"><?= e($registro['alumno']) ?></span>
                        <span class="live-curso"><?= e($registro['curso']) ?></span>
                        <span class="badge <?= $registro['estado'] === 'puntual' ? 'badge-success' : ($registro['estado'] === 'tardanza' ? 'badge-warning' : 'badge-info') ?>">
                            <?= e(ucfirst($registro['estado'])) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
                <?php if ($recientes === []): ?>
                    <p class="empty-state" id="feed-empty">Esperando el primer ingreso del día…</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<script src="<?= e($nodeUrl) ?>/socket.io/socket.io.js"></script>
<script>
(function () {
    const badge = document.getElementById('connection-label');
    const dot = document.getElementById('connection-dot');
    const feed = document.getElementById('live-feed');
    const empty = document.getElementById('feed-empty');
    const form = document.getElementById('scan-form');
    const input = document.getElementById('codigo');

    function beep() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain); gain.connect(ctx.destination);
            osc.frequency.value = 880; osc.type = 'sine';
            gain.gain.setValueAtTime(0.12, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.18);
            osc.start(); osc.stop(ctx.currentTime + 0.18);
        } catch (e) { /* audio opcional */ }
    }

    function setStatus(online) {
        badge.textContent = online ? 'EN VIVO' : 'Sin conexión';
        dot.classList.toggle('online', online);
    }

    function addItem(d) {
        if (!feed || !d) return;
        if (empty) empty.remove();
        const exists = feed.querySelector('[data-id="' + d.id + '"]');
        if (exists) return;
        const item = document.createElement('div');
        item.className = 'live-item is-new';
        item.dataset.id = d.id;
        const clase = d.estado === 'puntual' ? 'badge-success' : (d.estado === 'tardanza' ? 'badge-warning' : 'badge-info');
        item.innerHTML = '<span class="live-time">' + (d.hora || '').substring(0, 5) + '</span>' +
            '<span class="live-name"></span>' +
            '<span class="live-curso"></span>' +
            '<span class="badge ' + clase + '"></span>';
        item.querySelector('.live-name').textContent = d.alumno || '';
        item.querySelector('.live-curso').textContent = d.curso || '';
        item.querySelector('.badge').textContent = d.estado || '';
        feed.prepend(item);
        beep();
    }

    if (typeof io === 'function') {
        const socket = io('<?= e($nodeUrl) ?>', {
            auth: { colegio_id: <?= (int) (Auth::colegioId() ?? 0) ?>, token: '<?= e($socketToken) ?>' },
            reconnectionAttempts: 10,
            timeout: 4000
        });
        socket.on('connect', function () { setStatus(true); });
        socket.on('disconnect', function () { setStatus(false); });
        socket.on('connect_error', function () { setStatus(false); });
        socket.on('asistencia:nueva', function (payload) { addItem(payload && payload.data ? payload.data : payload); });
        socket.on('notificacion', function (d) { showToast('Aviso enviado: ' + (d.alumno || '')); });
    } else {
        setStatus(false);
    }

    form?.addEventListener('submit', function () { setTimeout(function () { input?.focus(); }, 100); });
})();
</script>
