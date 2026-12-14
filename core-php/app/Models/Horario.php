<?php

declare(strict_types=1);

namespace App\Models;

/** Horarios semanales por sección y docente con detección de cruces. */
final class Horario
{
    public const DIAS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
    ];

    public static function cargaDisponible(int $cid, int $periodoId): array
    {
        $stmt = db()->prepare(
            'SELECT cd.id, cd.grado_seccion_id, cd.docente_id,
                    CONCAT(gs.grado, " - ", gs.seccion) AS seccion,
                    n.nombre AS nivel, c.nombre AS curso,
                    CONCAT(d.apellidos, ", ", d.nombres) AS docente
             FROM curso_docente cd
             INNER JOIN grados_secciones gs ON gs.id = cd.grado_seccion_id
             INNER JOIN niveles n ON n.id = gs.nivel_id
             INNER JOIN cursos c ON c.id = cd.curso_id
             INNER JOIN docentes d ON d.id = cd.docente_id
             WHERE cd.colegio_id = :cid AND cd.periodo_id = :pid
             ORDER BY n.id, gs.grado, gs.seccion, c.nombre'
        );
        $stmt->execute([':cid' => $cid, ':pid' => $periodoId]);
        return $stmt->fetchAll();
    }

    public static function findCarga(int $cid, int $cursoDocenteId): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM curso_docente WHERE id = :id AND colegio_id = :cid LIMIT 1'
        );
        $stmt->execute([':id' => $cursoDocenteId, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function all(int $cid, int $periodoId, int $gradoId = 0, int $docenteId = 0): array
    {
        $sql = 'SELECT h.*, cd.periodo_id, cd.grado_seccion_id, cd.docente_id,
                       c.nombre AS curso, c.codigo, c.area,
                       CONCAT(gs.grado, " - ", gs.seccion) AS seccion, n.nombre AS nivel,
                       CONCAT(d.apellidos, ", ", d.nombres) AS docente
                FROM horarios h
                INNER JOIN curso_docente cd ON cd.id = h.curso_docente_id
                INNER JOIN cursos c ON c.id = cd.curso_id
                INNER JOIN grados_secciones gs ON gs.id = cd.grado_seccion_id
                INNER JOIN niveles n ON n.id = gs.nivel_id
                INNER JOIN docentes d ON d.id = cd.docente_id
                WHERE h.colegio_id = :cid AND cd.periodo_id = :pid';
        $params = [':cid' => $cid, ':pid' => $periodoId];

        if ($gradoId > 0) {
            $sql .= ' AND cd.grado_seccion_id = :gid';
            $params[':gid'] = $gradoId;
        }
        if ($docenteId > 0) {
            $sql .= ' AND cd.docente_id = :did';
            $params[':did'] = $docenteId;
        }
        $sql .= ' ORDER BY h.dia_semana, h.hora_inicio, gs.grado, gs.seccion';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Verifica si existe cruce de horario para la sección o para el docente. */
    public static function detectarCruce(
        int $cid,
        int $periodoId,
        int $gradoSeccionId,
        int $docenteId,
        int $dia,
        string $inicio,
        string $fin
    ): ?string {
        $stmt = db()->prepare(
            'SELECT c.nombre AS curso, CONCAT(gs.grado, " - ", gs.seccion) AS seccion,
                    CONCAT(d.apellidos, ", ", d.nombres) AS docente,
                    h.hora_inicio, h.hora_fin, cd.grado_seccion_id, cd.docente_id
             FROM horarios h
             INNER JOIN curso_docente cd ON cd.id = h.curso_docente_id
             INNER JOIN cursos c ON c.id = cd.curso_id
             INNER JOIN grados_secciones gs ON gs.id = cd.grado_seccion_id
             INNER JOIN docentes d ON d.id = cd.docente_id
             WHERE h.colegio_id = :cid
               AND cd.periodo_id = :pid
               AND h.dia_semana = :dia
               AND h.hora_inicio < :fin
               AND h.hora_fin > :ini
               AND (cd.grado_seccion_id = :gid OR cd.docente_id = :did)
             LIMIT 1'
        );
        $stmt->execute([
            ':cid' => $cid,
            ':pid' => $periodoId,
            ':dia' => $dia,
            ':ini' => $inicio,
            ':fin' => $fin,
            ':gid' => $gradoSeccionId,
            ':did' => $docenteId,
        ]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $rango = substr((string) $row['hora_inicio'], 0, 5) . ' - ' . substr((string) $row['hora_fin'], 0, 5);
        if ((int) $row['grado_seccion_id'] === $gradoSeccionId) {
            return "Cruce de sección: {$row['seccion']} ya tiene {$row['curso']} de {$rango}.";
        }
        return "Cruce de docente: {$row['docente']} ya dicta {$row['curso']} ({$row['seccion']}) de {$rango}.";
    }

    public static function create(int $cid, int $cursoDocenteId, int $dia, string $inicio, string $fin, string $aula): int
    {
        $stmt = db()->prepare(
            'INSERT INTO horarios (colegio_id, curso_docente_id, dia_semana, hora_inicio, hora_fin, aula)
             VALUES (:cid, :cd, :dia, :ini, :fin, :aula)'
        );
        $stmt->execute([
            ':cid'  => $cid,
            ':cd'   => $cursoDocenteId,
            ':dia'  => $dia,
            ':ini'  => $inicio,
            ':fin'  => $fin,
            ':aula' => $aula !== '' ? $aula : null,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function delete(int $cid, int $id): bool
    {
        $stmt = db()->prepare('DELETE FROM horarios WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->rowCount() > 0;
    }
}
