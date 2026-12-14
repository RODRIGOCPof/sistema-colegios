<?php

declare(strict_types=1);

namespace App\Models;

/** Fondos de caja chica y sus movimientos. */
final class CajaChica
{
    private static function select(): string
    {
        return 'SELECT cc.*,
                       COALESCE(SUM(CASE WHEN m.tipo = "ingreso" THEN m.monto ELSE 0 END), 0) AS ingresos,
                       COALESCE(SUM(CASE WHEN m.tipo = "egreso" THEN m.monto ELSE 0 END), 0) AS egresos,
                       cc.fondo_inicial + COALESCE(SUM(CASE WHEN m.tipo = "ingreso" THEN m.monto ELSE -m.monto END), 0) AS saldo
                FROM cajas_chicas cc
                LEFT JOIN caja_chica_movimientos m
                       ON m.caja_chica_id = cc.id AND m.colegio_id = cc.colegio_id';
    }

    public static function all(int $cid): array
    {
        $stmt = db()->prepare(
            self::select() . ' WHERE cc.colegio_id = :cid
             GROUP BY cc.id, cc.colegio_id, cc.nombre, cc.responsable, cc.fondo_inicial,
                      cc.activo, cc.creado_en
             ORDER BY cc.activo DESC, cc.nombre'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(
            self::select() . ' WHERE cc.id = :id AND cc.colegio_id = :cid
             GROUP BY cc.id, cc.colegio_id, cc.nombre, cc.responsable, cc.fondo_inicial,
                      cc.activo, cc.creado_en
             LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    /** Crea la caja general si el colegio aún no tiene ninguna. */
    public static function ensureDefault(int $cid): int
    {
        $stmt = db()->prepare(
            'SELECT id FROM cajas_chicas WHERE colegio_id = :cid AND nombre = "Caja Chica General" LIMIT 1'
        );
        $stmt->execute([':cid' => $cid]);
        $id = (int) $stmt->fetchColumn();
        if ($id > 0) {
            return $id;
        }

        try {
            return self::create($cid, 'Caja Chica General', null, 0.0);
        } catch (\PDOException $e) {
            $stmt->execute([':cid' => $cid]);
            return (int) $stmt->fetchColumn();
        }
    }

    public static function create(int $cid, string $nombre, ?string $responsable, float $fondoInicial): int
    {
        $stmt = db()->prepare(
            'INSERT INTO cajas_chicas (colegio_id, nombre, responsable, fondo_inicial)
             VALUES (:cid, :nombre, :responsable, :fondo)'
        );
        $stmt->execute([
            ':cid' => $cid,
            ':nombre' => $nombre,
            ':responsable' => $responsable !== '' ? $responsable : null,
            ':fondo' => round(max(0, $fondoInicial), 2),
        ]);
        return (int) db()->lastInsertId();
    }

    public static function movimientos(int $cid, int $cajaId, int $limit = 100): array
    {
        $stmt = db()->prepare(
            'SELECT m.*, CONCAT(u.nombres, " ", u.apellidos) AS usuario
             FROM caja_chica_movimientos m
             INNER JOIN usuarios u ON u.id = m.usuario_id
             WHERE m.colegio_id = :cid AND m.caja_chica_id = :caja
             ORDER BY m.fecha DESC, m.id DESC LIMIT :lim'
        );
        $stmt->bindValue(':cid', $cid, \PDO::PARAM_INT);
        $stmt->bindValue(':caja', $cajaId, \PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function registrarMovimiento(
        int $cid,
        int $cajaId,
        int $usuarioId,
        string $tipo,
        float $monto,
        string $descripcion,
        string $fecha,
        ?int $gastoId = null
    ): int {
        $stmt = db()->prepare(
            'INSERT INTO caja_chica_movimientos
             (colegio_id, caja_chica_id, usuario_id, gasto_id, tipo, monto, descripcion, fecha)
             VALUES (:cid, :caja, :usuario, :gasto, :tipo, :monto, :descripcion, :fecha)'
        );
        $stmt->execute([
            ':cid' => $cid,
            ':caja' => $cajaId,
            ':usuario' => $usuarioId,
            ':gasto' => $gastoId,
            ':tipo' => $tipo,
            ':monto' => round($monto, 2),
            ':descripcion' => $descripcion,
            ':fecha' => $fecha,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function nombreExiste(int $cid, string $nombre): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM cajas_chicas WHERE colegio_id = :cid AND nombre = :nombre LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':nombre' => $nombre]);
        return (bool) $stmt->fetchColumn();
    }

    public static function setActivo(int $cid, int $id, bool $activo): bool
    {
        $stmt = db()->prepare(
            'UPDATE cajas_chicas SET activo = :activo WHERE id = :id AND colegio_id = :cid'
        );
        $stmt->execute([
            ':activo' => $activo ? 1 : 0,
            ':id'     => $id,
            ':cid'    => $cid,
        ]);
        return $stmt->rowCount() > 0;
    }

    /** Movimiento de egreso vinculado a un gasto (para revertirlo al anular). */
    public static function egresoDeGasto(int $cid, int $gastoId): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM caja_chica_movimientos
             WHERE colegio_id = :cid AND gasto_id = :gasto AND tipo = "egreso"
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':gasto' => $gastoId]);
        return $stmt->fetch() ?: null;
    }

    /** Bloquea la caja y devuelve su saldo disponible. */
    public static function saldoBloqueado(int $cid, int $id): float
    {
        $stmt = db()->prepare('SELECT id, activo FROM cajas_chicas WHERE id = :id AND colegio_id = :cid FOR UPDATE');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        $caja = $stmt->fetch();
        if (!$caja) {
            throw new \RuntimeException('Caja chica no encontrada.');
        }
        if (!(bool) $caja['activo']) {
            throw new \RuntimeException('La caja chica está inactiva.');
        }

        $stmt = db()->prepare(
            'SELECT saldo FROM (
                SELECT cc.fondo_inicial + COALESCE(SUM(CASE WHEN m.tipo = "ingreso" THEN m.monto ELSE -m.monto END), 0) AS saldo
                FROM cajas_chicas cc
                LEFT JOIN caja_chica_movimientos m
                       ON m.caja_chica_id = cc.id AND m.colegio_id = cc.colegio_id
                WHERE cc.id = :id AND cc.colegio_id = :cid
                GROUP BY cc.id, cc.fondo_inicial
             ) t'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return (float) $stmt->fetchColumn();
    }

    /** @return array{fondo:float,ingresos:float,egresos:float,saldo:float} */
    public static function resumen(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT
                (SELECT COALESCE(SUM(fondo_inicial), 0) FROM cajas_chicas WHERE colegio_id = :cid1) AS fondo,
                (SELECT COALESCE(SUM(monto), 0) FROM caja_chica_movimientos WHERE colegio_id = :cid2 AND tipo = "ingreso") AS ingresos,
                (SELECT COALESCE(SUM(monto), 0) FROM caja_chica_movimientos WHERE colegio_id = :cid3 AND tipo = "egreso") AS egresos'
        );
        $stmt->execute([':cid1' => $cid, ':cid2' => $cid, ':cid3' => $cid]);
        $r = $stmt->fetch() ?: ['fondo' => 0, 'ingresos' => 0, 'egresos' => 0];
        $fondo = (float) $r['fondo'];
        $ingresos = (float) $r['ingresos'];
        $egresos = (float) $r['egresos'];
        return [
            'fondo' => round($fondo, 2),
            'ingresos' => round($ingresos, 2),
            'egresos' => round($egresos, 2),
            'saldo' => round($fondo + $ingresos - $egresos, 2),
        ];
    }
}
