<?php

declare(strict_types=1);

namespace App\Models;

/** Conceptos de cobro por periodo (matrícula, pensiones, etc.). */
final class ConceptoPago
{
    public static function all(int $cid, ?int $periodoId = null): array
    {
        $sql = 'SELECT c.*, p.nombre AS periodo FROM conceptos_pago c
                INNER JOIN periodos_escolares p ON p.id = c.periodo_id
                WHERE c.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId !== null) {
            $sql .= ' AND c.periodo_id = :p';
            $params[':p'] = $periodoId;
        }
        $sql .= ' ORDER BY p.anio DESC, c.id DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countPeriodo(int $cid, ?int $periodoId): int
    {
        $sql = 'SELECT COUNT(*) FROM conceptos_pago WHERE colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId !== null) {
            $sql .= ' AND periodo_id = :p';
            $params[':p'] = $periodoId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM conceptos_pago WHERE id = :id AND colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function create(int $cid, int $periodoId, string $nombre, float $monto, ?string $vencimiento): int
    {
        $stmt = db()->prepare(
            'INSERT INTO conceptos_pago (colegio_id, periodo_id, nombre, monto, fecha_vencimiento)
             VALUES (:cid, :p, :n, :m, :v)'
        );
        $stmt->execute([
            ':cid' => $cid, ':p' => $periodoId, ':n' => $nombre,
            ':m' => $monto, ':v' => $vencimiento ?: null,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $cid, int $id, int $periodoId, string $nombre, float $monto, ?string $vencimiento): void
    {
        $stmt = db()->prepare(
            'UPDATE conceptos_pago SET periodo_id = :p, nombre = :n, monto = :m, fecha_vencimiento = :v
             WHERE id = :id AND colegio_id = :cid'
        );
        $stmt->execute([
            ':p' => $periodoId, ':n' => $nombre, ':m' => $monto, ':v' => $vencimiento ?: null,
            ':id' => $id, ':cid' => $cid,
        ]);
    }

    public static function delete(int $cid, int $id): bool
    {
        try {
            $stmt = db()->prepare('DELETE FROM conceptos_pago WHERE id = :id AND colegio_id = :cid');
            $stmt->execute([':id' => $id, ':cid' => $cid]);
            return $stmt->rowCount() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
