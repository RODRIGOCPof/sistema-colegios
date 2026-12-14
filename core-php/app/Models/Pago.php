<?php

declare(strict_types=1);

namespace App\Models;

/** Pagos registrados contra una cuenta por cobrar. */
final class Pago
{
    public static function create(int $cid, int $cuentaId, int $usuarioId, float $monto, string $metodo, ?string $operacion): int
    {
        $stmt = db()->prepare(
            'INSERT INTO pagos (colegio_id, cuenta_id, usuario_id, monto_pagado, metodo_pago, numero_operacion)
             VALUES (:cid, :c, :u, :m, :me, :op)'
        );
        $stmt->execute([
            ':cid' => $cid, ':c' => $cuentaId, ':u' => $usuarioId,
            ':m' => $monto, ':me' => $metodo, ':op' => $operacion ?: null,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function porCuenta(int $cid, int $cuentaId): array
    {
        $stmt = db()->prepare(
            'SELECT p.*, CONCAT(u.nombres, " ", u.apellidos) AS cajero
             FROM pagos p INNER JOIN usuarios u ON u.id = p.usuario_id
             WHERE p.cuenta_id = :c AND p.colegio_id = :cid
             ORDER BY p.id DESC'
        );
        $stmt->execute([':c' => $cuentaId, ':cid' => $cid]);
        return $stmt->fetchAll();
    }

    private static function selectComprobante(): string
    {
        return 'SELECT p.*, CONCAT(a.apellidos, ", ", a.nombres) AS alumno, a.dni,
                       co.nombre AS concepto, pe.nombre AS periodo,
                       CONCAT(u.nombres, " ", u.apellidos) AS cajero,
                       col.nombre AS colegio, col.ruc, c.id AS cuenta_id
                FROM pagos p
                INNER JOIN cuentas_por_cobrar c ON c.id = p.cuenta_id
                INNER JOIN matriculas m ON m.id = c.matricula_id
                INNER JOIN alumnos a ON a.id = m.alumno_id
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                INNER JOIN periodos_escolares pe ON pe.id = co.periodo_id
                INNER JOIN usuarios u ON u.id = p.usuario_id
                INNER JOIN colegios col ON col.id = p.colegio_id';
    }

    public static function findComprobante(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(self::selectComprobante() . ' WHERE p.id = :id AND p.colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function paraComprobantes(
        int $cid,
        ?int $periodoId,
        string $desde,
        string $hasta,
        string $metodo,
        int $limit = 200
    ): array {
        $sql = self::selectComprobante() . ' WHERE p.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId !== null && $periodoId > 0) {
            $sql .= ' AND pe.id = :p';
            $params[':p'] = $periodoId;
        }
        if ($desde !== '') {
            $sql .= ' AND DATE(p.fecha_pago) >= :d';
            $params[':d'] = $desde;
        }
        if ($hasta !== '') {
            $sql .= ' AND DATE(p.fecha_pago) <= :h';
            $params[':h'] = $hasta;
        }
        if ($metodo !== '' && $metodo !== 'todos') {
            $sql .= ' AND p.metodo_pago = :m';
            $params[':m'] = $metodo;
        }
        $sql .= ' ORDER BY p.id DESC LIMIT :lim';
        $params[':lim'] = $limit;

        $stmt = db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function totalCuenta(int $cuentaId): float
    {
        $stmt = db()->prepare('SELECT COALESCE(SUM(monto_pagado), 0) FROM pagos WHERE cuenta_id = :c');
        $stmt->execute([':c' => $cuentaId]);
        return (float) $stmt->fetchColumn();
    }
}
