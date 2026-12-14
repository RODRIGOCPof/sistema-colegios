<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CajaChica;
use App\Models\Gasto;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** Registro y anulación de gastos, con cargo automático a caja chica. */
final class GastoService
{
    /**
     * Registra un gasto y, si se indica caja chica, descuenta el monto del fondo.
     * Todo ocurre en una transacción con la caja bloqueada.
     */
    public static function registrar(int $cid, array $data, int $usuarioId): int
    {
        $monto = round((float) ($data['monto'] ?? 0), 2);
        if ($monto <= 0) {
            throw new InvalidArgumentException('El monto debe ser mayor a cero.');
        }

        $cajaId = (int) ($data['caja_chica_id'] ?? 0);
        $data['usuario_id'] = $usuarioId;
        $data['monto'] = $monto;

        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($cajaId > 0) {
                $saldo = CajaChica::saldoBloqueado($cid, $cajaId);
                if ($monto > $saldo + 0.001) {
                    throw new RuntimeException(
                        'Saldo insuficiente en la caja chica: disponible ' . money($saldo) . '.'
                    );
                }
            }

            PresupuestoService::validarDisponible(
                $cid,
                (int) ($data['periodo_id'] ?? 0),
                (string) ($data['categoria'] ?? ''),
                $monto
            );

            $gastoId = Gasto::create($cid, $data);

            if ($cajaId > 0) {
                $descripcion = mb_substr(
                    $data['categoria'] . ' · ' . $data['descripcion'],
                    0,
                    180
                );
                CajaChica::registrarMovimiento(
                    $cid,
                    $cajaId,
                    $usuarioId,
                    'egreso',
                    $monto,
                    $descripcion,
                    (string) $data['fecha_gasto'],
                    $gastoId
                );
            }

            $pdo->commit();
            return $gastoId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Anula un gasto. Si salió de una caja chica, devuelve el monto como ingreso
     * de reversión; nunca se borra el movimiento original.
     */
    public static function anular(int $cid, int $gastoId, int $usuarioId, string $motivo): void
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new InvalidArgumentException('Indica el motivo de la anulación.');
        }
        $motivo = mb_substr($motivo, 0, 255);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $gasto = Gasto::findForUpdate($cid, $gastoId);
            if ($gasto === null) {
                throw new RuntimeException('El gasto no existe o no pertenece a este colegio.');
            }
            if ($gasto['estado'] === 'anulado') {
                throw new RuntimeException('El gasto ya está anulado.');
            }

            if (!Gasto::anular($cid, $gastoId, $usuarioId, $motivo)) {
                throw new RuntimeException('No se pudo anular el gasto.');
            }

            $cajaId = (int) ($gasto['caja_chica_id'] ?? 0);
            if ($cajaId > 0) {
                $egreso = CajaChica::egresoDeGasto($cid, $gastoId);
                if ($egreso !== null) {
                    CajaChica::registrarMovimiento(
                        $cid,
                        $cajaId,
                        $usuarioId,
                        'ingreso',
                        (float) $egreso['monto'],
                        mb_substr('Anulación gasto #' . $gastoId . ' · ' . $motivo, 0, 180),
                        date('Y-m-d')
                    );
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
