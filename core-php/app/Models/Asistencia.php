<?php

declare(strict_types=1);

namespace App\Models;

/** Registros de asistencia diaria (origen web QR o lector externo). */
final class Asistencia
{
    public static function existe(int $matriculaId, string $fecha): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM asistencias WHERE matricula_id = :m AND fecha = :f LIMIT 1'
        );
        $stmt->execute([':m' => $matriculaId, ':f' => $fecha]);
        return $stmt->fetch() ?: null;
    }

    public static function create(
        int $cid,
        int $matriculaId,
        string $fecha,
        string $hora,
        string $estado,
        string $observacion,
        ?int $usuarioId = null
    ): int {
        $stmt = db()->prepare(
            'INSERT INTO asistencias (colegio_id, matricula_id, fecha, hora_ingreso, estado, observacion, usuario_id)
             VALUES (:cid, :m, :f, :h, :e, :o, :u)'
        );
        $stmt->execute([
            ':cid' => $cid, ':m' => $matriculaId, ':f' => $fecha,
            ':h' => $hora, ':e' => $estado, ':o' => $observacion !== '' ? $observacion : null,
            ':u' => $usuarioId > 0 ? $usuarioId : null,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT a.*, CONCAT(al.apellidos, ", ", al.nombres) AS alumno, al.dni, al.codigo_carnet,
                    CONCAT(gs.grado, " - ", gs.seccion) AS curso
             FROM asistencias a
             INNER JOIN matriculas m ON m.id = a.matricula_id
             INNER JOIN alumnos al ON al.id = m.alumno_id
             INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
             WHERE a.id = :id AND a.colegio_id = :cid LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function all(
        int $cid,
        string $fecha,
        string $estado,
        int $gradoId,
        string $q,
        int $limit = 20,
        int $offset = 0
    ): array {
        [$where, $params] = self::filters($cid, $fecha, $estado, $gradoId, $q);
        $sql = 'SELECT a.*, CONCAT(al.apellidos, ", ", al.nombres) AS alumno, al.dni, al.codigo_carnet,
                       CONCAT(gs.grado, " - ", gs.seccion) AS curso, u.nombres AS registrado_por
                FROM asistencias a
                INNER JOIN matriculas m ON m.id = a.matricula_id
                INNER JOIN alumnos al ON al.id = m.alumno_id
                INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
                LEFT JOIN usuarios u ON u.id = a.usuario_id'
            . $where . ' ORDER BY a.fecha DESC, a.hora_ingreso DESC, a.id DESC LIMIT :lim OFFSET :off';
        $params[':lim'] = $limit;
        $params[':off'] = $offset;

        $stmt = db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function count(int $cid, string $fecha, string $estado, int $gradoId, string $q): int
    {
        [$where, $params] = self::filters($cid, $fecha, $estado, $gradoId, $q);
        $sql = 'SELECT COUNT(*) FROM asistencias a
                INNER JOIN matriculas m ON m.id = a.matricula_id
                INNER JOIN alumnos al ON al.id = m.alumno_id' . $where;
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private static function filters(int $cid, string $fecha, string $estado, int $gradoId, string $q): array
    {
        $sql = ' WHERE a.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($fecha !== '') {
            $sql .= ' AND a.fecha = :f';
            $params[':f'] = $fecha;
        }
        if ($estado !== '' && $estado !== 'todos') {
            $sql .= ' AND a.estado = :e';
            $params[':e'] = $estado;
        }
        if ($gradoId > 0) {
            $sql .= ' AND m.grado_seccion_id = :g';
            $params[':g'] = $gradoId;
        }
        if ($q !== '') {
            $sql .= ' AND (al.nombres LIKE :s OR al.apellidos LIKE :s OR al.dni LIKE :s OR al.codigo_carnet LIKE :s)';
            $params[':s'] = '%' . $q . '%';
        }
        return [$sql, $params];
    }

    public static function stats(int $cid, string $fecha): array
    {
        $sql = 'SELECT
                  COUNT(*) AS total,
                  SUM(a.estado = "puntual") AS puntuales,
                  SUM(a.estado = "tardanza") AS tardanzas,
                  SUM(a.estado = "justificada") AS justificadas,
                  SUM(a.estado = "falta") AS faltas
                FROM asistencias a WHERE a.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($fecha !== '') {
            $sql .= ' AND a.fecha = :f';
            $params[':f'] = $fecha;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: [];
    }

    public static function setEstado(int $cid, int $id, string $estado): void
    {
        $stmt = db()->prepare('UPDATE asistencias SET estado = :e WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':e' => $estado, ':id' => $id, ':cid' => $cid]);
    }
}
