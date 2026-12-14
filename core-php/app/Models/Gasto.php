<?php

declare(strict_types=1);

namespace App\Models;

/** Egresos del colegio con comprobante y posible salida de caja chica. */
final class Gasto
{
    public const CATEGORIAS = [
        'Servicios',
        'Mantenimiento',
        'Materiales',
        'Útiles de oficina',
        'Transporte',
        'Alimentación',
        'Tecnología',
        'Personal',
        'Otros',
    ];

    public const COMPROBANTES = [
        'boleta'  => 'Boleta',
        'factura' => 'Factura',
        'recibo'  => 'Recibo',
        'otro'    => 'Otro',
    ];

    public const METODOS = [
        'efectivo'      => 'Efectivo',
        'yape_plin'     => 'Yape / Plin',
        'transferencia' => 'Transferencia',
        'tarjeta'       => 'Tarjeta',
    ];

    public const ESTADOS = [
        'registrado' => 'Registrado',
        'anulado'    => 'Anulado',
    ];

    private static function filters(
        int $cid,
        int $periodoId,
        string $estado,
        string $categoria,
        string $search
    ): array {
        $sql = ' WHERE g.colegio_id = :cid';
        $params = [':cid' => $cid];

        if ($periodoId > 0) {
            $sql .= ' AND g.periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        if (array_key_exists($estado, self::ESTADOS)) {
            $sql .= ' AND g.estado = :estado';
            $params[':estado'] = $estado;
        }
        if ($categoria !== '' && $categoria !== 'todas') {
            $sql .= ' AND g.categoria = :categoria';
            $params[':categoria'] = $categoria;
        }
        if ($search !== '') {
            $sql .= ' AND (g.descripcion LIKE :s1 OR g.proveedor LIKE :s2 OR g.comprobante_numero LIKE :s3)';
            $params[':s1'] = '%' . $search . '%';
            $params[':s2'] = '%' . $search . '%';
            $params[':s3'] = '%' . $search . '%';
        }

        return [$sql, $params];
    }

    public static function all(
        int $cid,
        int $periodoId = 0,
        string $estado = 'todos',
        string $categoria = 'todas',
        string $search = '',
        int $limit = 20,
        int $offset = 0
    ): array {
        [$where, $params] = self::filters($cid, $periodoId, $estado, $categoria, $search);
        $sql = 'SELECT g.*, CONCAT(u.nombres, " ", u.apellidos) AS usuario,
                       pe.nombre AS periodo, cc.nombre AS caja,
                       CONCAT(au.nombres, " ", au.apellidos) AS anulado_por_nombre'
            . ' FROM gastos g'
            . ' INNER JOIN usuarios u ON u.id = g.usuario_id'
            . ' INNER JOIN periodos_escolares pe ON pe.id = g.periodo_id'
            . ' LEFT JOIN cajas_chicas cc ON cc.id = g.caja_chica_id'
            . ' LEFT JOIN usuarios au ON au.id = g.anulado_por'
            . $where
            . ' ORDER BY g.fecha_gasto DESC, g.id DESC LIMIT :lim OFFSET :off';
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
        int $periodoId = 0,
        string $estado = 'todos',
        string $categoria = 'todas',
        string $search = ''
    ): int {
        [$where, $params] = self::filters($cid, $periodoId, $estado, $categoria, $search);
        $stmt = db()->prepare('SELECT COUNT(*) FROM gastos g' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** @return array{total:float,anulado:float,cantidad:int,cantidad_anulada:int} */
    public static function resumen(int $cid, int $periodoId = 0): array
    {
        $sql = 'SELECT
                    COALESCE(SUM(CASE WHEN estado = "registrado" THEN monto ELSE 0 END), 0) AS total,
                    COALESCE(SUM(CASE WHEN estado = "anulado" THEN monto ELSE 0 END), 0) AS anulado,
                    COALESCE(SUM(CASE WHEN estado = "registrado" THEN 1 ELSE 0 END), 0) AS cantidad,
                    COALESCE(SUM(CASE WHEN estado = "anulado" THEN 1 ELSE 0 END), 0) AS cantidad_anulada
                FROM gastos WHERE colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId > 0) {
            $sql .= ' AND periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $r = $stmt->fetch() ?: [];

        return [
            'total'            => round((float) ($r['total'] ?? 0), 2),
            'anulado'          => round((float) ($r['anulado'] ?? 0), 2),
            'cantidad'         => (int) ($r['cantidad'] ?? 0),
            'cantidad_anulada' => (int) ($r['cantidad_anulada'] ?? 0),
        ];
    }

    public static function porCategoria(int $cid, int $periodoId = 0): array
    {
        $sql = 'SELECT categoria, COUNT(*) AS cantidad, COALESCE(SUM(monto), 0) AS total
                FROM gastos WHERE colegio_id = :cid AND estado = "registrado"';
        $params = [':cid' => $cid];
        if ($periodoId > 0) {
            $sql .= ' AND periodo_id = :pid';
            $params[':pid'] = $periodoId;
        }
        $sql .= ' GROUP BY categoria ORDER BY total DESC, categoria';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM gastos WHERE id = :id AND colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function findForUpdate(int $cid, int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM gastos WHERE id = :id AND colegio_id = :cid FOR UPDATE');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function create(int $cid, array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO gastos
             (colegio_id, periodo_id, caja_chica_id, usuario_id, categoria, descripcion, proveedor,
              comprobante_tipo, comprobante_numero, monto, metodo_pago, fecha_gasto)
             VALUES (:cid, :periodo, :caja, :usuario, :categoria, :descripcion, :proveedor,
                     :comp_tipo, :comp_numero, :monto, :metodo, :fecha)'
        );
        $stmt->execute([
            ':cid'         => $cid,
            ':periodo'     => (int) $data['periodo_id'],
            ':caja'        => ((int) ($data['caja_chica_id'] ?? 0)) ?: null,
            ':usuario'     => (int) $data['usuario_id'],
            ':categoria'   => (string) $data['categoria'],
            ':descripcion' => (string) $data['descripcion'],
            ':proveedor'   => $data['proveedor'] !== '' ? $data['proveedor'] : null,
            ':comp_tipo'   => (string) $data['comprobante_tipo'],
            ':comp_numero' => $data['comprobante_numero'] !== '' ? $data['comprobante_numero'] : null,
            ':monto'       => round((float) $data['monto'], 2),
            ':metodo'      => (string) $data['metodo_pago'],
            ':fecha'       => (string) $data['fecha_gasto'],
        ]);
        return (int) db()->lastInsertId();
    }

    public static function anular(int $cid, int $id, int $usuarioId, string $motivo): bool
    {
        $stmt = db()->prepare(
            'UPDATE gastos
             SET estado = "anulado", anulado_por = :usuario, anulado_en = NOW(), motivo_anulacion = :motivo
             WHERE id = :id AND colegio_id = :cid AND estado = "registrado"'
        );
        $stmt->execute([
            ':usuario' => $usuarioId,
            ':motivo'  => $motivo,
            ':id'      => $id,
            ':cid'     => $cid,
        ]);
        return $stmt->rowCount() > 0;
    }
}
