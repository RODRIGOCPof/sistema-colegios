<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Notificacion;

/** Recordatorios automáticos de deudas a apoderados. */
final class MorosidadService
{
    /** Deudores con saldo pendiente y apoderado responsable. */
    public static function deudores(int $cid, ?int $periodoId = null): array
    {
        $sql = 'SELECT a.id AS alumno_id, a.dni,
                       CONCAT(a.apellidos, ", ", a.nombres) AS alumno,
                       CONCAT(gs.grado, " - ", gs.seccion) AS curso,
                       m.periodo_id,
                       ap.id AS apoderado_id,
                       CONCAT(ap.apellidos, ", ", ap.nombres) AS apoderado,
                       ap.telefono_whatsapp,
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
                    FROM pagos WHERE colegio_id = :cidp GROUP BY cuenta_id
                ) p ON p.cuenta_id = c.id
                LEFT JOIN alumno_apoderado aa ON aa.alumno_id = a.id AND aa.es_responsable_pago = 1
                LEFT JOIN apoderados ap ON ap.id = aa.apoderado_id AND ap.colegio_id = :cidap
                WHERE c.colegio_id = :cid AND c.estado IN ("pendiente", "parcial")';
        $params = [':cidp' => $cid, ':cidap' => $cid, ':cid' => $cid];
        if ($periodoId !== null && $periodoId > 0) {
            $sql .= ' AND co.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        $sql .= ' GROUP BY a.id, a.dni, a.apellidos, a.nombres, gs.grado, gs.seccion,
                          m.periodo_id, ap.id, ap.apellidos, ap.nombres, ap.telefono_whatsapp
                  HAVING saldo > 0.01
                  ORDER BY saldo DESC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Envía recordatorios aplicando anti-spam por apoderado/periodo.
     *
     * @return array{procesados:int,enviados:int,omitidos:int,fallidos:int,detalle:array}
     */
    public static function enviarRecordatorios(
        int $cid,
        int $dias = 7,
        bool $forzar = false,
        bool $dryRun = false
    ): array {
        $dias = max(1, $dias);
        $deudores = self::deudores($cid);
        $resultado = ['procesados' => 0, 'enviados' => 0, 'omitidos' => 0, 'fallidos' => 0, 'detalle' => []];

        foreach ($deudores as $deudor) {
            $telefono = trim((string) ($deudor['telefono_whatsapp'] ?? ''));
            $apoderadoId = (int) ($deudor['apoderado_id'] ?? 0);
            $periodoId = (int) $deudor['periodo_id'];

            if ($telefono === '' || $apoderadoId === 0) {
                $resultado['omitidos']++;
                $resultado['detalle'][] = ['alumno' => $deudor['alumno'], 'motivo' => 'sin apoderado/WhatsApp'];
                continue;
            }

            if (!$forzar && self::enviadoRecientemente($cid, $apoderadoId, $periodoId, $dias)) {
                $resultado['omitidos']++;
                $resultado['detalle'][] = ['alumno' => $deudor['alumno'], 'motivo' => 'ya notificado'];
                continue;
            }

            $mensaje = sprintf(
                "Recordatorio de pago — %s (%s)\nCuentas pendientes: %d\nSaldo: %s\nGracias por regularizar su situación.",
                $deudor['alumno'], $deudor['curso'], (int) $deudor['cuentas_pendientes'], money($deudor['saldo'])
            );

            if ($dryRun) {
                $resultado['procesados']++;
                $resultado['detalle'][] = ['alumno' => $deudor['alumno'], 'motivo' => 'simulado', 'saldo' => money($deudor['saldo'])];
                continue;
            }

            $ok = NotifyService::emit($cid, 'notificacion:whatsapp', [
                'telefono' => $telefono,
                'titulo' => 'Recordatorio de pago',
                'mensaje' => $mensaje,
                'tipo' => 'morosidad',
                'alumno' => $deudor['alumno'],
            ]);

            Notificacion::create(
                $cid, $apoderadoId, (int) $deudor['alumno_id'], 'morosidad',
                'Recordatorio de pago', $mensaje,
                (string) env('WHATSAPP_PROVIDER', 'webhook') === 'meta' ? 'whatsapp' : 'webhook',
                $ok ? 'enviado' : 'fallido'
            );

            if ($ok) {
                self::marcarEnvio($cid, $apoderadoId, $periodoId);
                $resultado['enviados']++;
            } else {
                $resultado['fallidos']++;
            }
            $resultado['detalle'][] = ['alumno' => $deudor['alumno'], 'motivo' => $ok ? 'enviado' : 'fallido'];
        }

        return $resultado;
    }

    public static function enviadoRecientemente(
        int $cid,
        int $apoderadoId,
        int $periodoId,
        int $dias,
        string $tipo = 'morosidad'
    ): bool {
        $stmt = db()->prepare(
            'SELECT ultimo_envio FROM recordatorio_envios
             WHERE colegio_id = :cid AND apoderado_id = :ap AND periodo_id = :p AND tipo = :t LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':ap' => $apoderadoId, ':p' => $periodoId, ':t' => $tipo]);
        $ultimo = $stmt->fetchColumn();
        return $ultimo !== false && strtotime((string) $ultimo) > strtotime("-{$dias} days");
    }

    public static function marcarEnvio(
        int $cid,
        int $apoderadoId,
        int $periodoId,
        string $tipo = 'morosidad'
    ): void {
        $stmt = db()->prepare(
            'INSERT INTO recordatorio_envios (colegio_id, apoderado_id, periodo_id, tipo, ultimo_envio)
             VALUES (:cid, :ap, :p, :t, CURDATE())
             ON DUPLICATE KEY UPDATE ultimo_envio = CURDATE()'
        );
        $stmt->execute([':cid' => $cid, ':ap' => $apoderadoId, ':p' => $periodoId, ':t' => $tipo]);
    }
}
