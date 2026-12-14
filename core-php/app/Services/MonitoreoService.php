<?php

declare(strict_types=1);

namespace App\Services;

/** Métricas y estado de salud para el panel de monitoreo. */
final class MonitoreoService
{
    public static function dbStatus(): array
    {
        try {
            $version = db()->query('SELECT VERSION()')->fetchColumn();
            return ['ok' => true, 'version' => (string) $version, 'error' => ''];
        } catch (\Throwable $e) {
            return ['ok' => false, 'version' => '', 'error' => $e->getMessage()];
        }
    }

    public static function nodeStatus(): array
    {
        $url = rtrim((string) env('NODE_INTERNAL_URL', 'http://127.0.0.1:3001'), '/') . '/health';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 2,
                CURLOPT_CONNECTTIMEOUT => 1,
            ]);
            $response = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            if ($response === false || $status < 200 || $status >= 300) {
                return ['ok' => false, 'data' => null, 'error' => $error ?: "HTTP {$status}"];
            }
            $data = json_decode((string) $response, true);
            return ['ok' => is_array($data), 'data' => is_array($data) ? $data : null, 'error' => ''];
        }

        $context = stream_context_create(['http' => ['timeout' => 2, 'ignore_errors' => true]]);
        $response = @file_get_contents($url, false, $context);
        $data = $response !== false ? json_decode($response, true) : null;
        return ['ok' => is_array($data), 'data' => is_array($data) ? $data : null, 'error' => $data === null ? 'sin respuesta' : ''];
    }

    public static function metricas(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT
               (SELECT COUNT(*) FROM alumnos WHERE colegio_id = :c1 AND estado = "activo") AS alumnos,
               (SELECT COUNT(*) FROM matriculas WHERE colegio_id = :c2 AND estado = "vigente") AS matriculas,
               (SELECT COUNT(*) FROM cuentas_por_cobrar WHERE colegio_id = :c3 AND estado IN ("pendiente","parcial")) AS cuentas_pendientes,
               (SELECT COUNT(*) FROM asistencias WHERE colegio_id = :c4 AND fecha = CURDATE()) AS asistencias_hoy,
               (SELECT COUNT(*) FROM notificaciones WHERE colegio_id = :c5 AND DATE(creado_en) = CURDATE()) AS notificaciones_hoy'
        );
        $stmt->execute([
            ':c1' => $cid, ':c2' => $cid, ':c3' => $cid, ':c4' => $cid, ':c5' => $cid,
        ]);
        $row = $stmt->fetch() ?: [];

        $stmt = db()->prepare(
            'SELECT COALESCE(SUM(GREATEST(0, c.monto_final - COALESCE(p.pagado,0))),0) AS saldo
             FROM cuentas_por_cobrar c
             LEFT JOIN (SELECT cuenta_id, SUM(monto_pagado) pagado FROM pagos WHERE colegio_id = :cp GROUP BY cuenta_id) p
               ON p.cuenta_id = c.id
             WHERE c.colegio_id = :c AND c.estado IN ("pendiente","parcial")'
        );
        $stmt->execute([':cp' => $cid, ':c' => $cid]);

        return [
            'alumnos' => (int) ($row['alumnos'] ?? 0),
            'matriculas' => (int) ($row['matriculas'] ?? 0),
            'cuentas_pendientes' => (int) ($row['cuentas_pendientes'] ?? 0),
            'saldo' => (float) $stmt->fetchColumn(),
            'asistencias_hoy' => (int) ($row['asistencias_hoy'] ?? 0),
            'notificaciones_hoy' => (int) ($row['notificaciones_hoy'] ?? 0),
        ];
    }

    public static function actividad(int $cid, int $limit = 12): array
    {
        $stmt = db()->prepare(
            '(SELECT n.creado_en AS fecha, n.titulo AS titulo, CONCAT("notificacion:", n.tipo) AS evento,
                     n.estado AS detalle FROM notificaciones n WHERE n.colegio_id = :c)
             UNION ALL
             (SELECT CONCAT(a.fecha, " ", a.hora_ingreso) AS fecha,
                     CONCAT(al.apellidos, ", ", al.nombres) AS titulo, "asistencia:nueva" AS evento,
                     a.estado AS detalle
              FROM asistencias a
              INNER JOIN matriculas m ON m.id = a.matricula_id
              INNER JOIN alumnos al ON al.id = m.alumno_id
              WHERE a.colegio_id = :c2)
             ORDER BY fecha DESC LIMIT :lim'
        );
        $stmt->bindValue(':c', $cid, \PDO::PARAM_INT);
        $stmt->bindValue(':c2', $cid, \PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
