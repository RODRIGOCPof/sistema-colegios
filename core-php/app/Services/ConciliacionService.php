<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Conciliacion;
use InvalidArgumentException;
use RuntimeException;

/** Detecta anomalías de cobranza y registra su revisión. */
final class ConciliacionService
{
    public const TIPOS = [
        'duplicado'           => 'Pago duplicado',
        'operacion_repetida'  => 'Operación repetida',
        'sobrepago'           => 'Sobrepago',
        'estado_inconsistente' => 'Estado inconsistente',
    ];

    public const SEVERIDAD = [
        'duplicado'           => 'alta',
        'operacion_repetida'  => 'alta',
        'sobrepago'           => 'media',
        'estado_inconsistente' => 'media',
    ];

    /** @return array<int,array<string,mixed>> */
    public static function anomalias(int $cid, string $tipo = 'todos', string $estado = 'pendientes'): array
    {
        $revisiones = Conciliacion::revisiones($cid);
        $items = [];

        foreach (Conciliacion::duplicados($cid) as $row) {
            $pagos = (int) $row['pagos'];
            $monto = (float) $row['monto_pagado'];
            $items[] = self::item([
                'clave'     => sha1('duplicado:' . $row['cuenta_id'] . ':' . $row['fecha'] . ':' .
                                    number_format($monto, 2, '.', '') . ':' . $row['metodo_pago']),
                'tipo'      => 'duplicado',
                'detalle'   => sprintf(
                    '%d pagos de %s el %s vía %s (pagos #%s).',
                    $pagos, money($monto), $row['fecha'], self::metodo($row['metodo_pago']), $row['pago_ids']
                ),
                'alumno'    => $row['alumno'],
                'dni'       => $row['dni'],
                'curso'     => $row['curso'],
                'concepto'  => $row['concepto'],
                'cuenta_id' => (int) $row['cuenta_id'],
                'monto'     => round($monto * max(0, $pagos - 1), 2),
                'referencia' => 'Cuenta #' . $row['cuenta_id'] . ' · Pagos #' . $row['pago_ids'],
                'fecha'     => (string) $row['fecha'],
            ], $revisiones);
        }

        foreach (Conciliacion::operacionesRepetidas($cid) as $row) {
            $items[] = self::item([
                'clave'     => sha1('operacion_repetida:' . $row['numero_operacion']),
                'tipo'      => 'operacion_repetida',
                'detalle'   => sprintf(
                    'La operación %s aparece en %d pagos por %s: %s.',
                    $row['numero_operacion'], (int) $row['pagos'], money($row['total']), $row['detalle']
                ),
                'alumno'    => 'Varios',
                'dni'       => '',
                'curso'     => '',
                'concepto'  => 'Pagos #' . $row['pago_ids'],
                'cuenta_id' => 0,
                'monto'     => (float) $row['total'],
                'referencia' => 'Operación ' . $row['numero_operacion'],
                'fecha'     => (string) $row['ultima'],
            ], $revisiones);
        }

        foreach (Conciliacion::sobrepagos($cid) as $row) {
            $items[] = self::item([
                'clave'     => sha1('sobrepago:' . $row['cuenta_id']),
                'tipo'      => 'sobrepago',
                'detalle'   => sprintf(
                    'Pagado %s sobre un total de %s (exceso %s).',
                    money($row['pagado']), money($row['monto_final']), money($row['exceso'])
                ),
                'alumno'    => $row['alumno'],
                'dni'       => $row['dni'],
                'curso'     => $row['curso'],
                'concepto'  => $row['concepto'],
                'cuenta_id' => (int) $row['cuenta_id'],
                'monto'     => (float) $row['exceso'],
                'referencia' => 'Cuenta #' . $row['cuenta_id'],
                'fecha'     => (string) $row['ultima'],
            ], $revisiones);
        }

        foreach (Conciliacion::estadosInconsistentes($cid) as $row) {
            $pagado = (float) $row['pagado'];
            $detalle = $row['estado'] === 'pagado'
                ? sprintf(
                    'Cuenta marcada como pagada pero tiene saldo de %s (pagado %s de %s).',
                    money($row['saldo']), money($pagado), money($row['monto_final'])
                )
                : sprintf(
                    'Cuenta en estado «%s» con saldo %s; debería marcarse como pagada.',
                    $row['estado'], money($row['saldo'])
                );

            $items[] = self::item([
                'clave'     => sha1('estado_inconsistente:' . $row['cuenta_id'] . ':' . $row['estado']),
                'tipo'      => 'estado_inconsistente',
                'detalle'   => $detalle,
                'alumno'    => $row['alumno'],
                'dni'       => $row['dni'],
                'curso'     => $row['curso'],
                'concepto'  => $row['concepto'],
                'cuenta_id' => (int) $row['cuenta_id'],
                'monto'     => (float) $row['saldo'],
                'referencia' => 'Cuenta #' . $row['cuenta_id'],
                'fecha'     => '',
            ], $revisiones);
        }

        if ($tipo !== 'todos' && array_key_exists($tipo, self::TIPOS)) {
            $items = array_values(array_filter($items, static fn(array $a): bool => $a['tipo'] === $tipo));
        }
        if ($estado === 'pendientes') {
            $items = array_values(array_filter($items, static fn(array $a): bool => !$a['revisado']));
        } elseif ($estado === 'revisadas') {
            $items = array_values(array_filter($items, static fn(array $a): bool => $a['revisado']));
        }

        usort($items, static function (array $a, array $b): int {
            if ($a['revisado'] !== $b['revisado']) {
                return $a['revisado'] ? 1 : -1;
            }
            $orden = ['alta' => 0, 'media' => 1];
            if ($orden[$a['severidad']] !== $orden[$b['severidad']]) {
                return $orden[$a['severidad']] <=> $orden[$b['severidad']];
            }
            return strcmp((string) $b['fecha'], (string) $a['fecha']);
        });

        return $items;
    }

    /** @return array{total:int,pendientes:int,revisadas:int,cuentas:int,por_tipo:array<string,int>} */
    public static function resumen(int $cid): array
    {
        $todas = self::anomalias($cid, 'todos', 'todas');
        $resumen = [
            'total'      => count($todas),
            'pendientes' => 0,
            'revisadas'  => 0,
            'cuentas'    => [],
            'por_tipo'   => array_fill_keys(array_keys(self::TIPOS), 0),
        ];
        foreach ($todas as $a) {
            $a['revisado'] ? $resumen['revisadas']++ : $resumen['pendientes']++;
            $resumen['por_tipo'][$a['tipo']]++;
            if ($a['cuenta_id'] > 0) {
                $resumen['cuentas'][$a['cuenta_id']] = true;
            }
        }
        $resumen['cuentas'] = count($resumen['cuentas']);
        return $resumen;
    }

    public static function revisar(int $cid, string $clave, string $tipo, int $usuarioId, string $nota): void
    {
        if (!array_key_exists($tipo, self::TIPOS)) {
            throw new InvalidArgumentException('Tipo de anomalía no válido.');
        }
        if (!preg_match('/^[a-f0-9]{40}$/', $clave)) {
            throw new InvalidArgumentException('Clave de anomalía no válida.');
        }

        $encontrada = null;
        foreach (self::anomalias($cid, 'todos', 'todas') as $a) {
            if (hash_equals($a['clave'], $clave)) {
                $encontrada = $a;
                break;
            }
        }
        if ($encontrada === null) {
            throw new RuntimeException('La anomalía ya no existe o no pertenece a este colegio.');
        }
        if (!hash_equals($encontrada['tipo'], $tipo)) {
            throw new InvalidArgumentException('El tipo no coincide con la anomalía.');
        }

        $nota = trim($nota);
        $nota = function_exists('mb_substr') ? mb_substr($nota, 0, 255) : substr($nota, 0, 255);
        Conciliacion::marcarRevisado($cid, $clave, $tipo, $usuarioId, $nota);
    }

    private static function item(array $base, array $revisiones): array
    {
        $base['etiqueta'] = self::TIPOS[$base['tipo']];
        $base['severidad'] = self::SEVERIDAD[$base['tipo']];
        $base['monto'] = round((float) $base['monto'], 2);
        $base['monto_etiqueta'] = money($base['monto']);
        $base['revisado'] = false;
        $base['revisado_en'] = null;
        $base['revisor'] = null;
        $base['nota'] = null;

        if (isset($revisiones[$base['clave']])) {
            $r = $revisiones[$base['clave']];
            $base['revisado'] = true;
            $base['revisado_en'] = $r['revisado_en'];
            $base['revisor'] = $r['revisor'];
            $base['nota'] = $r['nota'];
        }

        return $base;
    }

    private static function metodo(string $metodo): string
    {
        return match ($metodo) {
            'efectivo' => 'Efectivo',
            'yape_plin' => 'Yape / Plin',
            'transferencia' => 'Transferencia',
            'tarjeta' => 'Tarjeta',
            default => ucfirst($metodo),
        };
    }
}
