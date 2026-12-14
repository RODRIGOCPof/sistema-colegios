<?php
/** @var string $rol @var array $roles @var array $modulos @var int $totalModulos
 *  @var array $asignados @var array $counts @var array $errors @var string|null $success */
$etiquetasRol = [
    'director'   => 'Director',
    'secretaria' => 'Secretaría',
    'tesoreria'  => 'Tesorería',
    'docente'    => 'Docente',
    'apoderado'  => 'Apoderado',
];
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Roles y Permisos</h1>
        <p class="page-subtitle">Define qué módulos ve y puede usar cada rol del sistema (Superadmin siempre tiene acceso completo)</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('usuarios')) ?>">← Usuarios</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<div class="tabs-bar" style="margin-bottom:18px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <?php foreach ($roles as $r): ?>
        <?php $activo = $r === $rol; ?>
        <a class="btn <?= $activo ? 'btn-primary-solid' : '' ?>" href="<?= e(url('roles', ['rol' => $r])) ?>">
            <?= e($etiquetasRol[$r] ?? ucfirst($r)) ?>
            <span class="badge <?= $activo ? 'badge-info' : 'badge-muted' ?>" style="margin-left:4px">
                <?= (int) ($counts[$r] ?? 0) ?>/<?= (int) $totalModulos ?>
            </span>
        </a>
    <?php endforeach; ?>
    <span class="info-chip" style="margin-left:auto">
        Superadmin · <strong><?= (int) $totalModulos ?>/<?= (int) $totalModulos ?></strong> (acceso total)
    </span>
</div>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Módulos para <?= e($etiquetasRol[$rol] ?? ucfirst($rol)) ?></h2>
            <p class="card-panel-sub">
                <span id="selected-count"><?= count($asignados) ?></span> de <?= (int) $totalModulos ?> módulos habilitados
            </p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-sm" id="btn-check-visible">Marcar visibles</button>
            <button type="button" class="btn btn-sm" id="btn-uncheck-visible">Desmarcar visibles</button>
        </div>
    </div>

    <div class="card-panel-body" style="padding-bottom:8px">
        <div class="filters">
            <label class="search-field">Filtrar módulos
                <input type="search" id="perm-search" placeholder="Nombre o descripción del módulo..." autocomplete="off">
            </label>
            <label style="flex-direction:row;align-items:center;gap:6px">
                <input type="checkbox" id="perm-only-active" style="width:auto;height:auto">
                Solo módulos implementados
            </label>
        </div>
    </div>

    <form method="post" action="<?= e(url('roles/save')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="rol" value="<?= e($rol) ?>">

        <div class="card-panel-body">
            <div class="perm-grid" id="perm-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(265px,1fr));gap:10px">
                <?php foreach ($modulos as $m): ?>
                    <?php
                    $checked = isset($asignados[(int) $m['id']]);
                    $implementado = ($m['ruta'] ?? '') !== '' && $m['ruta'] !== null;
                    ?>
                    <label class="perm-card"
                           data-name="<?= e(mb_strtolower($m['nombre'] . ' ' . ($m['descripcion'] ?? ''))) ?>"
                           data-impl="<?= $implementado ? '1' : '0' ?>"
                           style="display:flex;align-items:flex-start;gap:10px;padding:12px;border:1px solid var(--border);border-radius:12px;background:var(--input);cursor:pointer;transition:border-color .15s">
                        <input type="checkbox" class="perm-check" name="modulos[]" value="<?= (int) $m['id'] ?>"
                               style="width:16px;height:16px;margin-top:3px;flex:none"
                               <?= $checked ? 'checked' : '' ?>>
                        <span style="flex:1;min-width:0">
                            <span style="display:flex;align-items:center;justify-content:space-between;gap:6px">
                                <strong style="font-size:13px;color:var(--text)"><?= e($m['nombre']) ?></strong>
                                <span class="badge <?= $implementado ? 'badge-success' : 'badge-muted' ?>" style="font-size:10px">
                                    <?= $implementado ? 'Activo' : 'Pronto' ?>
                                </span>
                            </span>
                            <span style="display:block;font-size:11.5px;color:var(--muted);margin-top:3px;line-height:1.35">
                                <?= e($m['descripcion'] ?? '') ?>
                            </span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card-panel-body" style="border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px">
            <button class="btn btn-primary-solid" type="submit">Guardar permisos de <?= e($etiquetasRol[$rol] ?? ucfirst($rol)) ?></button>
        </div>
    </form>
</section>

<script>
(function () {
    const search = document.getElementById('perm-search');
    const onlyImpl = document.getElementById('perm-only-active');
    const cards = Array.from(document.querySelectorAll('.perm-card'));
    const countEl = document.getElementById('selected-count');

    function updateCount() {
        if (!countEl) return;
        countEl.textContent = String(document.querySelectorAll('.perm-check:checked').length);
    }

    function filterCards() {
        const term = (search?.value || '').trim().toLowerCase();
        const implOnly = !!onlyImpl?.checked;
        cards.forEach((card) => {
            const matchesTerm = (card.dataset.name || '').includes(term);
            const matchesImpl = !implOnly || card.dataset.impl === '1';
            card.style.display = matchesTerm && matchesImpl ? 'flex' : 'none';
        });
    }

    function setVisible(checked) {
        cards.forEach((card) => {
            if (card.style.display !== 'none') {
                const cb = card.querySelector('.perm-check');
                if (cb) cb.checked = checked;
            }
        });
        updateCount();
    }

    search?.addEventListener('input', filterCards);
    onlyImpl?.addEventListener('change', filterCards);
    document.getElementById('btn-check-visible')?.addEventListener('click', () => setVisible(true));
    document.getElementById('btn-uncheck-visible')?.addEventListener('click', () => setVisible(false));
    document.getElementById('perm-grid')?.addEventListener('change', updateCount);
})();
</script>
