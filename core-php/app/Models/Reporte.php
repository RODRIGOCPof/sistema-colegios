<?php

declare(strict_types=1);

namespace App\Models;

/** Consultas agregadas para los reportes financieros, de morosidad, asistencia y matrículas. */
final class Reporte
{
    public static function financieroResumen(int $cid, ?int $periodoId): array
    {
        $sql = 'SELECT
                  COUNT(c.id) AS total_cuentas,
                  COALESCE(SUM(c.monto_final), 0) AS emitido,
                  COALESCE(SUM(COALESCE(p.pagado, 0)), 0) AS cobrado,
                  COALESCE(SUM(GREATEST(0, c.monto_final - COALESCE(p.pagado, 0))), 0) AS pendiente
                FROM cuentas_por_cobrar c
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                LEFT JOIN (
                    SELECT cuenta_id, SUM(monto_pagado) AS pagado
                    FROM pagos WHERE colegio_id = :cid_p
                    GROUP BY cuenta_id
                ) p ON p.cuenta_id = c.id
                WHERE c.colegio_id = :cid';
        $params = [':cid' => $cid, ':cid_p' => $cid];
        if ($periodoId !== null && $periodoId > 0) {
            $sql .= ' AND co.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: ['total_cuentas' => 0, 'emitido' => 0, 'cobrado' => 0, 'pendiente' => 0];
        $emitido = (float) $row['emitido'];
        $cobrado = (float) $row['cobrado'];
        $row['porcentaje'] = $emitido > 0 ? round(($cobrado / $emitido) * 100, 1) : 0.0;
        return $row;
    }

    public static function financieroPorConcepto(int $cid, ?int $periodoId): array
    {
        $sql = 'SELECT
                  co.id, co.nombre AS concepto, co.fecha_vencimiento,
                  COUNT(c.id) AS cuentas,
                  COALESCE(SUM(c.monto_final), 0) AS emitido,
                  COALESCE(SUM(COALESCE(p.pagado, 0)), 0) AS cobrado,
                  COALESCE(SUM(GREATEST(0, c.monto_final - COALESCE(p.pagado, 0))), 0) AS pendiente
                FROM conceptos_pago co
                LEFT JOIN cuentas_por_cobrar c ON c.concepto_id = co.id AND c.colegio_id = co.colegio_id
                LEFT JOIN (
                    SELECT cuenta_id, SUM(monto_pagado) AS pagado
                    FROM pagos WHERE colegio_id = :cid_p
                    GROUP BY cuenta_id
                ) p ON p.cuenta_id = c.id
                WHERE co.colegio_id = :cid';
        $params = [':cid' => $cid, ':cid_p' => $cid];
        if ($periodoId !== null && $periodoId > 0) {
            $sql .= ' AND co.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        $sql .= ' GROUP BY co.id, co.nombre, co.fecha_vencimiento ORDER BY co.id';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function cobrosPorMetodo(int $cid, ?int $periodoId): array
    {
        $sql = 'SELECT pa.metodo_pago, COUNT(pa.id) AS operaciones, COALESCE(SUM(pa.monto_pagado), 0) AS total
                FROM pagos pa
                INNER JOIN cuentas_por_cobrar c ON c.id = pa.cuenta_id
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                WHERE pa.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId !== null && $periodoId > 0) {
            $sql .= ' AND co.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        $sql .= ' GROUP BY pa.metodo_pago ORDER BY total DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Ingresos cobrados agrupados por mes. */
    public static function consolidadoIngresos(
        int $cid,
        int $periodoId,
        string $desde,
        string $hasta
    ): array {
        $sql = 'SELECT DATE_FORMAT(p.fecha_pago, "%Y-%m") AS mes,
                       COUNT(*) AS operaciones, COALESCE(SUM(p.monto_pagado), 0) AS total
                FROM pagos p
                INNER JOIN cuentas_por_cobrar c ON c.id = p.cuenta_id
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                WHERE p.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId > 0) {
            $sql .= ' AND co.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        if ($desde !== '') {
            $sql .= ' AND DATE(p.fecha_pago) >= :desde';
            $params[':desde'] = $desde;
        }
        if ($hasta !== '') {
            $sql .= ' AND DATE(p.fecha_pago) <= :hasta';
            $params[':hasta'] = $hasta;
        }
        $sql .= ' GROUP BY mes ORDER BY mes';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Egresos registrados agrupados por mes. */
    public static function consolidadoEgresos(
        int $cid,
        int $periodoId,
        string $desde,
        string $hasta
    ): array {
        $sql = 'SELECT DATE_FORMAT(g.fecha_gasto, "%Y-%m") AS mes,
                       COUNT(*) AS comprobantes, COALESCE(SUM(g.monto), 0) AS total
                FROM gastos g
                WHERE g.colegio_id = :cid AND g.estado = "registrado"';
        $params = [':cid' => $cid];
        if ($periodoId > 0) {
            $sql .= ' AND g.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        if ($desde !== '') {
            $sql .= ' AND g.fecha_gasto >= :desde';
            $params[':desde'] = $desde;
        }
        if ($hasta !== '') {
            $sql .= ' AND g.fecha_gasto <= :hasta';
            $params[':hasta'] = $hasta;
        }
        $sql .= ' GROUP BY mes ORDER BY mes';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Ejecución de gastos por categoría, para cruzarla con el presupuesto. */
    public static function consolidadoCategorias(
        int $cid,
        int $periodoId,
        string $desde,
        string $hasta
    ): array {
        $sql = 'SELECT categoria, COUNT(*) AS comprobantes, COALESCE(SUM(monto), 0) AS ejecutado
                FROM gastos
                WHERE colegio_id = :cid AND estado = "registrado"';
        $params = [':cid' => $cid];
        if ($periodoId > 0) {
            $sql .= ' AND periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        if ($desde !== '') {
            $sql .= ' AND fecha_gasto >= :desde';
            $params[':desde'] = $desde;
        }
        if ($hasta !== '') {
            $sql .= ' AND fecha_gasto <= :hasta';
            $params[':hasta'] = $hasta;
        }
        $sql .= ' GROUP BY categoria ORDER BY ejecutado DESC, categoria';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Comprobantes electrónicos por tipo y estado. */
    public static function consolidadoFacturacion(int $cid, string $desde, string $hasta): array
    {
        $sql = 'SELECT tipo, estado, COUNT(*) AS comprobantes, COALESCE(SUM(monto), 0) AS total
                FROM comprobantes_electronicos WHERE colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($desde !== '') {
            $sql .= ' AND fecha_emision >= :desde';
            $params[':desde'] = $desde;
        }
        if ($hasta !== '') {
            $sql .= ' AND fecha_emision <= :hasta';
            $params[':hasta'] = $hasta;
        }
        $sql .= ' GROUP BY tipo, estado ORDER BY tipo, estado';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function antiguedadCobranza(int $cid, ?int $periodoId, int $gradoId = 0): array
    {
        $sql = 'SELECT
                  a.dni,
                  CONCAT(a.apellidos, ", ", a.nombres) AS alumno,
                  CONCAT(gs.grado, " - ", gs.seccion) AS curso,
                  COALESCE((
                      SELECT MAX(CONCAT(ap.apellidos, ", ", ap.nombres))
                      FROM alumno_apoderado aa
                      INNER JOIN apoderados ap ON ap.id = aa.apoderado_id
                      WHERE aa.alumno_id = a.id AND aa.es_responsable_pago = 1
                        AND ap.colegio_id = c.colegio_id
                  ), "—") AS apoderado,
                  COALESCE(SUM(CASE WHEN co.fecha_vencimiento IS NULL OR co.fecha_vencimiento >= CURDATE()
                      THEN GREATEST(0, c.monto_final - COALESCE(p.pagado, 0)) ELSE 0 END), 0) AS corriente,
                  COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), co.fecha_vencimiento) BETWEEN 1 AND 30
                      THEN GREATEST(0, c.monto_final - COALESCE(p.pagado, 0)) ELSE 0 END), 0) AS d1_30,
                  COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), co.fecha_vencimiento) BETWEEN 31 AND 60
                      THEN GREATEST(0, c.monto_final - COALESCE(p.pagado, 0)) ELSE 0 END), 0) AS d31_60,
                  COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), co.fecha_vencimiento) BETWEEN 61 AND 90
                      THEN GREATEST(0, c.monto_final - COALESCE(p.pagado, 0)) ELSE 0 END), 0) AS d61_90,
                  COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), co.fecha_vencimiento) > 90
                      THEN GREATEST(0, c.monto_final - COALESCE(p.pagado, 0)) ELSE 0 END), 0) AS d90_mas,
                  COALESCE(SUM(GREATEST(0, c.monto_final - COALESCE(p.pagado, 0))), 0) AS total
                FROM cuentas_por_cobrar c
                INNER JOIN matriculas m ON m.id = c.matricula_id
                INNER JOIN alumnos a ON a.id = m.alumno_id
                INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                LEFT JOIN (
                    SELECT cuenta_id, SUM(monto_pagado) AS pagado
                    FROM pagos WHERE colegio_id = :cid_p
                    GROUP BY cuenta_id
                ) p ON p.cuenta_id = c.id
                WHERE c.colegio_id = :cid AND c.estado IN ("pendiente", "parcial")';
        $params = [':cid' => $cid, ':cid_p' => $cid];

        if ($periodoId !== null && $periodoId > 0) {
            $sql .= ' AND co.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        if ($gradoId > 0) {
            $sql .= ' AND m.grado_seccion_id = :gid';
            $params[':gid'] = $gradoId;
        }
        $sql .= ' GROUP BY a.id, a.dni, a.apellidos, a.nombres, gs.grado, gs.seccion, c.colegio_id
                  HAVING total > 0.01
                  ORDER BY total DESC, a.apellidos, a.nombres';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function recaudacionPorMetodo(
        int $cid,
        ?int $periodoId,
        string $metodo,
        string $desde,
        string $hasta
    ): array {
        $sql = 'SELECT p.metodo_pago, COUNT(p.id) AS operaciones,
                       COALESCE(SUM(p.monto_pagado), 0) AS total,
                       MIN(DATE(p.fecha_pago)) AS primera, MAX(DATE(p.fecha_pago)) AS ultima
                FROM pagos p
                INNER JOIN cuentas_por_cobrar c ON c.id = p.cuenta_id
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                WHERE p.colegio_id = :cid';
        $params = [':cid' => $cid];

        if ($periodoId !== null && $periodoId > 0) {
            $sql .= ' AND co.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        if ($metodo !== '' && $metodo !== 'todos') {
            $sql .= ' AND p.metodo_pago = :metodo';
            $params[':metodo'] = $metodo;
        }
        if ($desde !== '') {
            $sql .= ' AND DATE(p.fecha_pago) >= :desde';
            $params[':desde'] = $desde;
        }
        if ($hasta !== '') {
            $sql .= ' AND DATE(p.fecha_pago) <= :hasta';
            $params[':hasta'] = $hasta;
        }
        $sql .= ' GROUP BY p.metodo_pago ORDER BY total DESC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function morosidad(int $cid, ?int $periodoId, int $gradoId = 0): array
    {
        $sql = 'SELECT
                  a.id AS alumno_id, a.dni,
                  CONCAT(a.apellidos, ", ", a.nombres) AS alumno,
                  CONCAT(gs.grado, " - ", gs.seccion) AS curso,
                  MAX(CONCAT(ap.nombres, " ", ap.apellidos)) AS apoderado,
                  MAX(ap.telefono_whatsapp) AS whatsapp,
                  COUNT(c.id) AS cuentas_pendientes,
                  COALESCE(SUM(c.monto_final), 0) AS emitido,
                  COALESCE(SUM(COALESCE(p.pagado, 0)), 0) AS pagado,
                  COALESCE(SUM(GREATEST(0, c.monto_final - COALESCE(p.pagado, 0))), 0) AS saldo
                FROM cuentas_por_cobrar c
                INNER JOIN matriculas m ON m.id = c.matricula_id
                INNER JOIN alumnos a ON a.id = m.alumno_id
                INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                LEFT JOIN (
                    SELECT cuenta_id, SUM(monto_pagado) AS pagado
                    FROM pagos WHERE colegio_id = :cid_p
                    GROUP BY cuenta_id
                ) p ON p.cuenta_id = c.id
                LEFT JOIN alumno_apoderado aa ON aa.alumno_id = a.id AND aa.es_responsable_pago = 1
                LEFT JOIN apoderados ap ON ap.id = aa.apoderado_id AND ap.colegio_id = c.colegio_id
                WHERE c.colegio_id = :cid AND c.estado IN ("pendiente", "parcial")';
        $params = [':cid' => $cid, ':cid_p' => $cid];

        if ($periodoId !== null && $periodoId > 0) {
            $sql .= ' AND co.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        if ($gradoId > 0) {
            $sql .= ' AND m.grado_seccion_id = :gid';
            $params[':gid'] = $gradoId;
        }
        $sql .= ' GROUP BY a.id, a.dni, a.apellidos, a.nombres, gs.grado, gs.seccion
                  HAVING saldo > 0.01
                  ORDER BY saldo DESC, a.apellidos, a.nombres';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function asistenciaPorSeccion(int $cid, string $desde, string $hasta, int $gradoId = 0): array
    {
        $sql = 'SELECT
                  gs.id, n.nombre AS nivel,
                  CONCAT(gs.grado, " - ", gs.seccion) AS seccion,
                  COUNT(a.id) AS total,
                  SUM(a.estado = "puntual") AS puntuales,
                  SUM(a.estado = "tardanza") AS tardanzas,
                  SUM(a.estado = "falta") AS faltas,
                  SUM(a.estado = "justificada") AS justificadas
                FROM asistencias a
                INNER JOIN matriculas m ON m.id = a.matricula_id
                INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
                INNER JOIN niveles n ON n.id = gs.nivel_id
                WHERE a.colegio_id = :cid AND a.fecha BETWEEN :desde AND :hasta';
        $params = [':cid' => $cid, ':desde' => $desde, ':hasta' => $hasta];

        if ($gradoId > 0) {
            $sql .= ' AND gs.id = :gid';
            $params[':gid'] = $gradoId;
        }
        $sql .= ' GROUP BY gs.id, n.nombre, gs.grado, gs.seccion ORDER BY n.id, gs.grado, gs.seccion';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function asistenciaIncidencias(int $cid, string $desde, string $hasta, int $gradoId = 0): array
    {
        $sql = 'SELECT
                  al.dni, al.codigo_carnet,
                  CONCAT(al.apellidos, ", ", al.nombres) AS alumno,
                  CONCAT(gs.grado, " - ", gs.seccion) AS seccion,
                  SUM(a.estado = "puntual") AS puntuales,
                  SUM(a.estado = "tardanza") AS tardanzas,
                  SUM(a.estado = "falta") AS faltas,
                  SUM(a.estado = "justificada") AS justificadas,
                  COUNT(a.id) AS total
                FROM asistencias a
                INNER JOIN matriculas m ON m.id = a.matricula_id
                INNER JOIN alumnos al ON al.id = m.alumno_id
                INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
                WHERE a.colegio_id = :cid AND a.fecha BETWEEN :desde AND :hasta';
        $params = [':cid' => $cid, ':desde' => $desde, ':hasta' => $hasta];

        if ($gradoId > 0) {
            $sql .= ' AND gs.id = :gid';
            $params[':gid'] = $gradoId;
        }
        $sql .= ' GROUP BY al.id, al.dni, al.codigo_carnet, al.apellidos, al.nombres, gs.grado, gs.seccion
                  ORDER BY tardanzas DESC, faltas DESC, al.apellidos
                  LIMIT 50';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function ocupacionSecciones(int $cid, ?int $periodoId): array
    {
        $sql = 'SELECT
                  gs.id, n.nombre AS nivel, gs.grado, gs.seccion, gs.vacantes,
                  p.nombre AS periodo,
                  COUNT(CASE WHEN m.estado = "vigente" THEN 1 END) AS matriculados,
                  GREATEST(0, gs.vacantes - COUNT(CASE WHEN m.estado = "vigente" THEN 1 END)) AS libres
                FROM grados_secciones gs
                INNER JOIN niveles n ON n.id = gs.nivel_id
                INNER JOIN periodos_escolares p ON p.id = gs.periodo_id
                LEFT JOIN matriculas m ON m.grado_seccion_id = gs.id AND m.colegio_id = gs.colegio_id
                WHERE gs.colegio_id = :cid';
        $params = [':cid' => $cid];

        if ($periodoId !== null && $periodoId > 0) {
            $sql .= ' AND gs.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        $sql .= ' GROUP BY gs.id, n.nombre, gs.grado, gs.seccion, gs.vacantes, p.nombre, n.id
                  ORDER BY n.id, gs.grado, gs.seccion';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
