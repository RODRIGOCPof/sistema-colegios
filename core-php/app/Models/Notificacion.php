<?php

declare(strict_types=1);

namespace App\Models;

/** Historial de avisos enviados a apoderados. */
final class Notificacion
{
    public static function create(
        int $cid,
        ?int $apoderadoId,
        ?int $alumnoId,
        string $tipo,
        string $titulo,
        string $mensaje,
        string $canal,
        string $estado
    ): int {
        $stmt = db()->prepare(
            'INSERT INTO notificaciones
             (colegio_id, apoderado_id, alumno_id, tipo, titulo, mensaje, canal, estado, enviado_en)
             VALUES (:cid, :ap, :al, :t, :ti, :m, :ca, :e, :en)'
        );
        $stmt->execute([
            ':cid' => $cid,
            ':ap'  => $apoderadoId > 0 ? $apoderadoId : null,
            ':al'  => $alumnoId > 0 ? $alumnoId : null,
            ':t'   => $tipo,
            ':ti'  => $titulo,
            ':m'   => $mensaje,
            ':ca'  => $canal,
            ':e'   => $estado,
            ':en'  => $estado === 'enviado' ? date('Y-m-d H:i:s') : null,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function all(int $cid, string $tipo, string $estado, int $limit = 20, int $offset = 0): array
    {
        [$where, $params] = self::filters($cid, $tipo, $estado);
        $sql = 'SELECT n.*, CONCAT(ap.apellidos, ", ", ap.nombres) AS apoderado, ap.telefono_whatsapp,
                       CONCAT(a.apellidos, ", ", a.nombres) AS alumno'
            . ' FROM notificaciones n'
            . ' LEFT JOIN apoderados ap ON ap.id = n.apoderado_id'
            . ' LEFT JOIN alumnos a ON a.id = n.alumno_id'
            . $where . ' ORDER BY n.id DESC LIMIT :lim OFFSET :off';
        $params[':lim'] = $limit;
        $params[':off'] = $offset;

        $stmt = db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function count(int $cid, string $tipo, string $estado): int
    {
        [$where, $params] = self::filters($cid, $tipo, $estado);
        $stmt = db()->prepare('SELECT COUNT(*)' . ' FROM notificaciones n' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private static function filters(int $cid, string $tipo, string $estado): array
    {
        $sql = ' WHERE n.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($tipo !== '' && $tipo !== 'todos') {
            $sql .= ' AND n.tipo = :t';
            $params[':t'] = $tipo;
        }
        if ($estado !== '' && $estado !== 'todos') {
            $sql .= ' AND n.estado = :e';
            $params[':e'] = $estado;
        }
        return [$sql, $params];
    }

    public static function stats(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) AS total, SUM(estado = "enviado") AS enviadas, SUM(estado = "fallido") AS fallidas
             FROM notificaciones WHERE colegio_id = :cid'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetch() ?: ['total' => 0, 'enviadas' => 0, 'fallidas' => 0];
    }
}
