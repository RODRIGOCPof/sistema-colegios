<?php

declare(strict_types=1);

namespace App\Models;

/** Series, comprobantes electrónicos y verificación de su firma. */
final class Facturacion
{
    public const TIPOS = ['boleta' => 'Boleta', 'factura' => 'Factura'];
    public const ESTADOS = ['emitido' => 'Emitido', 'anulado' => 'Anulado'];

    private static function pagoSelect(): string
    {
        return 'SELECT p.id, p.colegio_id, p.cuenta_id, p.monto_pagado, p.metodo_pago,
                       p.numero_operacion, p.fecha_pago,
                       CONCAT(a.apellidos, ", ", a.nombres) AS alumno, a.dni AS alumno_dni,
                       co.nombre AS concepto, pe.nombre AS periodo,
                       CONCAT(ap.apellidos, ", ", ap.nombres) AS apoderado, ap.dni AS apoderado_dni,
                       col.nombre AS colegio, col.ruc
                FROM pagos p
                INNER JOIN cuentas_por_cobrar c ON c.id = p.cuenta_id
                INNER JOIN matriculas m ON m.id = c.matricula_id
                INNER JOIN alumnos a ON a.id = m.alumno_id
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                INNER JOIN periodos_escolares pe ON pe.id = co.periodo_id
                INNER JOIN colegios col ON col.id = p.colegio_id
                LEFT JOIN alumno_apoderado aa
                       ON aa.alumno_id = a.id AND aa.es_responsable_pago = 1
                LEFT JOIN apoderados ap
                       ON ap.id = aa.apoderado_id AND ap.colegio_id = p.colegio_id';
    }

    public static function pagosFacturables(int $cid, int $limit = 100): array
    {
        $stmt = db()->prepare(
            self::pagoSelect() . '
             WHERE p.colegio_id = :cid
               AND NOT EXISTS (SELECT 1 FROM comprobantes_electronicos ce WHERE ce.pago_id = p.id)
             ORDER BY p.fecha_pago DESC, p.id DESC LIMIT :lim'
        );
        $stmt->bindValue(':cid', $cid, \PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function pago(int $cid, int $pagoId): ?array
    {
        $stmt = db()->prepare(self::pagoSelect() . ' WHERE p.id = :id AND p.colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $pagoId, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function pagoBloqueado(int $cid, int $pagoId): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, colegio_id, monto_pagado FROM pagos
             WHERE id = :id AND colegio_id = :cid FOR UPDATE'
        );
        $stmt->execute([':id' => $pagoId, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function facturado(int $pagoId): bool
    {
        $stmt = db()->prepare('SELECT 1 FROM comprobantes_electronicos WHERE pago_id = :id LIMIT 1');
        $stmt->execute([':id' => $pagoId]);
        return (bool) $stmt->fetchColumn();
    }

    public static function series(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT s.*, (SELECT COUNT(*) FROM comprobantes_electronicos ce
                          WHERE ce.serie_id = s.id) AS emitidos
             FROM facturacion_series s WHERE s.colegio_id = :cid
             ORDER BY s.tipo, s.serie'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function serieActiva(int $cid, string $tipo, bool $bloquear = false): ?array
    {
        $sql = 'SELECT * FROM facturacion_series
                WHERE colegio_id = :cid AND tipo = :tipo AND activo = 1
                ORDER BY id DESC LIMIT 1';
        if ($bloquear) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = db()->prepare($sql);
        $stmt->execute([':cid' => $cid, ':tipo' => $tipo]);
        return $stmt->fetch() ?: null;
    }

    /** Garantiza una serie por defecto para colegios creados después de la migración. */
    public static function ensureSerie(int $cid, string $tipo): void
    {
        $stmt = db()->prepare(
            'SELECT id FROM facturacion_series WHERE colegio_id = :cid AND tipo = :tipo AND activo = 1 LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':tipo' => $tipo]);
        if ($stmt->fetchColumn()) {
            return;
        }

        $serie = $tipo === 'factura' ? 'F001' : 'B001';
        try {
            self::createSerie($cid, $tipo, $serie);
        } catch (\PDOException $e) {
            // Otro proceso pudo crearla: se verifica de nuevo más abajo.
        }
    }

    public static function findSerie(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM facturacion_series WHERE id = :id AND colegio_id = :cid LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function serieExiste(int $cid, string $tipo, string $serie): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM facturacion_series
             WHERE colegio_id = :cid AND tipo = :tipo AND serie = :serie LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':tipo' => $tipo, ':serie' => $serie]);
        return (bool) $stmt->fetchColumn();
    }

    public static function createSerie(int $cid, string $tipo, string $serie): int
    {
        $stmt = db()->prepare(
            'INSERT INTO facturacion_series (colegio_id, tipo, serie, correlativo)
             VALUES (:cid, :tipo, :serie, 0)'
        );
        $stmt->execute([':cid' => $cid, ':tipo' => $tipo, ':serie' => $serie]);
        return (int) db()->lastInsertId();
    }

    public static function setSerieActiva(int $cid, int $id, bool $activo): bool
    {
        $stmt = db()->prepare(
            'UPDATE facturacion_series SET activo = :activo WHERE id = :id AND colegio_id = :cid'
        );
        $stmt->execute([':activo' => $activo ? 1 : 0, ':id' => $id, ':cid' => $cid]);
        return $stmt->rowCount() > 0;
    }

    /** Reserva el siguiente correlativo con la fila de la serie bloqueada. */
    public static function nextCorrelativo(int $cid, int $serieId): array
    {
        $stmt = db()->prepare(
            'SELECT id, serie, activo, correlativo FROM facturacion_series
             WHERE id = :id AND colegio_id = :cid FOR UPDATE'
        );
        $stmt->execute([':id' => $serieId, ':cid' => $cid]);
        $serie = $stmt->fetch();
        if (!$serie) {
            throw new \RuntimeException('Serie no encontrada en este colegio.');
        }
        if (!(bool) $serie['activo']) {
            throw new \RuntimeException('La serie está inactiva.');
        }

        $correlativo = (int) $serie['correlativo'] + 1;
        $stmt = db()->prepare(
            'UPDATE facturacion_series SET correlativo = :num WHERE id = :id AND colegio_id = :cid'
        );
        $stmt->execute([':num' => $correlativo, ':id' => $serieId, ':cid' => $cid]);

        return ['serie' => (string) $serie['serie'], 'correlativo' => $correlativo];
    }

    public static function insert(array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO comprobantes_electronicos
             (colegio_id, serie_id, pago_id, tipo, serie, correlativo, numero,
              cliente_documento, cliente_nombre, fecha_emision, monto, moneda,
              estado, firma, proveedor, respuesta)
             VALUES (:cid, :serie_id, :pago, :tipo, :serie, :correlativo, :numero,
                     :cliente_doc, :cliente_nombre, :fecha, :monto, :moneda,
                     :estado, :firma, :proveedor, :respuesta)'
        );
        $stmt->execute([
            ':cid'           => $data['colegio_id'],
            ':serie_id'      => $data['serie_id'],
            ':pago'          => $data['pago_id'],
            ':tipo'          => $data['tipo'],
            ':serie'         => $data['serie'],
            ':correlativo'   => $data['correlativo'],
            ':numero'        => $data['numero'],
            ':cliente_doc'   => $data['cliente_documento'],
            ':cliente_nombre'=> $data['cliente_nombre'],
            ':fecha'         => $data['fecha_emision'],
            ':monto'         => round($data['monto'], 2),
            ':moneda'        => $data['moneda'] ?? 'PEN',
            ':estado'        => $data['estado'] ?? 'emitido',
            ':firma'         => $data['firma'],
            ':proveedor'     => $data['proveedor'] ?? 'simulado',
            ':respuesta'     => $data['respuesta'] ?? 'SIMULADO-OK',
        ]);
        return (int) db()->lastInsertId();
    }

    private static function comprobanteFilters(
        int $cid,
        string $tipo,
        string $estado,
        string $desde,
        string $hasta,
        string $q
    ): array {
        $sql = ' WHERE ce.colegio_id = :cid';
        $params = [':cid' => $cid];

        if (array_key_exists($tipo, self::TIPOS)) {
            $sql .= ' AND ce.tipo = :tipo';
            $params[':tipo'] = $tipo;
        }
        if (array_key_exists($estado, self::ESTADOS)) {
            $sql .= ' AND ce.estado = :estado';
            $params[':estado'] = $estado;
        }
        if ($desde !== '') {
            $sql .= ' AND ce.fecha_emision >= :desde';
            $params[':desde'] = $desde;
        }
        if ($hasta !== '') {
            $sql .= ' AND ce.fecha_emision <= :hasta';
            $params[':hasta'] = $hasta;
        }
        if ($q !== '') {
            $sql .= ' AND (ce.numero LIKE :q1 OR ce.cliente_nombre LIKE :q2 OR ce.cliente_documento LIKE :q3)';
            $params[':q1'] = '%' . $q . '%';
            $params[':q2'] = '%' . $q . '%';
            $params[':q3'] = '%' . $q . '%';
        }

        return [$sql, $params];
    }

    public static function comprobantes(
        int $cid,
        string $tipo = 'todos',
        string $estado = 'todos',
        string $desde = '',
        string $hasta = '',
        string $q = '',
        int $limit = 20,
        int $offset = 0
    ): array {
        [$where, $params] = self::comprobanteFilters($cid, $tipo, $estado, $desde, $hasta, $q);
        $sql = 'SELECT ce.*, col.nombre AS colegio, col.ruc,
                       CONCAT(u.nombres, " ", u.apellidos) AS anulado_por_nombre'
             . ' FROM comprobantes_electronicos ce'
             . ' INNER JOIN colegios col ON col.id = ce.colegio_id'
             . ' LEFT JOIN usuarios u ON u.id = ce.anulado_por'
             . $where
             . ' ORDER BY ce.id DESC LIMIT :lim OFFSET :off';
        $params[':lim'] = $limit;
        $params[':off'] = $offset;

        $stmt = db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function count(
        int $cid,
        string $tipo = 'todos',
        string $estado = 'todos',
        string $desde = '',
        string $hasta = '',
        string $q = ''
    ): int {
        [$where, $params] = self::comprobanteFilters($cid, $tipo, $estado, $desde, $hasta, $q);
        $stmt = db()->prepare('SELECT COUNT(*) FROM comprobantes_electronicos ce' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT ce.*, col.nombre AS colegio, col.ruc
             FROM comprobantes_electronicos ce
             INNER JOIN colegios col ON col.id = ce.colegio_id
             WHERE ce.id = :id AND ce.colegio_id = :cid LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function findForUpdate(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM comprobantes_electronicos
             WHERE id = :id AND colegio_id = :cid FOR UPDATE'
        );
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function anular(int $cid, int $id, int $usuarioId, string $motivo): bool
    {
        $stmt = db()->prepare(
            'UPDATE comprobantes_electronicos
             SET estado = "anulado", anulado_por = :usuario, anulado_en = NOW(),
                 motivo_anulacion = :motivo
             WHERE id = :id AND colegio_id = :cid AND estado = "emitido"'
        );
        $stmt->execute([
            ':usuario' => $usuarioId,
            ':motivo'  => $motivo,
            ':id'      => $id,
            ':cid'     => $cid,
        ]);
        return $stmt->rowCount() > 0;
    }

    /** @return array{emitidos:int,emitido_monto:float,anulados:int,anulado_monto:float,series:int} */
    public static function resumen(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT
                COALESCE(SUM(CASE WHEN estado = "emitido" THEN 1 ELSE 0 END), 0) AS emitidos,
                COALESCE(SUM(CASE WHEN estado = "emitido" THEN monto ELSE 0 END), 0) AS emitido_monto,
                COALESCE(SUM(CASE WHEN estado = "anulado" THEN 1 ELSE 0 END), 0) AS anulados,
                COALESCE(SUM(CASE WHEN estado = "anulado" THEN monto ELSE 0 END), 0) AS anulado_monto,
                (SELECT COUNT(*) FROM facturacion_series WHERE colegio_id = :cid2 AND activo = 1) AS series
             FROM comprobantes_electronicos WHERE colegio_id = :cid1'
        );
        $stmt->execute([':cid1' => $cid, ':cid2' => $cid]);
        $r = $stmt->fetch() ?: [];

        return [
            'emitidos'      => (int) ($r['emitidos'] ?? 0),
            'emitido_monto' => round((float) ($r['emitido_monto'] ?? 0), 2),
            'anulados'      => (int) ($r['anulados'] ?? 0),
            'anulado_monto' => round((float) ($r['anulado_monto'] ?? 0), 2),
            'series'        => (int) ($r['series'] ?? 0),
        ];
    }

    /** Representación canónica firmada; el estado no entra para no alterar la firma al anular. */
    public static function payload(array $c): string
    {
        $data = [
            'colegio_id'        => (int) $c['colegio_id'],
            'tipo'              => (string) $c['tipo'],
            'serie'             => (string) $c['serie'],
            'correlativo'       => (int) $c['correlativo'],
            'numero'            => (string) $c['numero'],
            'cliente_documento' => (string) $c['cliente_documento'],
            'cliente_nombre'    => (string) $c['cliente_nombre'],
            'fecha_emision'     => (string) $c['fecha_emision'],
            'monto'             => number_format((float) $c['monto'], 2, '.', ''),
            'moneda'            => (string) ($c['moneda'] ?? 'PEN'),
            'pago_id'           => (int) $c['pago_id'],
        ];

        return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function firma(array $c): string
    {
        return hash_hmac('sha256', self::payload($c), (string) env('INTERNAL_TOKEN', ''));
    }

    public static function firmaValida(array $c): bool
    {
        return hash_equals((string) $c['firma'], self::firma($c));
    }
}
