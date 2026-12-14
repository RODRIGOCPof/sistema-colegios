<?php

declare(strict_types=1);

namespace App\Models;

/** Matrículas por periodo académico. */
final class Matricula
{
    private static function select(): string
    {
        return 'SELECT m.*, a.nombres, a.apellidos, a.dni, a.codigo_carnet,
                CONCAT(gs.grado, " - ", gs.seccion) AS curso, p.nombre AS periodo,
                (SELECT COUNT(*) FROM cuentas_por_cobrar c WHERE c.matricula_id = m.id) AS num_cuentas
                FROM matriculas m
                INNER JOIN alumnos a ON a.id = m.alumno_id
                INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
                INNER JOIN periodos_escolares p ON p.id = m.periodo_id';
    }

    public static function all(int $cid, ?int $periodoId, string $estado, string $search, int $limit = 20, int $offset = 0): array
    {
        $sql = self::select() . ' WHERE m.colegio_id = :cid';
        $params = [':cid' => $cid];

        if ($periodoId !== null) {
            $sql .= ' AND m.periodo_id = :p';
            $params[':p'] = $periodoId;
        }
        if ($estado !== '' && $estado !== 'todos') {
            $sql .= ' AND m.estado = :est';
            $params[':est'] = $estado;
        }
        if ($search !== '') {
            $sql .= ' AND (a.nombres LIKE :s OR a.apellidos LIKE :s OR a.dni LIKE :s OR a.codigo_carnet LIKE :s)';
            $params[':s'] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY m.id DESC LIMIT :lim OFFSET :off';
        $params[':lim'] = $limit;
        $params[':off'] = $offset;

        $stmt = db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function count(int $cid, ?int $periodoId, string $estado, string $search): int
    {
        $sql = 'SELECT COUNT(*) FROM matriculas m INNER JOIN alumnos a ON a.id = m.alumno_id
                WHERE m.colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId !== null) {
            $sql .= ' AND m.periodo_id = :p';
            $params[':p'] = $periodoId;
        }
        if ($estado !== '' && $estado !== 'todos') {
            $sql .= ' AND m.estado = :est';
            $params[':est'] = $estado;
        }
        if ($search !== '') {
            $sql .= ' AND (a.nombres LIKE :s OR a.apellidos LIKE :s OR a.dni LIKE :s)';
            $params[':s'] = '%' . $search . '%';
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare(self::select() . ' WHERE m.id = :id AND m.colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function existeEnPeriodo(int $cid, int $periodoId, int $alumnoId): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM matriculas WHERE colegio_id = :cid AND periodo_id = :p AND alumno_id = :a LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':p' => $periodoId, ':a' => $alumnoId]);
        return (bool) $stmt->fetchColumn();
    }

    public static function create(int $cid, int $periodoId, int $alumnoId, int $gsId, string $fecha, string $condicion): int
    {
        $stmt = db()->prepare(
            'INSERT INTO matriculas (colegio_id, periodo_id, alumno_id, grado_seccion_id, fecha_matricula, condicion, estado)
             VALUES (:cid, :p, :a, :gs, :f, :c, "vigente")'
        );
        $stmt->execute([
            ':cid' => $cid, ':p' => $periodoId, ':a' => $alumnoId,
            ':gs' => $gsId, ':f' => $fecha, ':c' => $condicion,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function anular(int $cid, int $id): void
    {
        db()->beginTransaction();
        try {
            db()->prepare('UPDATE matriculas SET estado = "anulada" WHERE id = :id AND colegio_id = :cid')
                ->execute([':id' => $id, ':cid' => $cid]);
            // Se eliminan solo cuentas sin pagos registrados.
            db()->prepare(
                'DELETE c FROM cuentas_por_cobrar c
                 LEFT JOIN pagos p ON p.cuenta_id = c.id
                 WHERE c.matricula_id = :id AND c.colegio_id = :cid AND p.id IS NULL'
            )->execute([':id' => $id, ':cid' => $cid]);
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollBack();
            throw $e;
        }
    }

    public static function alumnosDisponibles(int $cid, int $periodoId): array
    {
        $stmt = db()->prepare(
            'SELECT a.id, a.dni, CONCAT(a.apellidos, ", ", a.nombres) AS nombre
             FROM alumnos a
             WHERE a.colegio_id = :cid AND a.estado = "activo"
               AND NOT EXISTS (
                   SELECT 1 FROM matriculas m
                   WHERE m.alumno_id = a.id AND m.periodo_id = :p
               )
             ORDER BY a.apellidos, a.nombres'
        );
        $stmt->execute([':cid' => $cid, ':p' => $periodoId]);
        return $stmt->fetchAll();
    }

    public static function stats(int $cid, ?int $periodoId): array
    {
        $sql = 'SELECT
                  SUM(estado = "vigente") AS vigentes,
                  SUM(estado = "anulada") AS anuladas
                FROM matriculas WHERE colegio_id = :cid';
        $params = [':cid' => $cid];
        if ($periodoId !== null) {
            $sql .= ' AND periodo_id = :p';
            $params[':p'] = $periodoId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];
        return [
            'vigentes' => (int) ($row['vigentes'] ?? 0),
            'anuladas' => (int) ($row['anuladas'] ?? 0),
        ];
    }

    /** Todas las matrículas vigentes de un periodo (para generación masiva). */
    /** Matrícula vigente de un alumno (para el registro de ingreso diario). */
    public static function vigenteDeAlumno(int $cid, int $alumnoId): ?array
    {
        $stmt = db()->prepare(
            'SELECT m.*, p.nombre AS periodo, CONCAT(gs.grado, " - ", gs.seccion) AS curso
             FROM matriculas m
             INNER JOIN periodos_escolares p ON p.id = m.periodo_id
             INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
             WHERE m.colegio_id = :cid AND m.alumno_id = :a AND m.estado = "vigente"
               AND p.activo = 1
             ORDER BY m.id DESC LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':a' => $alumnoId]);
        return $stmt->fetch() ?: null;
    }

    public static function vigentesPorPeriodo(int $cid, int $periodoId): array
    {
        $stmt = db()->prepare(
            'SELECT id, alumno_id, periodo_id FROM matriculas
             WHERE colegio_id = :cid AND periodo_id = :p AND estado = "vigente" ORDER BY id'
        );
        $stmt->execute([':cid' => $cid, ':p' => $periodoId]);
        return $stmt->fetchAll();
    }
}
