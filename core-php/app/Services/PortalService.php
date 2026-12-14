<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Alumno;
use App\Models\Apoderado;
use App\Models\Nota;

/** Consultas del portal del apoderado: siempre filtradas por su vínculo real con el alumno. */
final class PortalService
{
    public static function hijos(int $cid, int $apoderadoId): array
    {
        return Apoderado::hijos($cid, $apoderadoId);
    }

    public static function alumno(int $cid, int $apoderadoId, int $alumnoId): ?array
    {
        if (!Apoderado::vinculadoAAlumno($cid, $apoderadoId, $alumnoId)) {
            return null;
        }
        return Alumno::find($alumnoId);
    }

    public static function cuentas(int $cid, int $apoderadoId, int $alumnoId): array
    {
        if (!Apoderado::vinculadoAAlumno($cid, $apoderadoId, $alumnoId)) {
            return [];
        }
        $stmt = db()->prepare(
            'SELECT c.id, co.nombre AS concepto, c.monto_original, c.descuento_beca, c.monto_final,
                    c.estado, co.fecha_vencimiento,
                    (SELECT COALESCE(SUM(p.monto_pagado),0) FROM pagos p WHERE p.cuenta_id = c.id) AS pagado
             FROM cuentas_por_cobrar c
             INNER JOIN matriculas m ON m.id = c.matricula_id
             INNER JOIN conceptos_pago co ON co.id = c.concepto_id
             WHERE c.colegio_id = :cid AND m.alumno_id = :a AND m.estado = "vigente"
             ORDER BY c.id DESC'
        );
        $stmt->execute([':cid' => $cid, ':a' => $alumnoId]);
        return $stmt->fetchAll();
    }

    public static function asistencias(int $cid, int $apoderadoId, int $alumnoId, int $limit = 30): array
    {
        if (!Apoderado::vinculadoAAlumno($cid, $apoderadoId, $alumnoId)) {
            return [];
        }
        $stmt = db()->prepare(
            'SELECT a.fecha, a.hora_ingreso, a.estado, a.observacion,
                    CONCAT(gs.grado, " - ", gs.seccion) AS curso
             FROM asistencias a
             INNER JOIN matriculas m ON m.id = a.matricula_id
             INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
             WHERE a.colegio_id = :cid AND m.alumno_id = :a
             ORDER BY a.fecha DESC, a.hora_ingreso DESC LIMIT :lim'
        );
        $stmt->bindValue(':cid', $cid, \PDO::PARAM_INT);
        $stmt->bindValue(':a', $alumnoId, \PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array{cursos:array,asistencia:array,matricula:array}|null */
    public static function boletin(int $cid, int $apoderadoId, int $alumnoId): ?array
    {
        if (!Apoderado::vinculadoAAlumno($cid, $apoderadoId, $alumnoId)) {
            return null;
        }
        $stmt = db()->prepare(
            'SELECT id FROM matriculas
             WHERE colegio_id = :cid AND alumno_id = :a AND estado = "vigente" ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':a' => $alumnoId]);
        $matriculaId = (int) $stmt->fetchColumn();
        if ($matriculaId === 0) {
            return null;
        }
        return Nota::boletinDeMatricula($cid, $matriculaId);
    }

    public static function resumen(int $cid, int $apoderadoId): array
    {
        $hijos = self::hijos($cid, $apoderadoId);
        $out = [];
        foreach ($hijos as $hijo) {
            $cuentas = self::cuentas($cid, $apoderadoId, (int) $hijo['id']);
            $saldo = 0.0;
            $pendientes = 0;
            foreach ($cuentas as $cuenta) {
                $resto = max(0, (float) $cuenta['monto_final'] - (float) $cuenta['pagado']);
                $saldo += $resto;
                if ($resto > 0.01) {
                    $pendientes++;
                }
            }
            $stmt = db()->prepare(
                'SELECT COUNT(*) AS total, SUM(a.estado = "tardanza") AS tardanzas
                 FROM asistencias a INNER JOIN matriculas m ON m.id = a.matricula_id
                 WHERE a.colegio_id = :cid AND m.alumno_id = :a AND a.fecha >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)'
            );
            $stmt->execute([':cid' => $cid, ':a' => $hijo['id']]);
            $asist = $stmt->fetch() ?: [];

            $out[] = [
                'alumno' => $hijo,
                'pendientes' => $pendientes,
                'saldo' => round($saldo, 2),
                'asistencias' => (int) ($asist['total'] ?? 0),
                'tardanzas' => (int) ($asist['tardanzas'] ?? 0),
            ];
        }
        return $out;
    }
}
