<?php
/** Selector de hijo reutilizable en el portal. Variables: $hijos, $alumnoId. */
?>
<?php if (!empty($hijos)): ?>
<section class="card-panel no-print">
    <div class="card-panel-body">
        <form class="filters" method="get" action="<?= e(url((string) ($_GET['r'] ?? 'portal'))) ?>">
            <label class="search-field">Alumno
                <select name="alumno_id" onchange="this.form.submit()">
                    <?php foreach ($hijos as $hijo): ?>
                        <option value="<?= e($hijo['id']) ?>" <?= (int) $alumnoId === (int) $hijo['id'] ? 'selected' : '' ?>>
                            <?= e($hijo['alumno']) ?> · <?= e($hijo['curso']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>
    </div>
</section>
<?php endif; ?>
