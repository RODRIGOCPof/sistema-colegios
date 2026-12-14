<?php

declare(strict_types=1);

namespace App\Models;

/** Becas y descuentos aplicables a alumnos por periodo. */
final class Beca
{
    public static function all(int $cid): array
    {
        $stmt = db()->prepare('SELECT * FROM becas WHERE colegio_id = :cid ORDER BY id DESC');
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM becas WHERE id = :id AND colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function create(int $cid, string $nombre, string $tipo, float $valor): int
    {
        $stmt = db()->prepare('INSERT INTO becas (colegio_id, nombre, tipo, valor) VALUES (:cid, :n, :t, :v)');
        $stmt->execute([':cid' => $cid, ':n' => $nombre, ':t' => $tipo, ':v' => $valor]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $cid, int $id, string $nombre, string $tipo, float $valor, bool $activo): void
    {
        $stmt = db()->prepare(
            'UPDATE becas SET nombre = :n, tipo = :t, valor = :v, activo = :a WHERE id = :id AND colegio_id = :cid'
        );
        $stmt->execute([
            ':n' => $nombre, ':t' => $tipo, ':v' => $valor,
            ':a' => $activo ? 1 : 0, ':id' => $id, ':cid' => $cid,
        ]);
    }

    public static function delete(int $cid, int $id): bool
    {
        $stmt = db()->prepare('DELETE FROM becas WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->rowCount() > 0;
    }

    /** Becas activas asignadas a un alumno en un periodo. */
    public static function activasDeAlumno(int $cid, int $alumnoId, int $periodoId): array
    {
        $stmt = db()->prepare(
            'SELECT b.* FROM alumno_beca ab
             INNER JOIN becas b ON b.id = ab.beca_id
             WHERE ab.alumno_id = :a AND ab.periodo_id = :p AND ab.estado = "activo"
               AND b.activo = 1 AND b.colegio_id = :cid'
        );
        $stmt->execute([':a' => $alumnoId, ':p' => $periodoId, ':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function asignaciones(int $cid, int $alumnoId, int $periodoId): array
    {
        $stmt = db()->prepare(
            'SELECT b.*, ab.estado AS asignacion FROM alumno_beca ab
             INNER JOIN becas b ON b.id = ab.beca_id
             WHERE ab.alumno_id = :a AND ab.periodo_id = :p AND b.colegio_id = :cid
             ORDER BY b.id'
        );
        $stmt->execute([':a' => $alumnoId, ':p' => $periodoId, ':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function asignacionesGenerales(int $cid, ?int $periodoId = null): array
    {
        $sql = 'SELECT ab.*, b.nombre AS beca, b.tipo, b.valor, b.activo AS beca_activa,
                CONCAT(a.apellidos, ", ", a.nombres) AS alumno, a.dni, p.nombre AS periodo
                FROM alumno_beca ab
                INNER JOIN becas b ON b.id = ab.beca_id
                INNER JOIN alumnos a ON a.id = ab.alumno_id
                INNER JOIN periodos_escolares p ON p.id = ab.periodo_id
                WHERE b.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId !== null) {
            $sql .= ' AND ab.periodo_id = :p';
            $params[':p'] = $periodoId;
        }
        $sql .= ' ORDER BY ab.estado, a.apellidos, b.id';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function assign(int $alumnoId, int $becaId, int $periodoId): void
    {
        $stmt = db()->prepare(
            'INSERT INTO alumno_beca (alumno_id, beca_id, periodo_id, estado)
             VALUES (:a, :b, :p, "activo")
             ON DUPLICATE KEY UPDATE estado = "activo"'
        );
        $stmt->execute([':a' => $alumnoId, ':b' => $becaId, ':p' => $periodoId]);
    }

    public static function unassign(int $alumnoId, int $becaId, int $periodoId): void
    {
        $stmt = db()->prepare(
            'UPDATE alumno_beca SET estado = "inactivo"
             WHERE alumno_id = :a AND beca_id = :b AND periodo_id = :p'
        );
        $stmt->execute([':a' => $alumnoId, ':b' => $becaId, ':p' => $periodoId]);
    }
}
