<?php

declare(strict_types=1);

namespace App\Models;

/** Niveles académicos (Inicial, Primaria, Secundaria...). */
final class Nivel
{
    public static function all(int $cid): array
    {
        $stmt = db()->prepare('SELECT * FROM niveles WHERE colegio_id = :cid ORDER BY id');
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function create(int $cid, string $nombre): int
    {
        $stmt = db()->prepare('INSERT INTO niveles (colegio_id, nombre) VALUES (:cid, :n)');
        $stmt->execute([':cid' => $cid, ':n' => $nombre]);
        return (int) db()->lastInsertId();
    }

    /** Devuelve false si el nivel todavía tiene grados/secciones asociados. */
    public static function delete(int $cid, int $id): bool
    {
        try {
            $stmt = db()->prepare('DELETE FROM niveles WHERE id = :id AND colegio_id = :cid');
            $stmt->execute([':id' => $id, ':cid' => $cid]);
            return $stmt->rowCount() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
