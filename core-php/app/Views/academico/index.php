<?php
/** @var string $tab @var array $periodos @var array $niveles @var array $grados
 *  @var int $periodoId @var array $errors */
$editId = (int) ($_GET['edit'] ?? 0);
$gradoEditar = null;
foreach ($grados as $g) {
    if ((int) $g['id'] === $editId) {
        $gradoEditar = $g;
        break;
    }
}
?>
<section class="page-head">
    <div>
        <h1 class="page-title">Estructura académica</h1>
        <p class="page-subtitle">Periodos, niveles, grados y secciones del colegio</p>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/partials/alerts.php'; ?>

<nav class="tabs">
    <?php foreach (['periodos' => 'Periodos escolares', 'niveles' => 'Niveles', 'grados' => 'Grados y secciones'] as $clave => $etiqueta): ?>
        <a class="tab <?= $tab === $clave ? 'active' : '' ?>"
           href="<?= e(url('academico', ['tab' => $clave, 'periodo_id' => $periodoId])) ?>"><?= e($etiqueta) ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'periodos'): ?>
<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Nuevo periodo</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('academico/store')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="entity" value="periodo">
            <label>Año<input type="number" name="anio" value="<?= e(date('Y')) ?>" required></label>
            <label class="search-field">Nombre<input name="nombre" placeholder="Año Lectivo <?= e(date('Y')) ?>" required></label>
            <label style="flex-direction:row;align-items:center;gap:6px">
                <input type="checkbox" name="activo" value="1" style="width:auto;height:auto"> Activo
            </label>
            <button class="btn btn-primary-solid" type="submit">Crear periodo</button>
        </form>
    </div>
</section>
<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Periodos registrados</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Año</th><th>Nombre</th><th>Estado</th><th class="num">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($periodos as $periodo): ?>
                <tr>
                    <td class="cell-main"><?= e($periodo['anio']) ?></td>
                    <td><?= e($periodo['nombre']) ?></td>
                    <td><span class="badge <?= (bool) $periodo['activo'] ? 'badge-success' : 'badge-muted' ?>"><?= (bool) $periodo['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                    <td class="num">
                        <?php if (!(bool) $periodo['activo']): ?>
                        <form method="post" action="<?= e(url('academico/activar')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= e($periodo['id']) ?>">
                            <button class="btn btn-sm" type="submit">Activar</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'niveles'): ?>
<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Nuevo nivel</h2></div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('academico/store')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="entity" value="nivel">
            <label class="search-field">Nombre<input name="nombre" placeholder="Ej: Secundaria" required></label>
            <button class="btn btn-primary-solid" type="submit">Crear nivel</button>
        </form>
    </div>
</section>
<section class="card-panel">
    <div class="card-panel-head"><h2 class="card-panel-title">Niveles registrados</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>ID</th><th>Nombre</th><th class="num">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($niveles as $nivel): ?>
                <tr>
                    <td class="cell-mono">#<?= e($nivel['id']) ?></td>
                    <td class="cell-main"><?= e($nivel['nombre']) ?></td>
                    <td class="num">
                        <form method="post" action="<?= e(url('academico/delete')) ?>" onsubmit="return confirm('¿Eliminar este nivel?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="entity" value="nivel">
                            <input type="hidden" name="id" value="<?= e($nivel['id']) ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'grados'): ?>
<section class="card-panel">
    <div class="card-panel-head">
        <h2 class="card-panel-title"><?= $gradoEditar ? 'Editar grado/sección' : 'Nuevo grado/sección' ?></h2>
        <?php if ($gradoEditar): ?>
            <a class="btn btn-sm" href="<?= e(url('academico', ['tab' => 'grados', 'periodo_id' => $periodoId])) ?>">Cancelar edición</a>
        <?php endif; ?>
    </div>
    <div class="card-panel-body">
        <form class="filters" method="post" action="<?= e(url('academico/store')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="entity" value="grado">
            <input type="hidden" name="id" value="<?= e($gradoEditar['id'] ?? 0) ?>">
            <label>Periodo
                <select name="periodo_id" required>
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>" <?= (int) $periodoId === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Nivel
                <select name="nivel_id" required>
                    <?php foreach ($niveles as $nivel): ?>
                        <option value="<?= e($nivel['id']) ?>" <?= $gradoEditar && (int) $gradoEditar['nivel_id'] === (int) $nivel['id'] ? 'selected' : '' ?>>
                            <?= e($nivel['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Grado<input name="grado" value="<?= e($gradoEditar['grado'] ?? '') ?>" placeholder="1ro" required></label>
            <label>Sección<input name="seccion" value="<?= e($gradoEditar['seccion'] ?? '') ?>" placeholder="A" required></label>
            <label>Vacantes<input type="number" name="vacantes" value="<?= e($gradoEditar['vacantes'] ?? 30) ?>" required></label>
            <button class="btn btn-primary-solid" type="submit"><?= $gradoEditar ? 'Guardar cambios' : 'Crear sección' ?></button>
        </form>
    </div>
</section>
<section class="card-panel">
    <div class="card-panel-head">
        <h2 class="card-panel-title">Secciones del periodo</h2>
        <form class="filters" method="get" action="<?= e(base_url('index.php')) ?>">
            <input type="hidden" name="r" value="academico">
            <input type="hidden" name="tab" value="grados">
            <label>Periodo
                <select name="periodo_id" onchange="this.form.submit()">
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= e($periodo['id']) ?>" <?= (int) $periodoId === (int) $periodo['id'] ? 'selected' : '' ?>>
                            <?= e($periodo['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Nivel</th><th>Grado</th><th>Sección</th><th class="num">Matriculados</th><th class="num">Vacantes</th><th class="num">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($grados as $grado): ?>
                <tr>
                    <td><?= e($grado['nivel']) ?></td>
                    <td class="cell-main"><?= e($grado['grado']) ?></td>
                    <td><?= e($grado['seccion']) ?></td>
                    <td class="num"><?= (int) $grado['matriculados'] ?></td>
                    <td class="num"><?= (int) $grado['vacantes'] ?></td>
                    <td class="num">
                        <div class="actions">
                            <a class="btn btn-sm" href="<?= e(url('academico', ['tab' => 'grados', 'periodo_id' => $periodoId, 'edit' => $grado['id']])) ?>">Editar</a>
                            <form method="post" action="<?= e(url('academico/delete')) ?>" onsubmit="return confirm('¿Eliminar esta sección?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="entity" value="grado">
                                <input type="hidden" name="id" value="<?= e($grado['id']) ?>">
                                <input type="hidden" name="periodo_id" value="<?= e($periodoId) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
