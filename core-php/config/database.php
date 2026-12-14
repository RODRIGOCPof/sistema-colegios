<?php

declare(strict_types=1);

/**
 * Conexión PDO singleton a MySQL/MariaDB.
 * Todas las consultas del sistema deben usar esta función (prepared statements).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = (string) env('DB_HOST', '127.0.0.1');
    $port = (string) env('DB_PORT', '3306');
    $name = (string) env('DB_NAME', 'sistema_escolar');
    $user = (string) env('DB_USER', 'root');
    $pass = (string) env('DB_PASS', '');

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
    } catch (PDOException $e) {
        throw new RuntimeException(
            'No se pudo conectar a la base de datos. Revisa core-php/config/.env o ejecuta el instalador. '
            . 'Detalle: ' . $e->getMessage(),
            500,
            $e
        );
    }

    return $pdo;
}
