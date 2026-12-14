<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Pdf;
use App\Models\Facturacion;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** Emisión, anulación y verificación de comprobantes electrónicos. */
final class FacturacionService
{
    public static function crearSerie(int $cid, string $tipo, string $serie): int
    {
        if (!array_key_exists($tipo, Facturacion::TIPOS)) {
            throw new InvalidArgumentException('Tipo de comprobante no válido.');
        }
        $serie = strtoupper(trim($serie));
        if (!preg_match('/^[A-Z0-9]{1,10}$/', $serie)) {
            throw new InvalidArgumentException('La serie debe tener entre 1 y 10 letras o números.');
        }
        if (Facturacion::serieExiste($cid, $tipo, $serie)) {
            throw new RuntimeException('Esa serie ya existe para este tipo de comprobante.');
        }

        return Facturacion::createSerie($cid, $tipo, $serie);
    }

    public static function toggleSerie(int $cid, int $serieId): void
    {
        $serie = Facturacion::findSerie($cid, $serieId);
        if ($serie === null) {
            throw new RuntimeException('Serie no encontrada en este colegio.');
        }
        Facturacion::setSerieActiva($cid, $serieId, !(bool) $serie['activo']);
    }

    /**
     * Emite un comprobante desde un pago. El correlativo se reserva con la serie
     * bloqueada; la firma HMAC permite verificar que el comprobante no cambió.
     */
    public static function emitir(int $cid, int $pagoId, string $tipo): int
    {
        if (!array_key_exists($tipo, Facturacion::TIPOS)) {
            throw new InvalidArgumentException('Tipo de comprobante no válido.');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $bloqueado = Facturacion::pagoBloqueado($cid, $pagoId);
            if ($bloqueado === null) {
                throw new RuntimeException('El pago no existe o no pertenece a este colegio.');
            }
            if (Facturacion::facturado($pagoId)) {
                throw new RuntimeException('Este pago ya tiene un comprobante electrónico.');
            }

            $pago = Facturacion::pago($cid, $pagoId);
            if ($pago === null) {
                throw new RuntimeException('No se pudo obtener el detalle del pago.');
            }

            Facturacion::ensureSerie($cid, $tipo);
            $serie = Facturacion::serieActiva($cid, $tipo, true);
            if ($serie === null) {
                throw new RuntimeException('No hay una serie activa para ' . Facturacion::TIPOS[$tipo] . '.');
            }
            $reservado = Facturacion::nextCorrelativo($cid, (int) $serie['id']);

            $numero = $reservado['serie'] . '-' . str_pad((string) $reservado['correlativo'], 8, '0', STR_PAD_LEFT);
            $clienteDoc = trim((string) ($pago['apoderado_dni'] ?? ''));
            $clienteNombre = trim((string) ($pago['apoderado'] ?? ''));
            if ($clienteDoc === '') {
                $clienteDoc = (string) $pago['alumno_dni'];
            }
            if ($clienteNombre === '') {
                $clienteNombre = (string) $pago['alumno'];
            }

            $datos = [
                'colegio_id'        => $cid,
                'serie_id'          => (int) $serie['id'],
                'pago_id'           => $pagoId,
                'tipo'              => $tipo,
                'serie'             => $reservado['serie'],
                'correlativo'       => $reservado['correlativo'],
                'numero'            => $numero,
                'cliente_documento' => mb_substr($clienteDoc, 0, 15),
                'cliente_nombre'    => mb_substr($clienteNombre, 0, 150),
                'fecha_emision'     => date('Y-m-d'),
                'monto'             => (float) $pago['monto_pagado'],
                'moneda'            => 'PEN',
                'estado'            => 'emitido',
                'firma'             => '',
                'proveedor'         => 'simulado',
                'respuesta'         => 'SIMULADO-OK',
            ];
            $datos['firma'] = Facturacion::firma($datos);

            $id = Facturacion::insert($datos);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function anular(int $cid, int $comprobanteId, int $usuarioId, string $motivo): void
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new InvalidArgumentException('Indica el motivo de la anulación.');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $comprobante = Facturacion::findForUpdate($cid, $comprobanteId);
            if ($comprobante === null) {
                throw new RuntimeException('Comprobante no encontrado en este colegio.');
            }
            if ($comprobante['estado'] !== 'emitido') {
                throw new RuntimeException('El comprobante ya está anulado.');
            }
            if (!Facturacion::anular($cid, $comprobanteId, $usuarioId, mb_substr($motivo, 0, 255))) {
                throw new RuntimeException('No se pudo anular el comprobante.');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function verificar(int $cid, int $comprobanteId): bool
    {
        $comprobante = Facturacion::find($cid, $comprobanteId);
        if ($comprobante === null) {
            throw new RuntimeException('Comprobante no encontrado en este colegio.');
        }
        return Facturacion::firmaValida($comprobante);
    }

    public static function renderPdf(Pdf $pdf, array $f): void
    {
        $pdf->heading('Comprobante ' . ucfirst((string) $f['tipo']) . ' N° ' . $f['numero']);
        $pdf->note(
            trim((string) $f['colegio']) . ' · RUC ' . (string) ($f['ruc'] ?: '—')
            . ' · Moneda ' . strtoupper((string) $f['moneda'])
        );

        $pdf->table(
            ['Cliente', 'Documento', 'Fecha', 'Pago N°', 'Monto'],
            [[
                $f['cliente_nombre'],
                $f['cliente_documento'],
                $f['fecha_emision'],
                '#' . $f['pago_id'],
                money($f['monto']),
            ]],
            [170, 85, 80, 70, 85],
            16
        );

        $pdf->note('Firma HMAC: ' . substr((string) $f['firma'], 0, 40) . '…');
        $pdf->note('Proveedor: ' . $f['proveedor'] . ' · Respuesta: ' . (string) ($f['respuesta'] ?: '—'));
        $pdf->note($f['estado'] === 'anulado'
            ? 'ANULADO — ' . (string) $f['motivo_anulacion']
            : 'Comprobante emitido correctamente.');
        $pdf->spacer(6);
    }
}
