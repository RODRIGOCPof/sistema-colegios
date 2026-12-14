<?php

declare(strict_types=1);

namespace App\Models;

/** Presupuestos aprobados por periodo y ejecución real de gastos por partida. */
final class Presupuesto
{
    public const ESTADOS = [
        'borrador' => 'Borrador',
        'aprobado' => 'Aprobado',
        'cerrado'  => 'Cerrado',
    ];

    public static function all(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT p.*, pe.nombre AS periodo,
                    CONCAT(u.nombres, " ", u.apellidos) AS aprobado_por_nombre,
                    (SELECT COUNT(*) FROM presupuesto_partidas pp
                     WHERE pp.presupuesto_id = p.id) AS partidas
             FROM presupuestos p
             INNER JOIN periodos_escolares pe ON pe.id = p.periodo_id
             LEFT JOIN usuarios u ON u.id = p.aprobado_por
             WHERE p.colegio_id = :cid
             ORDER BY pe.anio DESC, p.id DESC'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT p.*, pe.nombre AS periodo
             FROM presupuestos p
             INNER JOIN periodos_escolares pe ON pe.id = p.periodo_id
             WHERE p.id = :id AND p.colegio_id = :cid LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function findForUpdate(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM presupuestos WHERE id = :id AND colegio_id = :cid FOR UPDATE'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    /** Partidas con lo ejecutado en gastos registrados del mismo periodo. */
    public static function partidas(int $cid, int $presupuestoId): array
    {
        $stmt = db()->prepare(
            'SELECT pp.*,
                    COALESCE((
                        SELECT SUM(g.monto) FROM gastos g
                        WHERE g.colegio_id = pp.colegio_id
                          AND g.periodo_id = p.periodo_id
                          AND g.categoria = pp.categoria
                          AND g.estado = "registrado"
                    ), 0) AS ejecutado
             FROM presupuesto_partidas pp
             INNER JOIN presupuestos p ON p.id = pp.presupuesto_id AND p.colegio_id = pp.colegio_id
             WHERE pp.colegio_id = :cid AND pp.presupuesto_id = :pid
             ORDER BY pp.categoria'
        );
        $stmt->execute([':cid' => $cid, ':pid' => $presupuestoId]);
        $partidas = [];
        foreach ($stmt->fetchAll() as $row) {
            $aprobado = round((float) $row['monto_aprobado'], 2);
            $ejecutado = round((float) $row['ejecutado'], 2);
            $row['ejecutado'] = $ejecutado;
            $row['disponible'] = round($aprobado - $ejecutado, 2);
            $row['avance'] = $aprobado > 0 ? (int) round($ejecutado / $aprobado * 100) : 0;
            $row['excedida'] = $ejecutado > $aprobado + 0.001;
            $partidas[] = $row;
        }
        return $partidas;
    }

    /** @return array{partidas:int,aprobado:float,ejecutado:float,disponible:float,avance:int,excedidas:int} */
    public static function resumen(int $cid, int $presupuestoId): array
    {
        $partidas = self::partidas($cid, $presupuestoId);
        $aprobado = 0.0;
        $ejecutado = 0.0;
        $excedidas = 0;
        foreach ($partidas as $p) {
            $aprobado += (float) $p['monto_aprobado'];
            $ejecutado += (float) $p['ejecutado'];
            if ($p['excedida']) {
                $excedidas++;
            }
        }

        return [
            'partidas'   => count($partidas),
            'aprobado'   => round($aprobado, 2),
            'ejecutado'  => round($ejecutado, 2),
            'disponible' => round($aprobado - $ejecutado, 2),
            'avance'     => $aprobado > 0 ? (int) round($ejecutado / $aprobado * 100) : 0,
            'excedidas'  => $excedidas,
        ];
    }

    public static function create(int $cid, int $periodoId, string $nombre, string $descripcion): int
    {
        $stmt = db()->prepare(
            'INSERT INTO presupuestos (colegio_id, periodo_id, nombre, descripcion)
             VALUES (:cid, :periodo, :nombre, :descripcion)'
        );
        $stmt->execute([
            ':cid'         => $cid,
            ':periodo'     => $periodoId,
            ':nombre'      => $nombre,
            ':descripcion' => $descripcion !== '' ? $descripcion : null,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function nombreExiste(int $cid, int $periodoId, string $nombre): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM presupuestos
             WHERE colegio_id = :cid AND periodo_id = :periodo AND nombre = :nombre LIMIT 1'
        );
        $stmt->execute([
            ':cid'     => $cid,
            ':periodo' => $periodoId,
            ':nombre'  => $nombre,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    public static function findPartida(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT pp.* FROM presupuesto_partidas pp
             INNER JOIN presupuestos p ON p.id = pp.presupuesto_id AND p.colegio_id = pp.colegio_id
             WHERE pp.id = :id AND pp.colegio_id = :cid LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function partidaExiste(int $cid, int $presupuestoId, string $categoria): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM presupuesto_partidas
             WHERE colegio_id = :cid AND presupuesto_id = :pid AND categoria = :cat LIMIT 1'
        );
        $stmt->execute([
            ':cid'  => $cid,
            ':pid'  => $presupuestoId,
            ':cat'  => $categoria,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    public static function addPartida(
        int $cid,
        int $presupuestoId,
        string $categoria,
        float $monto,
        string $notas
    ): int {
        $stmt = db()->prepare(
            'INSERT INTO presupuesto_partidas (colegio_id, presupuesto_id, categoria, monto_aprobado, notas)
             VALUES (:cid, :pid, :cat, :monto, :notas)'
        );
        $stmt->execute([
            ':cid'   => $cid,
            ':pid'   => $presupuestoId,
            ':cat'   => $categoria,
            ':monto' => round(max(0, $monto), 2),
            ':notas' => $notas !== '' ? $notas : null,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function updatePartida(int $cid, int $id, float $monto, string $notas): bool
    {
        $stmt = db()->prepare(
            'UPDATE presupuesto_partidas
             SET monto_aprobado = :monto, notas = :notas
             WHERE id = :id AND colegio_id = :cid'
        );
        $stmt->execute([
            ':monto' => round(max(0, $monto), 2),
            ':notas' => $notas !== '' ? $notas : null,
            ':id'    => $id,
            ':cid'   => $cid,
        ]);
        return $stmt->rowCount() > 0;
    }

    public static function deletePartida(int $cid, int $id): bool
    {
        $stmt = db()->prepare('DELETE FROM presupuesto_partidas WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->rowCount() > 0;
    }

    public static function aprobar(int $cid, int $id, int $usuarioId): bool
    {
        $stmt = db()->prepare(
            'UPDATE presupuestos
             SET estado = "aprobado", aprobado_por = :usuario, aprobado_en = NOW()
             WHERE id = :id AND colegio_id = :cid AND estado = "borrador"'
        );
        $stmt->execute([
            ':usuario' => $usuarioId,
            ':id'      => $id,
            ':cid'     => $cid,
        ]);
        return $stmt->rowCount() > 0;
    }

    public static function cerrar(int $cid, int $id): bool
    {
        $stmt = db()->prepare(
            'UPDATE presupuestos
             SET estado = "cerrado", cerrado_en = NOW()
             WHERE id = :id AND colegio_id = :cid AND estado = "aprobado"'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->rowCount() > 0;
    }

    public static function delete(int $cid, int $id): bool
    {
        $stmt = db()->prepare('DELETE FROM presupuesto_partidas WHERE presupuesto_id = :id AND colegio_id = :cid');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        $stmt = db()->prepare('DELETE FROM presupuestos WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->rowCount() > 0;
    }

    /** Partida aprobada para el periodo/categoría, con bloqueo de fila si se llama en transacción. */
    public static function activoPorCategoria(
        int $cid,
        int $periodoId,
        string $categoria,
        bool $bloquear = false
    ): ?array {
        $sql = 'SELECT p.id, p.nombre, pp.monto_aprobado,
                       COALESCE((
                           SELECT SUM(g.monto) FROM gastos g
                           WHERE g.colegio_id = pp.colegio_id
                             AND g.periodo_id = p.periodo_id
                             AND g.categoria = pp.categoria
                             AND g.estado = "registrado"
                       ), 0) AS ejecutado
                FROM presupuestos p
                INNER JOIN presupuesto_partidas pp
                        ON pp.presupuesto_id = p.id AND pp.colegio_id = p.colegio_id
                WHERE p.colegio_id = :cid
                  AND p.periodo_id = :periodo
                  AND p.estado = "aprobado"
                  AND pp.categoria = :cat
                ORDER BY p.id DESC LIMIT 1';
        if ($bloquear) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':cid'    => $cid,
            ':periodo'=> $periodoId,
            ':cat'    => $categoria,
        ]);
        return $stmt->fetch() ?: null;
    }
}
