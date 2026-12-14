<?php

declare(strict_types=1);

namespace App\Models;

/** Consultas y gestión de usuarios, siempre filtradas por colegio_id. */
final class Usuario
{
    public const ROLES = ['superadmin', 'director', 'secretaria', 'tesoreria', 'docente', 'apoderado'];

    public static function findByEmail(int $colegioId, string $email): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM usuarios WHERE colegio_id = :c AND email = :e LIMIT 1'
        );
        $stmt->execute([
            ':c' => $colegioId,
            ':e' => mb_strtolower(trim($email)),
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findInColegio(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, colegio_id, nombres, apellidos, email, rol, activo, creado_en
             FROM usuarios WHERE id = :id AND colegio_id = :cid LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function verifyPassword(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    public static function countAll(): int
    {
        return (int) db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    }

    private static function filters(int $cid, string $search, string $rol, string $estado): array
    {
        $sql = ' FROM usuarios u WHERE u.colegio_id = :cid';
        $params = [':cid' => $cid];

        if ($search !== '') {
            $sql .= ' AND (u.nombres LIKE :s OR u.apellidos LIKE :s OR u.email LIKE :s)';
            $params[':s'] = '%' . $search . '%';
        }
        if ($rol !== '' && $rol !== 'todos') {
            $sql .= ' AND u.rol = :rol';
            $params[':rol'] = $rol;
        }
        if ($estado === 'activo' || $estado === 'inactivo') {
            $sql .= ' AND u.activo = :act';
            $params[':act'] = $estado === 'activo' ? 1 : 0;
        }

        return [$sql, $params];
    }

    public static function all(
        int $cid,
        string $search = '',
        string $rol = 'todos',
        string $estado = 'todos',
        int $limit = 15,
        int $offset = 0
    ): array {
        [$where, $params] = self::filters($cid, $search, $rol, $estado);
        $sql = 'SELECT u.id, u.colegio_id, u.nombres, u.apellidos, u.email, u.rol, u.activo, u.creado_en'
            . $where . ' ORDER BY u.id DESC LIMIT :lim OFFSET :off';
        $params[':lim'] = $limit;
        $params[':off'] = $offset;

        $stmt = db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function count(int $cid, string $search = '', string $rol = 'todos', string $estado = 'todos'): int
    {
        [$where, $params] = self::filters($cid, $search, $rol, $estado);
        $stmt = db()->prepare('SELECT COUNT(*)' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function emailExiste(int $cid, string $email, ?int $exceptoId = null): bool
    {
        $sql = 'SELECT 1 FROM usuarios WHERE colegio_id = :cid AND email = :e';
        $params = [':cid' => $cid, ':e' => mb_strtolower(trim($email))];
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
            'INSERT INTO usuarios (colegio_id, nombres, apellidos, email, password_hash, rol, activo)
             VALUES (:cid, :n, :a, :e, :p, :r, :act)'
        );
        $stmt->execute([
            ':cid' => $cid,
            ':n'   => $data['nombres'],
            ':a'   => $data['apellidos'],
            ':e'   => mb_strtolower(trim($data['email'])),
            ':p'   => password_hash($data['password'], PASSWORD_DEFAULT),
            ':r'   => $data['rol'],
            ':act' => !empty($data['activo']) ? 1 : 0,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $cid, int $id, array $data): void
    {
        $sql = 'UPDATE usuarios SET nombres = :n, apellidos = :a, email = :e, rol = :r, activo = :act';
        $params = [
            ':n'   => $data['nombres'],
            ':a'   => $data['apellidos'],
            ':e'   => mb_strtolower(trim($data['email'])),
            ':r'   => $data['rol'],
            ':act' => !empty($data['activo']) ? 1 : 0,
            ':id'  => $id,
            ':cid' => $cid,
        ];
        if (($data['password'] ?? '') !== '') {
            $sql .= ', password_hash = :p';
            $params[':p'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id = :id AND colegio_id = :cid';

        db()->prepare($sql)->execute($params);
    }

    public static function setActivo(int $cid, int $id, bool $activo): void
    {
        $stmt = db()->prepare('UPDATE usuarios SET activo = :act WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':act' => $activo ? 1 : 0, ':id' => $id, ':cid' => $cid]);
    }

    public static function stats(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT
               COUNT(*) AS total,
               SUM(activo = 1) AS activos,
               SUM(activo = 0) AS inactivos
             FROM usuarios WHERE colegio_id = :cid'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetch() ?: ['total' => 0, 'activos' => 0, 'inactivos' => 0];
    }
}
