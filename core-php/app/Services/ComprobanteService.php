<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Pdf;

/** Dibuja comprobantes de pago dentro de un PDF. */
final class ComprobanteService
{
    public static function render(Pdf $pdf, array $pago): void
    {
        $numero = str_pad((string) $pago['id'], 6, '0', STR_PAD_LEFT);
        $pdf->heading('Comprobante de pago N° ' . $numero);
        $pdf->note(trim((string) $pago['colegio']) . ' · RUC ' . (string) ($pago['ruc'] ?: '—'));

        $pdf->table(
            ['Concepto', 'Alumno', 'DNI', 'Periodo', 'Método', 'Operación', 'Fecha', 'Monto'],
            [[
                $pago['concepto'],
                $pago['alumno'],
                $pago['dni'],
                $pago['periodo'],
                str_replace('_', ' / ', ucfirst((string) $pago['metodo_pago'])),
                $pago['numero_operacion'] ?: '—',
                substr((string) $pago['fecha_pago'], 0, 16),
                money($pago['monto_pagado']),
            ]],
            [140, 140, 65, 95, 75, 85, 75, 85],
            16
        );

        $pdf->note('Atendido por: ' . $pago['cajero'] . ' · Gracias por su pago.');
        $pdf->spacer(6);
    }
}
