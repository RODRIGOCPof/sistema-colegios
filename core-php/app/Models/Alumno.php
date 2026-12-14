<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;

/** Fichas de estudiantes. Todas las consultas se filtran por colegio. */
final class Alumno
{
    private static function where(string $search, string $estado): array
    {
        $sql = ' FROM alumnos a WHERE a.colegio_id = :cid';
        $params = [':cid' => Auth::colegioId()];

        if ($search !== '') {
            $sql .= ' AND (a.nombres LIKE :s OR a.apellidos LIKE :s OR a.dni LIKE :s OR a.codigo_carnet LIKE :s)';
            $params[':s'] = '%' . $search . '%';
        }
        if ($estado !== '' && $estado !== 'todos') {
            $sql .= ' AND a.estado = :est';
            $params[':est'] = $estado;
        }

        return [$sql, $params];
    }

    public static function all(string $search = '', string $estado = '', int $limit = 20, int $offset = 0): array
    {
        [$where, $params] = self::where($search, $estado);
        $sql = 'SELECT a.*, (SELECT COUNT(*) FROM matriculas m
                 WHERE m.alumno_id = a.id AND m.colegio_id = a.colegio_id) AS num_matriculas'
            . $where . ' ORDER BY a.id DESC LIMIT :lim OFFSET :off';
        $params[':lim'] = $limit;
        $params[':off'] = $offset;

        $stmt = db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function count(string $search = '', string $estado = ''): int
    {
        [$where, $params] = self::where($search, $estado);
        $stmt = db()->prepare('SELECT COUNT(*)' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM alumnos WHERE id = :id AND colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => Auth::colegioId()]);
        return $stmt->fetch() ?: null;
    }

    public static function create(int $cid, array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO alumnos (colegio_id, dni, codigo_carnet, nombres, apellidos,
             fecha_nacimiento, sexo, foto_url, estado)
             VALUES (:cid, :dni, :carnet, :nombres, :apellidos, :nac, :sexo, :foto, :estado)'
        );
        $stmt->execute([
            ':cid'      => $cid,
            ':dni'      => $data['dni'],
            ':carnet'   => $data['codigo_carnet'],
            ':nombres'  => $data['nombres'],
            ':apellidos'=> $data['apellidos'],
            ':nac'      => $data['fecha_nacimiento'] ?: null,
            ':sexo'     => $data['sexo'] ?: null,
            ':foto'     => $data['foto_url'] ?: null,
            ':estado'   => $data['estado'] ?? 'activo',
        ]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $cid, int $id, array $data): void
    {
        $stmt = db()->prepare(
            'UPDATE alumnos SET dni = :dni, codigo_carnet = :carnet, nombres = :nombres,
             apellidos = :apellidos, fecha_nacimiento = :nac, sexo = :sexo,
             foto_url = :foto, estado = :estado
             WHERE id = :id AND colegio_id = :cid'
        );
        $stmt->execute([
            ':dni'      => $data['dni'],
            ':carnet'   => $data['codigo_carnet'],
            ':nombres'  => $data['nombres'],
            ':apellidos'=> $data['apellidos'],
            ':nac'      => $data['fecha_nacimiento'] ?: null,
            ':sexo'     => $data['sexo'] ?: null,
            ':foto'     => $data['foto_url'] ?: null,
            ':estado'   => $data['estado'] ?? 'activo',
            ':id'       => $id,
            ':cid'      => $cid,
        ]);
    }

    public static function setEstado(int $cid, int $id, string $estado): void
    {
        $stmt = db()->prepare('UPDATE alumnos SET estado = :e WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':e' => $estado, ':id' => $id, ':cid' => $cid]);
    }

    public static function dniExiste(int $cid, string $dni, ?int $exceptoId = null): bool
    {
        $sql = 'SELECT 1 FROM alumnos WHERE colegio_id = :cid AND dni = :dni';
        $params = [':cid' => $cid, ':dni' => $dni];
        if ($exceptoId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptoId;
        }
        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    /** Genera un código de carné único dentro del colegio. */
    public static function siguienteCarnet(int $cid): string
    {
        do {
            $code = 'AL-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
            $stmt = db()->prepare('SELECT 1 FROM alumnos WHERE colegio_id = :cid AND codigo_carnet = :c LIMIT 1');
            $stmt->execute([':cid' => $cid, ':c' => $code]);
        } while ($stmt->fetchColumn());
        return $code;
    }

    /** Busca un alumno activo por su código de carné (usado por el lector QR). */
    public static function findByCarnet(int $cid, string $codigo): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM alumnos
             WHERE colegio_id = :cid AND codigo_carnet = :c AND estado = "activo" LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':c' => $codigo]);
        return $stmt->fetch() ?: null;
    }

    public static function apoderados(int $cid, int $alumnoId): array
    {
        $stmt = db()->prepare(
            'SELECT ap.*, aa.parentesco, aa.es_responsable_pago
             FROM alumno_apoderado aa
             INNER JOIN apoderados ap ON ap.id = aa.apoderado_id
             WHERE aa.alumno_id = :a AND ap.colegio_id = :cid
             ORDER BY aa.es_responsable_pago DESC, ap.id'
        );
        $stmt->execute([':a' => $alumnoId, ':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function matriculas(int $cid, int $alumnoId): array
    {
        $stmt = db()->prepare(
            'SELECT m.*, p.nombre AS periodo, gs.grado, gs.seccion
             FROM matriculas m
             INNER JOIN periodos_escolares p ON p.id = m.periodo_id
             INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
             WHERE m.alumno_id = :a AND m.colegio_id = :cid
             ORDER BY m.id DESC'
        );
        $stmt->execute([':a' => $alumnoId, ':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function paraSelect(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT id, dni, CONCAT(apellidos, ", ", nombres) AS nombre
             FROM alumnos WHERE colegio_id = :cid AND estado = "activo"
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
               SUM(estado = "retirado") AS retirados
             FROM alumnos WHERE colegio_id = :cid'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetch() ?: ['total' => 0, 'activos' => 0, 'retirados' => 0];
    }
}
