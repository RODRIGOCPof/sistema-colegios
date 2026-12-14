<?php

declare(strict_types=1);

namespace App\Models;

/** Grados y secciones por periodo. */
final class GradoSeccion
{
    public static function all(int $cid, ?int $periodoId = null): array
    {
        $sql = 'SELECT gs.*, p.nombre AS periodo, n.nombre AS nivel,
                (SELECT COUNT(*) FROM matriculas m
                  WHERE m.grado_seccion_id = gs.id AND m.estado = "vigente") AS matriculados
                FROM grados_secciones gs
                INNER JOIN periodos_escolares p ON p.id = gs.periodo_id
                INNER JOIN niveles n ON n.id = gs.nivel_id
                WHERE gs.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId !== null) {
            $sql .= ' AND gs.periodo_id = :p';
            $params[':p'] = $periodoId;
        }
        $sql .= ' ORDER BY p.anio DESC, gs.id';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM grados_secciones WHERE id = :id AND colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function create(int $cid, int $periodoId, int $nivelId, string $grado, string $seccion, int $vacantes): int
    {
        $stmt = db()->prepare(
            'INSERT INTO grados_secciones (colegio_id, periodo_id, nivel_id, grado, seccion, vacantes)
             VALUES (:cid, :p, :n, :g, :s, :v)'
        );
        $stmt->execute([
            ':cid' => $cid, ':p' => $periodoId, ':n' => $nivelId,
            ':g' => $grado, ':s' => $seccion, ':v' => $vacantes,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $cid, int $id, int $periodoId, int $nivelId, string $grado, string $seccion, int $vacantes): void
    {
        $stmt = db()->prepare(
            'UPDATE grados_secciones SET periodo_id = :p, nivel_id = :n, grado = :g, seccion = :s, vacantes = :v
             WHERE id = :id AND colegio_id = :cid'
        );
        $stmt->execute([
            ':p' => $periodoId, ':n' => $nivelId, ':g' => $grado, ':s' => $seccion,
            ':v' => $vacantes, ':id' => $id, ':cid' => $cid,
        ]);
    }

    public static function plazasLibres(int $cid, int $id): int
    {
        $stmt = db()->prepare(
            'SELECT gs.vacantes - (SELECT COUNT(*) FROM matriculas m
                 WHERE m.grado_seccion_id = gs.id AND m.estado = "vigente") AS libres
             FROM grados_secciones gs WHERE gs.id = :id AND gs.colegio_id = :cid LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return (int) $stmt->fetchColumn();
    }

    public static function delete(int $cid, int $id): bool
    {
        try {
            $stmt = db()->prepare('DELETE FROM grados_secciones WHERE id = :id AND colegio_id = :cid');
            $stmt->execute([':id' => $id, ':cid' => $cid]);
            return $stmt->rowCount() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
