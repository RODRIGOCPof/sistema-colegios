<?php

declare(strict_types=1);

namespace App\Models;

/** Plana docente por colegio. */
final class Docente
{
    private static function filters(int $cid, string $search, string $estado): array
    {
        $sql = ' FROM docentes d WHERE d.colegio_id = :cid';
        $params = [':cid' => $cid];

        if ($search !== '') {
            $sql .= ' AND (d.nombres LIKE :s OR d.apellidos LIKE :s OR d.dni LIKE :s OR d.especialidad LIKE :s)';
            $params[':s'] = '%' . $search . '%';
        }
        if ($estado === 'activo' || $estado === 'inactivo') {
            $sql .= ' AND d.estado = :est';
            $params[':est'] = $estado;
        }

        return [$sql, $params];
    }

    public static function all(
        int $cid,
        string $search = '',
        string $estado = 'todos',
        int $limit = 15,
        int $offset = 0
    ): array {
        [$where, $params] = self::filters($cid, $search, $estado);
        $sql = 'SELECT d.*, u.email AS usuario_email,
                (SELECT COUNT(*) FROM curso_docente cd WHERE cd.docente_id = d.id) AS num_cursos
                FROM docentes d
                LEFT JOIN usuarios u ON u.id = d.usuario_id'
            . str_replace(' FROM docentes d', '', $where)
            . ' ORDER BY d.id DESC LIMIT :lim OFFSET :off';

        $params[':lim'] = $limit;
        $params[':off'] = $offset;

        $stmt = db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function count(int $cid, string $search = '', string $estado = 'todos'): int
    {
        [$where, $params] = self::filters($cid, $search, $estado);
        $stmt = db()->prepare('SELECT COUNT(*)' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM docentes WHERE id = :id AND colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function dniExiste(int $cid, string $dni, ?int $exceptoId = null): bool
    {
        $sql = 'SELECT 1 FROM docentes WHERE colegio_id = :cid AND dni = :dni';
        $params = [':cid' => $cid, ':dni' => $dni];
        if ($exceptoId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptoId;
        }
        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public static function create(int $cid, array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO docentes (colegio_id, usuario_id, dni, nombres, apellidos, especialidad, telefono, email, estado)
             VALUES (:cid, :uid, :dni, :n, :a, :esp, :tel, :em, :est)'
        );
        $stmt->execute([
            ':cid' => $cid,
            ':uid' => !empty($data['usuario_id']) ? (int) $data['usuario_id'] : null,
            ':dni' => $data['dni'],
            ':n'   => $data['nombres'],
            ':a'   => $data['apellidos'],
            ':esp' => $data['especialidad'] !== '' ? $data['especialidad'] : null,
            ':tel' => $data['telefono'] !== '' ? $data['telefono'] : null,
            ':em'  => $data['email'] !== '' ? mb_strtolower($data['email']) : null,
            ':est' => $data['estado'] ?? 'activo',
        ]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $cid, int $id, array $data): void
    {
        $stmt = db()->prepare(
            'UPDATE docentes
             SET usuario_id = :uid, dni = :dni, nombres = :n, apellidos = :a,
                 especialidad = :esp, telefono = :tel, email = :em, estado = :est
             WHERE id = :id AND colegio_id = :cid'
        );
        $stmt->execute([
            ':uid' => !empty($data['usuario_id']) ? (int) $data['usuario_id'] : null,
            ':dni' => $data['dni'],
            ':n'   => $data['nombres'],
            ':a'   => $data['apellidos'],
            ':esp' => $data['especialidad'] !== '' ? $data['especialidad'] : null,
            ':tel' => $data['telefono'] !== '' ? $data['telefono'] : null,
            ':em'  => $data['email'] !== '' ? mb_strtolower($data['email']) : null,
            ':est' => $data['estado'] ?? 'activo',
            ':id'  => $id,
            ':cid' => $cid,
        ]);
    }

    public static function setEstado(int $cid, int $id, string $estado): void
    {
        $stmt = db()->prepare('UPDATE docentes SET estado = :e WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':e' => $estado, ':id' => $id, ':cid' => $cid]);
    }

    public static function paraSelect(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT id, dni, especialidad, CONCAT(apellidos, ", ", nombres) AS nombre
             FROM docentes WHERE colegio_id = :cid AND estado = "activo"
             ORDER BY apellidos, nombres'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function usuariosDocente(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT id, email, CONCAT(apellidos, ", ", nombres) AS nombre
             FROM usuarios WHERE colegio_id = :cid AND rol = "docente" AND activo = 1
             ORDER BY apellidos, nombres'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function stats(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT
               COUNT(*) AS total,
               SUM(estado = "activo") AS activos,
               SUM(estado = "inactivo") AS inactivos
             FROM docentes WHERE colegio_id = :cid'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetch() ?: ['total' => 0, 'activos' => 0, 'inactivos' => 0];
    }
}
