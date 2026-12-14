<?php

declare(strict_types=1);

/**
 * Instalador web: crea la BD, importa schema.sql y escribe config/.env.
 * Se desactiva automáticamente cuando APP_INSTALLED=true.
 */
require __DIR__ . '/../config/config.php';

$error = '';
$manualEnv = '';

if (env('APP_INSTALLED', false) === true) {
    http_response_code(403);
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Instalador desactivado</title>'
        . '<link rel="stylesheet" href="' . e(asset('css/styles.css')) . '"></head>'
        . '<body class="auth-body"><div class="auth-shell"><section class="auth-card">'
        . '<h1 class="auth-title">Ya está instalado</h1>'
        . '<p class="auth-subtitle">El instalador se desactivó por seguridad.</p>'
        . '<a class="btn-primary" href="' . e(base_url('index.php?r=login')) . '">Ir al login</a>'
        . '</section></div></body></html>';
    exit;
}

/** Separa un script SQL en sentencias individuales (sin DELIMITER). */
function splitSql(string $sql): array
{
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    return array_values($statements);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dbHost   = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
    $dbPort   = trim((string) ($_POST['db_port'] ?? '3306'));
    $dbName   = trim((string) ($_POST['db_name'] ?? 'sistema_escolar'));
    $dbUser   = trim((string) ($_POST['db_user'] ?? 'root'));
    $dbPass   = (string) ($_POST['db_pass'] ?? '');
    $appName  = trim((string) ($_POST['app_name'] ?? 'Colegios'));
    $appUrl   = rtrim(trim((string) ($_POST['app_url'] ?? '')), '/');
    $colegio  = trim((string) ($_POST['colegio_nombre'] ?? 'Colegio Demo'));
    $subdominio = preg_replace('/[^a-z0-9-]/', '', mb_strtolower(trim((string) ($_POST['subdominio'] ?? 'demo'))));
    $adminNombres = trim((string) ($_POST['admin_nombres'] ?? 'Admin'));
    $adminApellidos = trim((string) ($_POST['admin_apellidos'] ?? 'Principal'));
    $adminEmail = mb_strtolower(trim((string) ($_POST['admin_email'] ?? 'admin@demo.local')));
    $adminPass  = (string) ($_POST['admin_pass'] ?? 'admin123');

    try {
        if (!verify_csrf()) {
            throw new RuntimeException('Token de seguridad inválido. Recarga la página.');
        }
        if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName)) {
            throw new RuntimeException('El nombre de la base de datos solo puede tener letras, números y guion bajo.');
        }
        if ($subdominio === '' || $colegio === '' || $adminEmail === '' || strlen($adminPass) < 6) {
            throw new RuntimeException('Completa los datos obligatorios (contraseña mínimo 6 caracteres).');
        }
        if ($appUrl === '') {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $appUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
                . rtrim(str_replace('/install.php', '', (string) ($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        }

        $pdo = new PDO(
            "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4",
            $dbUser,
            $dbPass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$dbName}`");

        $schema = file_get_contents(BASE_PATH . '/../database/schema.sql');
        if ($schema === false) {
            throw new RuntimeException('No se pudo leer database/schema.sql');
        }
        foreach (splitSql($schema) as $statement) {
            $pdo->exec($statement);
        }

        // Aplica todas las migraciones en orden para dejar la BD al día.
        $migrations = glob(BASE_PATH . '/../database/migrations/*.sql') ?: [];
        sort($migrations);
        foreach ($migrations as $migration) {
            $sql = file_get_contents($migration);
            if ($sql !== false) {
                foreach (splitSql($sql) as $statement) {
                    $pdo->exec($statement);
                }
            }
        }

        // Personaliza el colegio y el administrador sembrados.
        $pdo->prepare('UPDATE colegios SET nombre = :n, subdominio = :s WHERE id = 1')
            ->execute([':n' => $colegio, ':s' => $subdominio]);
        $pdo->prepare(
            'UPDATE usuarios SET nombres = :n, apellidos = :a, email = :e, password_hash = :p WHERE id = 1'
        )->execute([
            ':n' => $adminNombres,
            ':a' => $adminApellidos,
            ':e' => $adminEmail,
            ':p' => password_hash($adminPass, PASSWORD_DEFAULT),
        ]);

        $envContent = implode("\n", [
            '# Generado por install.php',
            'APP_NAME="' . str_replace('"', '', $appName) . '"',
            'APP_URL="' . $appUrl . '"',
            'APP_ENV="local"',
            'APP_DEBUG="true"',
            'APP_TIMEZONE="America/Lima"',
            'APP_SECURE_COOKIES="false"',
            'DEFAULT_SUBDOMINIO="' . $subdominio . '"',
            '',
            'DB_HOST="' . $dbHost . '"',
            'DB_PORT="' . $dbPort . '"',
            'DB_NAME="' . $dbName . '"',
            'DB_USER="' . str_replace('"', '', $dbUser) . '"',
            'DB_PASS="' . str_replace('"', '', $dbPass) . '"',
            '',
            'APP_INSTALLED="true"',
            '',
            '# Fase 3 — copiar INTERNAL_TOKEN a realtime-node/.env',
            'INTERNAL_TOKEN="' . bin2hex(random_bytes(32)) . '"',
            'NODE_INTERNAL_URL="http://127.0.0.1:3001"',
            'NODE_PUBLIC_URL="http://127.0.0.1:3001"',
            'WHATSAPP_WEBHOOK_URL=""',
            '',
        ]);

        $envPath = BASE_PATH . '/config/.env';
        if (@file_put_contents($envPath, $envContent, LOCK_EX) === false) {
            $manualEnv = $envContent;
        } else {
            Session::flash('success', 'Instalación completada. Bienvenido al sistema.');
            header('Location: index.php?r=login', true, 302);
            exit;
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$fields = [
    'db_host'        => $_POST['db_host'] ?? '127.0.0.1',
    'db_port'        => $_POST['db_port'] ?? '3306',
    'db_name'        => $_POST['db_name'] ?? 'sistema_escolar',
    'db_user'        => $_POST['db_user'] ?? 'root',
    'app_name'       => $_POST['app_name'] ?? 'Colegios',
    'app_url'        => $_POST['app_url'] ?? '',
    'colegio_nombre' => $_POST['colegio_nombre'] ?? 'Colegio Demo',
    'subdominio'     => $_POST['subdominio'] ?? 'demo',
    'admin_nombres'  => $_POST['admin_nombres'] ?? 'Admin',
    'admin_apellidos'=> $_POST['admin_apellidos'] ?? 'Principal',
    'admin_email'    => $_POST['admin_email'] ?? 'admin@demo.local',
];
?>
<!doctype html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalación · <?= e(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(asset('css/styles.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-shell auth-shell-wide">
    <div class="auth-brand">
        <span class="brand-mark">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
        </span>
        <span class="brand-word">Instalador</span>
    </div>

    <section class="auth-card">
        <h1 class="auth-title">Configura tu sistema</h1>
        <p class="auth-subtitle">Crea la base de datos, importa el esquema y genera el usuario administrador.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <?php if ($manualEnv !== ''): ?>
            <div class="alert alert-error" role="alert">
                No se pudo escribir <code>core-php/config/.env</code>. Copia este contenido manualmente:
            </div>
            <textarea class="env-box" rows="12" readonly><?= e($manualEnv) ?></textarea>
        <?php endif; ?>

        <form method="post" class="install-form" autocomplete="off">
            <?= csrf_field() ?>
            <h2 class="form-section">Base de datos</h2>
            <div class="form-grid">
                <label>Host<input name="db_host" value="<?= e($fields['db_host']) ?>" required></label>
                <label>Puerto<input name="db_port" value="<?= e($fields['db_port']) ?>" required></label>
                <label>Base de datos<input name="db_name" value="<?= e($fields['db_name']) ?>" required></label>
                <label>Usuario<input name="db_user" value="<?= e($fields['db_user']) ?>" required></label>
                <label class="span-2">Contraseña<input name="db_pass" type="password" value="<?= e($_POST['db_pass'] ?? '') ?>"></label>
            </div>

            <h2 class="form-section">Aplicación</h2>
            <div class="form-grid">
                <label>Nombre del sistema<input name="app_name" value="<?= e($fields['app_name']) ?>" required></label>
                <label>URL base<input name="app_url" value="<?= e($fields['app_url']) ?>" placeholder="http://localhost/.../core-php/public"></label>
                <label>Colegio<input name="colegio_nombre" value="<?= e($fields['colegio_nombre']) ?>" required></label>
                <label>Subdominio<input name="subdominio" value="<?= e($fields['subdominio']) ?>" required></label>
            </div>

            <h2 class="form-section">Administrador</h2>
            <div class="form-grid">
                <label>Nombres<input name="admin_nombres" value="<?= e($fields['admin_nombres']) ?>" required></label>
                <label>Apellidos<input name="admin_apellidos" value="<?= e($fields['admin_apellidos']) ?>" required></label>
                <label class="span-2">Correo<input name="admin_email" type="email" value="<?= e($fields['admin_email']) ?>" required></label>
                <label class="span-2">Contraseña<input name="admin_pass" type="password" value="admin123" required minlength="6"></label>
            </div>

            <button type="submit" class="btn-primary">Instalar sistema</button>
        </form>
    </section>
</div>
</body>
</html>
