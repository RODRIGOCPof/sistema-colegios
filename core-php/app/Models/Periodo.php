<?php

declare(strict_types=1);

namespace App\Models;

/** Años lectivos por colegio. */
final class Periodo
{
    public static function all(int $cid): array
    {
        $stmt = db()->prepare('SELECT * FROM periodos_escolares WHERE colegio_id = :cid ORDER BY anio DESC, id DESC');
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function active(int $cid): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM periodos_escolares WHERE colegio_id = :cid AND activo = 1 ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM periodos_escolares WHERE id = :id AND colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function create(int $cid, int $anio, string $nombre, bool $activo): int
    {
        if ($activo) {
            db()->prepare('UPDATE periodos_escolares SET activo = 0 WHERE colegio_id = :cid')->execute([':cid' => $cid]);
        }
        $stmt = db()->prepare(
            'INSERT INTO periodos_escolares (colegio_id, anio, nombre, activo) VALUES (:cid, :anio, :nombre, :activo)'
        );
        $stmt->execute([
            ':cid'    => $cid,
            ':anio'   => $anio,
            ':nombre' => $nombre,
            ':activo' => $activo ? 1 : 0,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function activar(int $cid, int $id): void
    {
        db()->beginTransaction();
        try {
            db()->prepare('UPDATE periodos_escolares SET activo = 0 WHERE colegio_id = :cid')->execute([':cid' => $cid]);
            db()->prepare('UPDATE periodos_escolares SET activo = 1 WHERE id = :id AND colegio_id = :cid')
                ->execute([':id' => $id, ':cid' => $cid]);
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollBack();
            throw $e;
        }
    }
}
