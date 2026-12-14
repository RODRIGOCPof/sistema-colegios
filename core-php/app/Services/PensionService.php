<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Beca;
use App\Models\ConceptoPago;
use App\Models\Cuenta;
use App\Models\Matricula;

/**
 * Generación automática de pensiones.
 * Por cada matrícula vigente crea una cuenta por concepto de pago del periodo,
 * descontando las becas activas del alumno. Nunca duplica cuentas existentes.
 */
final class PensionService
{
    public static function generarMatricula(int $cid, int $matriculaId): array
    {
        $matricula = Matricula::find($cid, $matriculaId);
        if ($matricula === null || $matricula['estado'] !== 'vigente') {
            throw new \RuntimeException('La matrícula no existe o no está vigente.');
        }

        db()->beginTransaction();
        try {
            $resultado = self::generarUna($cid, $matricula);
            db()->commit();
            return $resultado;
        } catch (\Throwable $e) {
            db()->rollBack();
            throw $e;
        }
    }

    /** Genera las cuentas de una matrícula usando la transacción abierta por el llamador. */
    public static function generarDentroDeTransaccion(int $cid, int $matriculaId): array
    {
        $matricula = Matricula::find($cid, $matriculaId);
        if ($matricula === null || $matricula['estado'] !== 'vigente') {
            throw new \RuntimeException('La matrícula no existe o no está vigente.');
        }
        return self::generarUna($cid, $matricula);
    }

    public static function generarPeriodo(int $cid, int $periodoId): array
    {
        $matriculas = Matricula::vigentesPorPeriodo($cid, $periodoId);

        db()->beginTransaction();
        try {
            $total = ['matriculas' => 0, 'creadas' => 0, 'omitidas' => 0, 'monto' => 0.0];
            foreach ($matriculas as $matricula) {
                $r = self::generarUna($cid, $matricula);
                $total['matriculas']++;
                $total['creadas'] += $r['creadas'];
                $total['omitidas'] += $r['omitidas'];
                $total['monto'] += $r['monto'];
            }
            db()->commit();
            $total['monto'] = round($total['monto'], 2);
            return $total;
        } catch (\Throwable $e) {
            db()->rollBack();
            throw $e;
        }
    }

    /** Debe ejecutarse dentro de una transacción. */
    private static function generarUna(int $cid, array $matricula): array
    {
        $periodoId = (int) $matricula['periodo_id'];
        $alumnoId = (int) $matricula['alumno_id'];
        $conceptos = ConceptoPago::all($cid, $periodoId);
        $becas = Beca::activasDeAlumno($cid, $alumnoId, $periodoId);

        $creadas = 0;
        $omitidas = 0;
        $monto = 0.0;

        foreach ($conceptos as $concepto) {
            if (Cuenta::exists($cid, (int) $matricula['id'], (int) $concepto['id'])) {
                $omitidas++;
                continue;
            }

            $original = (float) $concepto['monto'];
            $descuento = self::calcularDescuento($original, $becas);
            Cuenta::create($cid, (int) $matricula['id'], (int) $concepto['id'], $original, $descuento);
            $creadas++;
            $monto += round($original - $descuento, 2);
        }

        return ['creadas' => $creadas, 'omitidas' => $omitidas, 'monto' => round($monto, 2)];
    }

    private static function calcularDescuento(float $monto, array $becas): float
    {
        $descuento = 0.0;
        foreach ($becas as $beca) {
            if ($beca['tipo'] === 'porcentaje') {
                $descuento += $monto * ((float) $beca['valor'] / 100);
            } else {
                $descuento += (float) $beca['valor'];
            }
        }
        return round(min($monto, $descuento), 2);
    }
}
