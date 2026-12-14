<?php

declare(strict_types=1);

namespace App\Models;

/** Catálogo de módulos y su relación con roles (RBAC). */
final class Modulo
{
    public const CONFIGURABLE_ROLES = ['director', 'secretaria', 'tesoreria', 'docente', 'apoderado'];

    /** Todos los módulos activos, ordenados como en el panel. */
    public static function allActive(): array
    {
        return db()->query('SELECT * FROM modulos WHERE activo = 1 ORDER BY orden, id')->fetchAll();
    }

    /** Módulos a los que tiene acceso un rol. */
    public static function forRole(string $rol): array
    {
        $stmt = db()->prepare(
            'SELECT m.* FROM modulos m
             INNER JOIN rol_modulo rm ON rm.modulo_id = m.id
             WHERE rm.rol = :rol AND m.activo = 1
             ORDER BY m.orden, m.id'
        );
        $stmt->execute([':rol' => $rol]);
        return $stmt->fetchAll();
    }

    /** IDs de módulos asignados a un rol. */
    public static function idsForRole(string $rol): array
    {
        $stmt = db()->prepare('SELECT modulo_id FROM rol_modulo WHERE rol = :rol');
        $stmt->execute([':rol' => $rol]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** Cantidad de módulos activos asignados por rol. */
    public static function countsByRole(): array
    {
        $rows = db()->query(
            'SELECT rm.rol, COUNT(*) AS total
             FROM rol_modulo rm
             INNER JOIN modulos m ON m.id = rm.modulo_id AND m.activo = 1
             GROUP BY rm.rol'
        )->fetchAll();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row['rol']] = (int) $row['total'];
        }
        return $counts;
    }

    /** Reemplaza los permisos de un rol dentro de una transacción. */
    public static function syncRole(string $rol, array $moduloIds): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $moduloIds), static fn(int $id): bool => $id > 0)));

        if ($ids !== []) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = db()->prepare("SELECT id FROM modulos WHERE activo = 1 AND id IN ({$placeholders})");
            $stmt->execute($ids);
            $ids = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
        }

        db()->beginTransaction();
        try {
            db()->prepare('DELETE FROM rol_modulo WHERE rol = :rol')->execute([':rol' => $rol]);

            if ($ids !== []) {
                $insert = db()->prepare('INSERT INTO rol_modulo (rol, modulo_id) VALUES (:rol, :mid)');
                foreach ($ids as $mid) {
                    $insert->execute([':rol' => $rol, ':mid' => $mid]);
                }
            }

            db()->commit();
            return count($ids);
        } catch (\Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            throw $e;
        }
    }

    public static function countAll(): int
    {
        return (int) db()->query('SELECT COUNT(*) FROM modulos WHERE activo = 1')->fetchColumn();
    }
}
