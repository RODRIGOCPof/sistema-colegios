<?php

declare(strict_types=1);

namespace App\Models;

/** Consultas de conciliación y revisión de anomalías en pagos. */
final class Conciliacion
{
    /** Pagos con mismo monto, método y día en una misma cuenta. */
    public static function duplicados(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT p.cuenta_id, p.monto_pagado, p.metodo_pago, DATE(p.fecha_pago) AS fecha,
                    COUNT(*) AS pagos, GROUP_CONCAT(p.id ORDER BY p.id) AS pago_ids,
                    MIN(p.fecha_pago) AS primera, MAX(p.fecha_pago) AS ultima,
                    CONCAT(a.apellidos, ", ", a.nombres) AS alumno, a.dni,
                    co.nombre AS concepto,
                    CONCAT(gs.grado, " - ", gs.seccion) AS curso,
                    c.monto_final, c.estado,
                    (SELECT COALESCE(SUM(pp.monto_pagado), 0) FROM pagos pp
                     WHERE pp.cuenta_id = p.cuenta_id AND pp.colegio_id = p.colegio_id) AS pagado
             FROM pagos p
             INNER JOIN cuentas_por_cobrar c ON c.id = p.cuenta_id
             INNER JOIN matriculas m ON m.id = c.matricula_id
             INNER JOIN alumnos a ON a.id = m.alumno_id
             INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
             INNER JOIN conceptos_pago co ON co.id = c.concepto_id
             WHERE p.colegio_id = :cid
             GROUP BY p.cuenta_id, p.monto_pagado, p.metodo_pago, DATE(p.fecha_pago),
                      a.id, a.apellidos, a.nombres, a.dni, co.nombre, gs.grado, gs.seccion,
                      c.monto_final, c.estado
             HAVING COUNT(*) > 1
             ORDER BY fecha DESC, p.cuenta_id'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    /** Números de operación usados más de una vez en el colegio. */
    public static function operacionesRepetidas(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT p.numero_operacion, COUNT(*) AS pagos,
                    GROUP_CONCAT(p.id ORDER BY p.id) AS pago_ids,
                    GROUP_CONCAT(CONCAT(a.apellidos, ", ", a.nombres, " · ", co.nombre)
                                 ORDER BY p.id SEPARATOR " | ") AS detalle,
                    MIN(p.fecha_pago) AS primera, MAX(p.fecha_pago) AS ultima,
                    COALESCE(SUM(p.monto_pagado), 0) AS total
             FROM pagos p
             INNER JOIN cuentas_por_cobrar c ON c.id = p.cuenta_id
             INNER JOIN matriculas m ON m.id = c.matricula_id
             INNER JOIN alumnos a ON a.id = m.alumno_id
             INNER JOIN conceptos_pago co ON co.id = c.concepto_id
             WHERE p.colegio_id = :cid
               AND p.numero_operacion IS NOT NULL
               AND TRIM(p.numero_operacion) <> ""
             GROUP BY p.numero_operacion
             HAVING COUNT(*) > 1
             ORDER BY ultima DESC'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    /** Cuentas cuyo total pagado supera el monto final. */
    public static function sobrepagos(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT c.id AS cuenta_id, c.monto_final, c.estado,
                    COALESCE(SUM(p.monto_pagado), 0) AS pagado,
                    COALESCE(SUM(p.monto_pagado), 0) - c.monto_final AS exceso,
                    MAX(p.fecha_pago) AS ultima,
                    CONCAT(a.apellidos, ", ", a.nombres) AS alumno, a.dni,
                    co.nombre AS concepto,
                    CONCAT(gs.grado, " - ", gs.seccion) AS curso
             FROM cuentas_por_cobrar c
             INNER JOIN pagos p ON p.cuenta_id = c.id AND p.colegio_id = c.colegio_id
             INNER JOIN matriculas m ON m.id = c.matricula_id
             INNER JOIN alumnos a ON a.id = m.alumno_id
             INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
             INNER JOIN conceptos_pago co ON co.id = c.concepto_id
             WHERE c.colegio_id = :cid
             GROUP BY c.id, c.monto_final, c.estado, a.id, a.apellidos, a.nombres, a.dni,
                      co.nombre, gs.grado, gs.seccion
             HAVING pagado > c.monto_final + 0.01
             ORDER BY exceso DESC'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    /** Cuentas cuyo estado no coincide con el saldo real. */
    public static function estadosInconsistentes(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT c.id AS cuenta_id, c.monto_final, c.estado,
                    COALESCE(SUM(p.monto_pagado), 0) AS pagado,
                    GREATEST(0, c.monto_final - COALESCE(SUM(p.monto_pagado), 0)) AS saldo,
                    CONCAT(a.apellidos, ", ", a.nombres) AS alumno, a.dni,
                    co.nombre AS concepto,
                    CONCAT(gs.grado, " - ", gs.seccion) AS curso
             FROM cuentas_por_cobrar c
             LEFT JOIN pagos p ON p.cuenta_id = c.id AND p.colegio_id = c.colegio_id
             INNER JOIN matriculas m ON m.id = c.matricula_id
             INNER JOIN alumnos a ON a.id = m.alumno_id
             INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
             INNER JOIN conceptos_pago co ON co.id = c.concepto_id
             WHERE c.colegio_id = :cid AND c.monto_final > 0
             GROUP BY c.id, c.monto_final, c.estado, a.id, a.apellidos, a.nombres, a.dni,
                      co.nombre, gs.grado, gs.seccion
             HAVING (c.estado = "pagado" AND pagado < c.monto_final - 0.01)
                 OR (c.estado IN ("pendiente", "parcial") AND pagado >= c.monto_final - 0.01)
             ORDER BY c.id'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    /** Revisiones ya registradas, indexadas por clave. */
    public static function revisiones(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT r.*, CONCAT(u.nombres, " ", u.apellidos) AS revisor
             FROM conciliacion_revisiones r
             LEFT JOIN usuarios u ON u.id = r.revisado_por
             WHERE r.colegio_id = :cid'
        );
        $stmt->execute([':cid' => $cid]);
        $salida = [];
        foreach ($stmt->fetchAll() as $row) {
            $salida[$row['clave']] = $row;
        }
        return $salida;
    }

    public static function marcarRevisado(
        int $cid,
        string $clave,
        string $tipo,
        int $usuarioId,
        string $nota
    ): void {
        $stmt = db()->prepare(
            'INSERT INTO conciliacion_revisiones (colegio_id, clave, tipo, revisado_por, nota)
             VALUES (:cid, :clave, :tipo, :usuario, :nota)
             ON DUPLICATE KEY UPDATE tipo = VALUES(tipo), revisado_por = VALUES(revisado_por),
                                     revisado_en = CURRENT_TIMESTAMP, nota = VALUES(nota)'
        );
        $stmt->execute([
            ':cid' => $cid,
            ':clave' => $clave,
            ':tipo' => $tipo,
            ':usuario' => $usuarioId > 0 ? $usuarioId : null,
            ':nota' => $nota !== '' ? $nota : null,
        ]);
    }
}
