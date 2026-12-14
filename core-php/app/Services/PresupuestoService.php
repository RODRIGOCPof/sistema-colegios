<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Presupuesto;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** Altas, edición y control de ejecución de presupuestos por partidas. */
final class PresupuestoService
{
    public static function crear(int $cid, int $periodoId, string $nombre, string $descripcion): int
    {
        $nombre = trim($nombre);
        if ($nombre === '') {
            throw new InvalidArgumentException('Indica el nombre del presupuesto.');
        }
        if (mb_strlen($nombre) > 80) {
            throw new InvalidArgumentException('El nombre no puede superar 80 caracteres.');
        }
        if ($periodoId <= 0) {
            throw new InvalidArgumentException('Selecciona un periodo válido.');
        }
        if (Presupuesto::nombreExiste($cid, $periodoId, $nombre)) {
            throw new RuntimeException('Ya existe un presupuesto con ese nombre en el periodo.');
        }

        return Presupuesto::create($cid, $periodoId, $nombre, trim($descripcion));
    }

    public static function addPartida(
        int $cid,
        int $presupuestoId,
        string $categoria,
        float $monto,
        string $notas
    ): int {
        if ($monto <= 0) {
            throw new InvalidArgumentException('El monto de la partida debe ser mayor a cero.');
        }
        if (trim($categoria) === '') {
            throw new InvalidArgumentException('Selecciona una categoría.');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $presupuesto = self::borrador($cid, $presupuestoId);
            if (Presupuesto::partidaExiste($cid, $presupuestoId, $categoria)) {
                throw new RuntimeException('Esa categoría ya tiene una partida en este presupuesto.');
            }
            $id = Presupuesto::addPartida(
                $cid,
                (int) $presupuesto['id'],
                $categoria,
                $monto,
                $notas
            );
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function editarPartida(int $cid, int $partidaId, float $monto, string $notas): void
    {
        if ($monto <= 0) {
            throw new InvalidArgumentException('El monto de la partida debe ser mayor a cero.');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $partida = Presupuesto::findPartida($cid, $partidaId);
            if ($partida === null) {
                throw new RuntimeException('Partida no encontrada en este colegio.');
            }
            self::borrador($cid, (int) $partida['presupuesto_id']);
            if (!Presupuesto::updatePartida($cid, $partidaId, $monto, $notas)) {
                throw new RuntimeException('No se pudo actualizar la partida.');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function eliminarPartida(int $cid, int $partidaId): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $partida = Presupuesto::findPartida($cid, $partidaId);
            if ($partida === null) {
                throw new RuntimeException('Partida no encontrada en este colegio.');
            }
            self::borrador($cid, (int) $partida['presupuesto_id']);
            if (!Presupuesto::deletePartida($cid, $partidaId)) {
                throw new RuntimeException('No se pudo eliminar la partida.');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function aprobar(int $cid, int $presupuestoId, int $usuarioId): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            self::borrador($cid, $presupuestoId);
            if (Presupuesto::resumen($cid, $presupuestoId)['partidas'] === 0) {
                throw new RuntimeException('Agrega al menos una partida antes de aprobar.');
            }
            if (!Presupuesto::aprobar($cid, $presupuestoId, $usuarioId)) {
                throw new RuntimeException('No se pudo aprobar el presupuesto.');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function cerrar(int $cid, int $presupuestoId): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $presupuesto = Presupuesto::findForUpdate($cid, $presupuestoId);
            if ($presupuesto === null) {
                throw new RuntimeException('Presupuesto no encontrado en este colegio.');
            }
            if ($presupuesto['estado'] !== 'aprobado') {
                throw new RuntimeException('Solo se puede cerrar un presupuesto aprobado.');
            }
            if (!Presupuesto::cerrar($cid, $presupuestoId)) {
                throw new RuntimeException('No se pudo cerrar el presupuesto.');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function eliminar(int $cid, int $presupuestoId): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            self::borrador($cid, $presupuestoId);
            if (!Presupuesto::delete($cid, $presupuestoId)) {
                throw new RuntimeException('No se pudo eliminar el presupuesto.');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Bloquea la partida aprobada del periodo y categoria y verifica que quede
     * saldo suficiente. La ejecución se calcula con gastos registrados, por lo
     * que anular un gasto libera el monto automáticamente.
     */
    public static function validarDisponible(
        int $cid,
        int $periodoId,
        string $categoria,
        float $monto
    ): void {
        $partida = Presupuesto::activoPorCategoria($cid, $periodoId, $categoria, true);
        if ($partida === null) {
            return;
        }

        $disponible = round((float) $partida['monto_aprobado'] - (float) $partida['ejecutado'], 2);
        if ($monto > $disponible + 0.001) {
            throw new RuntimeException(
                'Presupuesto insuficiente en ' . $categoria . ' (' . $partida['nombre']
                . '): disponible ' . money($disponible) . '.'
            );
        }
    }

    private static function borrador(int $cid, int $presupuestoId): array
    {
        $presupuesto = Presupuesto::findForUpdate($cid, $presupuestoId);
        if ($presupuesto === null) {
            throw new RuntimeException('Presupuesto no encontrado en este colegio.');
        }
        if ($presupuesto['estado'] !== 'borrador') {
            throw new RuntimeException('El presupuesto ya fue aprobado o cerrado; no se puede editar.');
        }
        return $presupuesto;
    }
}
