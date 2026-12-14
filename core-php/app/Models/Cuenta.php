<?php

declare(strict_types=1);

namespace App\Models;

/** Cuentas por cobrar generadas a partir de las matrículas. */
final class Cuenta
{
    private static function select(): string
    {
        return 'SELECT c.*, CONCAT(a.apellidos, ", ", a.nombres) AS alumno, a.dni, a.codigo_carnet,
                co.nombre AS concepto, pe.nombre AS periodo,
                CONCAT(gs.grado, " - ", gs.seccion) AS curso,
                (SELECT COALESCE(SUM(pa.monto_pagado), 0) FROM pagos pa WHERE pa.cuenta_id = c.id) AS pagado
                FROM cuentas_por_cobrar c
                INNER JOIN matriculas m ON m.id = c.matricula_id
                INNER JOIN alumnos a ON a.id = m.alumno_id
                INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                INNER JOIN periodos_escolares pe ON pe.id = co.periodo_id';
    }

    public static function all(int $cid, ?int $periodoId, string $estado, string $search, int $limit = 20, int $offset = 0): array
    {
        $sql = self::select() . ' WHERE c.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId !== null) {
            $sql .= ' AND pe.id = :p';
            $params[':p'] = $periodoId;
        }
        if ($estado !== '' && $estado !== 'todos') {
            $sql .= ' AND c.estado = :est';
            $params[':est'] = $estado;
        }
        if ($search !== '') {
            $sql .= ' AND (a.nombres LIKE :s OR a.apellidos LIKE :s OR a.dni LIKE :s OR co.nombre LIKE :s)';
            $params[':s'] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY c.id DESC LIMIT :lim OFFSET :off';
        $params[':lim'] = $limit;
        $params[':off'] = $offset;

        $stmt = db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function count(int $cid, ?int $periodoId, string $estado, string $search): int
    {
        $sql = 'SELECT COUNT(*) FROM cuentas_por_cobrar c
                INNER JOIN matriculas m ON m.id = c.matricula_id
                INNER JOIN alumnos a ON a.id = m.alumno_id
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                INNER JOIN periodos_escolares pe ON pe.id = co.periodo_id
                WHERE c.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId !== null) {
            $sql .= ' AND pe.id = :p';
            $params[':p'] = $periodoId;
        }
        if ($estado !== '' && $estado !== 'todos') {
            $sql .= ' AND c.estado = :est';
            $params[':est'] = $estado;
        }
        if ($search !== '') {
            $sql .= ' AND (a.nombres LIKE :s OR a.apellidos LIKE :s OR a.dni LIKE :s OR co.nombre LIKE :s)';
            $params[':s'] = '%' . $search . '%';
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function porMatricula(int $cid, int $matriculaId): array
    {
        $stmt = db()->prepare(self::select() . ' WHERE c.matricula_id = :m AND c.colegio_id = :cid ORDER BY c.id');
        $stmt->execute([':m' => $matriculaId, ':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(self::select() . ' WHERE c.id = :id AND c.colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function exists(int $cid, int $matriculaId, int $conceptoId): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM cuentas_por_cobrar
             WHERE colegio_id = :cid AND matricula_id = :m AND concepto_id = :c LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':m' => $matriculaId, ':c' => $conceptoId]);
        return (bool) $stmt->fetchColumn();
    }

    public static function create(int $cid, int $matriculaId, int $conceptoId, float $original, float $descuento): int
    {
        $final = round(max(0, $original - $descuento), 2);
        $stmt = db()->prepare(
            'INSERT INTO cuentas_por_cobrar
             (colegio_id, matricula_id, concepto_id, monto_original, descuento_beca, monto_final, estado)
             VALUES (:cid, :m, :c, :o, :d, :f, "pendiente")'
        );
        $stmt->execute([
            ':cid' => $cid, ':m' => $matriculaId, ':c' => $conceptoId,
            ':o' => $original, ':d' => $descuento, ':f' => $final,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function setEstado(int $cid, int $id, string $estado): void
    {
        $stmt = db()->prepare('UPDATE cuentas_por_cobrar SET estado = :e WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':e' => $estado, ':id' => $id, ':cid' => $cid]);
    }

    public static function deletePendientesDeMatricula(int $cid, int $matriculaId): void
    {
        db()->prepare(
            'DELETE c FROM cuentas_por_cobrar c
             LEFT JOIN pagos p ON p.cuenta_id = c.id
             WHERE c.matricula_id = :m AND c.colegio_id = :cid AND p.id IS NULL'
        )->execute([':m' => $matriculaId, ':cid' => $cid]);
    }

    public static function stats(int $cid, ?int $periodoId): array
    {
        $sql = 'SELECT
                  COUNT(*) AS total,
                  SUM(c.estado = "pendiente") AS pendientes,
                  SUM(c.estado = "parcial") AS parciales,
                  SUM(c.estado = "pagado") AS pagadas,
                  COALESCE(SUM(c.monto_final), 0) AS emitido,
                  COALESCE(SUM((SELECT COALESCE(SUM(pa.monto_pagado), 0) FROM pagos pa WHERE pa.cuenta_id = c.id)), 0) AS cobrado
                FROM cuentas_por_cobrar c
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                WHERE c.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId !== null) {
            $sql .= ' AND co.periodo_id = :p';
            $params[':p'] = $periodoId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: [];
    }
}
