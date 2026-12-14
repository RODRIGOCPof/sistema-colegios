<?php

declare(strict_types=1);

namespace App\Models;

/** Consultas de la entidad Colegio (multi-tenant). */
final class Colegio
{
    public static function findBySubdominio(string $subdominio): ?array
    {
        $stmt = db()->prepare('SELECT * FROM colegios WHERE subdominio = :s LIMIT 1');
        $stmt->execute([':s' => mb_strtolower(trim($subdominio))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Resuelve el colegio a partir del token de un lector QR. */
    public static function findByApiToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return null;
        }
        $stmt = db()->prepare(
            'SELECT * FROM colegios WHERE api_token = :t AND estado = "activo" LIMIT 1'
        );
        $stmt->execute([':t' => $token]);
        return $stmt->fetch() ?: null;
    }

    public static function findById(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM colegios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
