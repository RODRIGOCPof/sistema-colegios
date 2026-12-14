<?php

declare(strict_types=1);

/**
 * Avisos por vencimiento (cron diario).
 *
 *   php core-php/bin/vencimientos.php --dry-run
 *   php core-php/bin/vencimientos.php --dias=7
 *   php core-php/bin/vencimientos.php --colegio=1 --force
 */

use App\Services\VencimientoService;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script solo puede ejecutarse por CLI.\n");
}

require __DIR__ . '/../config/config.php';

if (env('APP_INSTALLED', false) !== true) {
    exit("La aplicación aún no está instalada.\n");
}

$opts = getopt('', ['colegio:', 'dias:', 'dry-run', 'force']);
$dias = max(1, (int) ($opts['dias'] ?? 7));
$dryRun = array_key_exists('dry-run', $opts);
$force = array_key_exists('force', $opts);

if (isset($opts['colegio'])) {
    $colegios = [['id' => (int) $opts['colegio']]];
} else {
    $colegios = db()->query("SELECT id FROM colegios WHERE estado = 'activo' ORDER BY id")->fetchAll();
}

$totales = ['procesados' => 0, 'enviados' => 0, 'omitidos' => 0, 'fallidos' => 0];

foreach ($colegios as $colegio) {
    $cid = (int) $colegio['id'];
    if ($cid <= 0) {
        continue;
    }
    $r = VencimientoService::enviarAvisos($cid, $dias, $force, $dryRun);
    printf(
        "[%s] colegio=%d procesados=%d enviados=%d omitidos=%d fallidos=%d%s\n",
        date('Y-m-d H:i:s'), $cid, $r['procesados'], $r['enviados'], $r['omitidos'], $r['fallidos'],
        $dryRun ? ' (DRY-RUN)' : ''
    );
    foreach ($r['detalle'] as $d) {
        echo "   - {$d['alumno']}: {$d['motivo']}\n";
    }
    foreach (['procesados', 'enviados', 'omitidos', 'fallidos'] as $k) {
        $totales[$k] += $r[$k];
    }
}

printf(
    "TOTAL procesados=%d enviados=%d omitidos=%d fallidos=%d\n",
    $totales['procesados'], $totales['enviados'], $totales['omitidos'], $totales['fallidos']
);

exit($totales['fallidos'] > 0 ? 1 : 0);
