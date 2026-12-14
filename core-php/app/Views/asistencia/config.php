<?php
/** @var array $config @var string $token @var string $nodeUrl @var array $errors @var string|null $success */
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Configuración de Asistencia</h1>
        <p class="page-subtitle">Puntualidad, notificaciones y credenciales del lector QR</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('asistencia/porteria')) ?>">← Portería</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Reglas de marcación</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('asistencia/config')) ?>">
            <?= csrf_field() ?>
            <label>Hora límite<input type="time" name="hora_limite" value="<?= e(substr((string) $config['hora_limite'], 0, 5)) ?>" required></label>
            <label>Tolerancia (min)<input type="number" name="tolerancia_minutos" min="0" max="120" value="<?= (int) $config['tolerancia_minutos'] ?>" required></label>
            <label style="flex-direction:row;align-items:center;gap:6px">
                <input type="checkbox" name="notificar" value="1" style="width:auto;height:auto" <?= (bool) $config['notificar'] ? 'checked' : '' ?>>
                Notificar al apoderado
            </label>
            <button class="btn btn-primary-solid" type="submit">Guardar</button>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Credencial del lector QR</h2></div>
    <div class="card-panel-body">
        <p class="card-panel-sub" style="margin-top:0">
            Cada lector firma sus peticiones con HMAC-SHA256 usando este token. No lo compartas en el navegador.
        </p>
        <div class="detail-grid">
            <div class="detail-item">
                <span>API Token (colegio)</span>
                <strong class="token-box" id="api-token"><?= e($token) ?></strong>
            </div>
            <div class="detail-item">
                <span>Endpoint del lector</span>
                <strong><?= e(base_url('index.php?r=api/asistencia/registrar')) ?></strong>
            </div>
            <div class="detail-item">
                <span>Microservicio Node</span>
                <strong><?= e($nodeUrl) ?></strong>
            </div>
        </div>
        <button class="btn btn-sm" type="button" style="margin-top:14px"
                onclick="navigator.clipboard?.writeText(document.getElementById('api-token').textContent); showToast('Token copiado');">
            Copiar token
        </button>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Cómo firmar una petición</h2></div>
    <div class="card-panel-body">
        <pre class="code-block">POST <?= e(base_url('index.php?r=api/asistencia/registrar')) ?>
Content-Type: application/json
X-Api-Token: &lt;token&gt;
X-Timestamp: &lt;unix time&gt;
X-Signature: hex( HMAC_SHA256("&lt;timestamp&gt;." + body, token) )

{"codigo":"AL-XXXXXXXXXX"}</pre>
        <p class="card-panel-sub">El timestamp solo es válido durante 60 segundos (protección anti-replay).</p>
    </div>
</section>
