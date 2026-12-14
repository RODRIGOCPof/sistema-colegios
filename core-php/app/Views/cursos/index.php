<?php
/** @var array $cursos @var array $niveles @var int $nivelId @var string $q @var array $errors */
$editId = (int) ($_GET['edit'] ?? old('id', '0'));
$editar = null;
foreach ($cursos as $c) {
    if ((int) $c['id'] === $editId) {
        $editar = $c;
        break;
    }
}
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Cursos</h1>
        <p class="page-subtitle">Catálogo de asignaturas por nivel académico</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="<?= e(url('docentes')) ?>">Docentes</a>
        <a class="btn btn-primary-solid" href="<?= e(url('cursos/asignacion')) ?>">Asignación a secciones →</a>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title"><?= $editar ? 'Editar curso' : 'Nuevo curso' ?></h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('cursos/store')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($editar['id'] ?? 0) ?>">
            <label>Código
                <input name="codigo" value="<?= old('codigo', (string) ($editar['codigo'] ?? '')) ?>" placeholder="MAT-101" style="width:110px">
            </label>
            <label class="search-field">Nombre *
                <input name="nombre" required value="<?= old('nombre', (string) ($editar['nombre'] ?? '')) ?>" placeholder="Matemática">
            </label>
            <label>Área curricular
                <input name="area" value="<?= old('area', (string) ($editar['area'] ?? '')) ?>" placeholder="Ciencias">
            </label>
            <label>Nivel
                <select name="nivel_id">
                    <?php $nid = (int) old('nivel_id', (string) ($editar['nivel_id'] ?? '0')); ?>
                    <option value="0">Todos los niveles</option>
                    <?php foreach ($niveles as $n): ?>
                        <option value="<?= e($n['id']) ?>" <?= $nid === (int) $n['id'] ? 'selected' : '' ?>>
                            <?= e($n['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label style="flex-direction:row;align-items:center;gap:6px">
                <input type="checkbox" name="activo" value="1" style="width:auto;height:auto"
                    <?= $editar === null || (bool) $editar['activo'] ? 'checked' : '' ?>> Activo
            </label>
            <button class="btn btn-primary-solid" type="submit"><?= $editar ? 'Guardar' : 'Crear curso' ?></button>
            <?php if ($editar): ?>
                <a class="btn" href="<?= e(url('cursos')) ?>">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>
</section>

<section class="card-panel">
    <div class="card-panel-head">
        <div>
            <h2 class="card-panel-title">Catálogo</h2>
            <p class="card-panel-sub"><?= count($cursos) ?> curso<?= count($cursos) === 1 ? '' : 's' ?></p>
        </div>
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="cursos">
            <label>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar curso o código">
            </label>
            <label>
                <select name="nivel_id" onchange="this.form.submit()">
                    <option value="0">Todos los niveles</option>
                    <?php foreach ($niveles as $n): ?>
                        <option value="<?= e($n['id']) ?>" <?= $nivelId === (int) $n['id'] ? 'selected' : '' ?>>
                            <?= e($n['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn" type="submit">Filtrar</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Código</th><th>Curso</th><th>Área</th><th>Nivel</th><th class="num">Secciones</th><th>Estado</th><th class="num">Acciones</th></tr>
            </thead>
            <tbody>
            <?php foreach ($cursos as $c): ?>
                <tr>
                    <td class="cell-mono"><?= e($c['codigo'] ?: '—') ?></td>
                    <td class="cell-main"><?= e($c['nombre']) ?></td>
                    <td><?= e($c['area'] ?: '—') ?></td>
                    <td><?= e($c['nivel'] ?: 'General') ?></td>
                    <td class="num"><?= (int) $c['num_asignaciones'] ?></td>
                    <td><span class="badge <?= (bool) $c['activo'] ? 'badge-success' : 'badge-muted' ?>"><?= (bool) $c['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                    <td class="num">
                        <div class="actions">
                            <a class="btn btn-sm" href="<?= e(url('cursos', ['edit' => $c['id'], 'nivel_id' => $nivelId, 'q' => $q])) ?>">Editar</a>
                            <form method="post" action="<?= e(url('cursos/delete')) ?>" onsubmit="return confirm('¿Eliminar este curso?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($cursos === []): ?>
                <tr><td colspan="7" class="empty-state">No hay cursos registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
