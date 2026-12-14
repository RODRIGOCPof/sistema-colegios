<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Notificacion;

/** Avisos por fecha de vencimiento (distinto del recordatorio por saldo). */
final class VencimientoService
{
    public static function vencidas(int $cid, ?int $periodoId = null): array
    {
        $sql = 'SELECT c.id AS cuenta_id, co.nombre AS concepto, co.fecha_vencimiento,
                       DATEDIFF(CURDATE(), co.fecha_vencimiento) AS dias_atraso,
                       a.id AS alumno_id, CONCAT(a.apellidos, ", ", a.nombres) AS alumno, a.dni,
                       CONCAT(gs.grado, " - ", gs.seccion) AS curso,
                       co.periodo_id,
                       ap.id AS apoderado_id, CONCAT(ap.apellidos, ", ", ap.nombres) AS apoderado,
                       ap.telefono_whatsapp,
                       c.monto_final, COALESCE(p.pagado, 0) AS pagado,
                       GREATEST(0, c.monto_final - COALESCE(p.pagado, 0)) AS saldo
                FROM cuentas_por_cobrar c
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                INNER JOIN matriculas m ON m.id = c.matricula_id
                INNER JOIN alumnos a ON a.id = m.alumno_id
                INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
                LEFT JOIN (
                    SELECT cuenta_id, SUM(monto_pagado) AS pagado
                    FROM pagos WHERE colegio_id = :cidp GROUP BY cuenta_id
                ) p ON p.cuenta_id = c.id
                LEFT JOIN alumno_apoderado aa ON aa.alumno_id = a.id AND aa.es_responsable_pago = 1
                LEFT JOIN apoderados ap ON ap.id = aa.apoderado_id AND ap.colegio_id = :cidap
                WHERE c.colegio_id = :cid
                  AND c.estado IN ("pendiente", "parcial")
                  AND co.fecha_vencimiento IS NOT NULL
                  AND co.fecha_vencimiento <= CURDATE()';
        $params = [':cidp' => $cid, ':cidap' => $cid, ':cid' => $cid];
        if ($periodoId !== null && $periodoId > 0) {
            $sql .= ' AND co.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        $sql .= ' HAVING saldo > 0.01 ORDER BY dias_atraso DESC, a.apellidos';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array{procesados:int,enviados:int,omitidos:int,fallidos:int,detalle:array} */
    public static function enviarAvisos(
        int $cid,
        int $dias = 7,
        bool $forzar = false,
        bool $dryRun = false
    ): array {
        $dias = max(1, $dias);
        $grupos = [];
        $sinTelefono = [];
        foreach (self::vencidas($cid) as $cuenta) {
            $apoId = (int) ($cuenta['apoderado_id'] ?? 0);
            $telefono = trim((string) $cuenta['telefono_whatsapp']);
            if ($apoId === 0 || $telefono === '') {
                $sinTelefono[$cuenta['alumno_id'] . '-' . (int) $cuenta['periodo_id']] = $cuenta['alumno'];
                continue;
            }
            $key = $apoId . '-' . (int) $cuenta['periodo_id'];
            if (!isset($grupos[$key])) {
                $grupos[$key] = [
                    'apoderado_id' => $apoId,
                    'telefono' => $telefono,
                    'periodo_id' => (int) $cuenta['periodo_id'],
                    'alumno_id' => (int) $cuenta['alumno_id'],
                    'alumno' => $cuenta['alumno'],
                    'alumnos' => [],
                    'cantidad' => 0,
                    'saldo' => 0.0,
                    'max_atraso' => 0,
                ];
            }
            $grupos[$key]['alumnos'][(int) $cuenta['alumno_id']] = $cuenta['alumno'];
            $grupos[$key]['cantidad']++;
            $grupos[$key]['saldo'] += (float) $cuenta['saldo'];
            $grupos[$key]['max_atraso'] = max($grupos[$key]['max_atraso'], (int) $cuenta['dias_atraso']);
        }

        $resultado = ['procesados' => 0, 'enviados' => 0, 'omitidos' => 0, 'fallidos' => 0, 'detalle' => []];
        foreach ($sinTelefono as $alumno) {
            $resultado['omitidos']++;
            $resultado['detalle'][] = ['alumno' => $alumno, 'motivo' => 'sin apoderado/WhatsApp'];
        }
        foreach ($grupos as $grupo) {
            $alumnos = array_values($grupo['alumnos']);
            $etiqueta = count($alumnos) > 1 ? implode(' / ', $alumnos) : $grupo['alumno'];

            if (!$forzar && MorosidadService::enviadoRecientemente(
                $cid, $grupo['apoderado_id'], $grupo['periodo_id'], $dias, 'vencimiento'
            )) {
                $resultado['omitidos']++;
                $resultado['detalle'][] = ['alumno' => $etiqueta, 'motivo' => 'ya notificado'];
                continue;
            }

            $mensaje = sprintf(
                "Aviso de vencimiento — %s\nCuentas vencidas: %d\nSaldo: %s\nDías de atraso: %d\nPor favor regulariza a la brevedad.",
                $etiqueta, $grupo['cantidad'], money(round($grupo['saldo'], 2)), $grupo['max_atraso']
            );

            if ($dryRun) {
                $resultado['procesados']++;
                $resultado['detalle'][] = ['alumno' => $etiqueta, 'motivo' => 'simulado'];
                continue;
            }

            $ok = NotifyService::emit($cid, 'notificacion:whatsapp', [
                'telefono' => $grupo['telefono'],
                'titulo' => 'Aviso de vencimiento',
                'mensaje' => $mensaje,
                'tipo' => 'vencimiento',
                'alumno' => $etiqueta,
            ]);

            Notificacion::create(
                $cid, $grupo['apoderado_id'], $grupo['alumno_id'], 'vencimiento',
                'Aviso de vencimiento', $mensaje,
                (string) env('WHATSAPP_PROVIDER', 'webhook') === 'meta' ? 'whatsapp' : 'webhook',
                $ok ? 'enviado' : 'fallido'
            );

            if ($ok) {
                MorosidadService::marcarEnvio($cid, $grupo['apoderado_id'], $grupo['periodo_id'], 'vencimiento');
                $resultado['enviados']++;
            } else {
                $resultado['fallidos']++;
            }
            $resultado['detalle'][] = ['alumno' => $etiqueta, 'motivo' => $ok ? 'enviado' : 'fallido'];
        }

        return $resultado;
    }
}
