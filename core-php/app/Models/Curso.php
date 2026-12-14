<?php

declare(strict_types=1);

namespace App\Models;

/** Catálogo de cursos y asignación docente por grado/sección y periodo. */
final class Curso
{
    public static function all(int $cid, ?int $nivelId = null, string $search = ''): array
    {
        $sql = 'SELECT c.*, n.nombre AS nivel,
                (SELECT COUNT(*) FROM curso_docente cd WHERE cd.curso_id = c.id) AS num_asignaciones
                FROM cursos c
                LEFT JOIN niveles n ON n.id = c.nivel_id
                WHERE c.colegio_id = :cid';
        $params = [':cid' => $cid];

        if ($nivelId !== null && $nivelId > 0) {
            $sql .= ' AND c.nivel_id = :nid';
            $params[':nid'] = $nivelId;
        }
        if ($search !== '') {
            $sql .= ' AND (c.nombre LIKE :s OR c.codigo LIKE :s OR c.area LIKE :s)';
            $params[':s'] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY c.activo DESC, n.id, c.nombre';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM cursos WHERE id = :id AND colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function create(int $cid, ?int $nivelId, string $codigo, string $nombre, string $area, bool $activo): int
    {
        $stmt = db()->prepare(
            'INSERT INTO cursos (colegio_id, nivel_id, codigo, nombre, area, activo)
             VALUES (:cid, :nid, :cod, :nom, :area, :act)'
        );
        $stmt->execute([
            ':cid'  => $cid,
            ':nid'  => $nivelId ?: null,
            ':cod'  => $codigo !== '' ? strtoupper($codigo) : null,
            ':nom'  => $nombre,
            ':area' => $area !== '' ? $area : null,
            ':act'  => $activo ? 1 : 0,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $cid, int $id, ?int $nivelId, string $codigo, string $nombre, string $area, bool $activo): void
    {
        $stmt = db()->prepare(
            'UPDATE cursos
             SET nivel_id = :nid, codigo = :cod, nombre = :nom, area = :area, activo = :act
             WHERE id = :id AND colegio_id = :cid'
        );
        $stmt->execute([
            ':nid'  => $nivelId ?: null,
            ':cod'  => $codigo !== '' ? strtoupper($codigo) : null,
            ':nom'  => $nombre,
            ':area' => $area !== '' ? $area : null,
            ':act'  => $activo ? 1 : 0,
            ':id'   => $id,
            ':cid'  => $cid,
        ]);
    }

    public static function delete(int $cid, int $id): bool
    {
        try {
            $stmt = db()->prepare('DELETE FROM cursos WHERE id = :id AND colegio_id = :cid');
            $stmt->execute([':id' => $id, ':cid' => $cid]);
            return $stmt->rowCount() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function activosParaSelect(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT c.id, c.codigo, c.nombre, n.nombre AS nivel
             FROM cursos c
             LEFT JOIN niveles n ON n.id = c.nivel_id
             WHERE c.colegio_id = :cid AND c.activo = 1
             ORDER BY n.id, c.nombre'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function asignaciones(int $cid, ?int $periodoId, int $gradoId = 0, int $docenteId = 0): array
    {
        $sql = 'SELECT cd.*, c.nombre AS curso, c.codigo, c.area,
                       CONCAT(d.apellidos, ", ", d.nombres) AS docente, d.especialidad,
                       CONCAT(gs.grado, " - ", gs.seccion) AS seccion, n.nombre AS nivel,
                       p.nombre AS periodo
                FROM curso_docente cd
                INNER JOIN cursos c ON c.id = cd.curso_id
                INNER JOIN docentes d ON d.id = cd.docente_id
                INNER JOIN grados_secciones gs ON gs.id = cd.grado_seccion_id
                INNER JOIN niveles n ON n.id = gs.nivel_id
                INNER JOIN periodos_escolares p ON p.id = cd.periodo_id
                WHERE cd.colegio_id = :cid';
        $params = [':cid' => $cid];

        if ($periodoId !== null && $periodoId > 0) {
            $sql .= ' AND cd.periodo_id = :p';
            $params[':p'] = $periodoId;
        }
        if ($gradoId > 0) {
            $sql .= ' AND cd.grado_seccion_id = :g';
            $params[':g'] = $gradoId;
        }
        if ($docenteId > 0) {
            $sql .= ' AND cd.docente_id = :d';
            $params[':d'] = $docenteId;
        }
        $sql .= ' ORDER BY n.id, gs.grado, gs.seccion, c.nombre';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function asignar(int $cid, int $periodoId, int $gradoId, int $cursoId, int $docenteId, int $horas): void
    {
        $stmt = db()->prepare(
            'INSERT INTO curso_docente (colegio_id, periodo_id, grado_seccion_id, curso_id, docente_id, horas_semana)
             VALUES (:cid, :p, :g, :c, :d, :h)
             ON DUPLICATE KEY UPDATE docente_id = VALUES(docente_id), horas_semana = VALUES(horas_semana)'
        );
        $stmt->execute([
            ':cid' => $cid, ':p' => $periodoId, ':g' => $gradoId,
            ':c' => $cursoId, ':d' => $docenteId, ':h' => $horas,
        ]);
    }

    public static function desasignar(int $cid, int $id): bool
    {
        $stmt = db()->prepare('DELETE FROM curso_docente WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->rowCount() > 0;
    }
}
