<?php

declare(strict_types=1);

namespace App\Models;

/** Evaluaciones, registro de calificaciones y cálculo de boletines. */
final class Nota
{
    public const BIMESTRES = [
        1 => 'I Bimestre',
        2 => 'II Bimestre',
        3 => 'III Bimestre',
        4 => 'IV Bimestre',
    ];

    /** Carga académica disponible (filtrada al docente si tiene usuario vinculado). */
    public static function cargasParaUsuario(int $cid, int $periodoId, ?int $docenteUsuarioId = null): array
    {
        $sql = 'SELECT cd.id, cd.grado_seccion_id, cd.docente_id,
                       CONCAT(gs.grado, " - ", gs.seccion) AS seccion,
                       n.nombre AS nivel, c.nombre AS curso,
                       CONCAT(d.apellidos, ", ", d.nombres) AS docente
                FROM curso_docente cd
                INNER JOIN grados_secciones gs ON gs.id = cd.grado_seccion_id
                INNER JOIN niveles n ON n.id = gs.nivel_id
                INNER JOIN cursos c ON c.id = cd.curso_id
                INNER JOIN docentes d ON d.id = cd.docente_id
                WHERE cd.colegio_id = :cid AND cd.periodo_id = :pid';
        $params = [':cid' => $cid, ':pid' => $periodoId];

        if ($docenteUsuarioId !== null) {
            $sql .= ' AND d.usuario_id = :uid';
            $params[':uid'] = $docenteUsuarioId;
        }
        $sql .= ' ORDER BY n.id, gs.grado, gs.seccion, c.nombre';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findCarga(int $cid, int $cdId): ?array
    {
        $stmt = db()->prepare(
            'SELECT cd.*, c.nombre AS curso, CONCAT(gs.grado, " - ", gs.seccion) AS seccion,
                    n.nombre AS nivel, CONCAT(d.apellidos, ", ", d.nombres) AS docente,
                    d.usuario_id AS docente_usuario_id
             FROM curso_docente cd
             INNER JOIN cursos c ON c.id = cd.curso_id
             INNER JOIN grados_secciones gs ON gs.id = cd.grado_seccion_id
             INNER JOIN niveles n ON n.id = gs.nivel_id
             INNER JOIN docentes d ON d.id = cd.docente_id
             WHERE cd.id = :id AND cd.colegio_id = :cid LIMIT 1'
        );
        $stmt->execute([':id' => $cdId, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function evaluaciones(int $cid, int $cdId, int $bimestre = 0): array
    {
        $sql = 'SELECT e.*, (SELECT COUNT(*) FROM notas n WHERE n.evaluacion_id = e.id) AS num_notas
                FROM evaluaciones e
                WHERE e.colegio_id = :cid AND e.curso_docente_id = :cd';
        $params = [':cid' => $cid, ':cd' => $cdId];
        if ($bimestre > 0) {
            $sql .= ' AND e.bimestre = :b';
            $params[':b'] = $bimestre;
        }
        $sql .= ' ORDER BY e.bimestre, e.fecha, e.id';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findEvaluacion(int $cid, int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM evaluaciones WHERE id = :id AND colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function createEvaluacion(int $cid, int $cdId, int $bimestre, string $titulo, float $peso, ?string $fecha): int
    {
        $stmt = db()->prepare(
            'INSERT INTO evaluaciones (colegio_id, curso_docente_id, bimestre, titulo, peso, fecha)
             VALUES (:cid, :cd, :b, :t, :p, :f)'
        );
        $stmt->execute([
            ':cid' => $cid,
            ':cd'  => $cdId,
            ':b'   => $bimestre,
            ':t'   => $titulo,
            ':p'   => $peso,
            ':f'   => $fecha ?: null,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function deleteEvaluacion(int $cid, int $id): bool
    {
        $stmt = db()->prepare('DELETE FROM evaluaciones WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->rowCount() > 0;
    }

    /** Alumnos matriculados vigentes en la sección de la carga académica. */
    public static function alumnosDeSeccion(int $cid, int $periodoId, int $gradoSeccionId): array
    {
        $stmt = db()->prepare(
            'SELECT m.id AS matricula_id, a.dni, a.codigo_carnet,
                    CONCAT(a.apellidos, ", ", a.nombres) AS alumno
             FROM matriculas m
             INNER JOIN alumnos a ON a.id = m.alumno_id
             WHERE m.colegio_id = :cid AND m.periodo_id = :pid
               AND m.grado_seccion_id = :gid AND m.estado = "vigente"
             ORDER BY a.apellidos, a.nombres'
        );
        $stmt->execute([':cid' => $cid, ':pid' => $periodoId, ':gid' => $gradoSeccionId]);
        return $stmt->fetchAll();
    }

    /** Mapa [matricula_id][evaluacion_id] => nota (float). */
    public static function mapaNotas(int $cid, int $cdId, int $bimestre): array
    {
        $stmt = db()->prepare(
            'SELECT n.matricula_id, n.evaluacion_id, n.nota
             FROM notas n
             INNER JOIN evaluaciones e ON e.id = n.evaluacion_id
             WHERE n.colegio_id = :cid AND e.curso_docente_id = :cd AND e.bimestre = :b'
        );
        $stmt->execute([':cid' => $cid, ':cd' => $cdId, ':b' => $bimestre]);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['matricula_id']][(int) $row['evaluacion_id']] = (float) $row['nota'];
        }
        return $map;
    }

    /** Guarda en bloque las notas de la matriz [evaluacion_id][matricula_id] => valor. */
    public static function guardarMatriz(int $cid, int $cdId, int $bimestre, array $matriz): int
    {
        $validos = [];
        foreach (self::evaluaciones($cid, $cdId, $bimestre) as $ev) {
            $validos[(int) $ev['id']] = true;
        }
        if ($validos === []) {
            return 0;
        }

        // Solo se pueden calificar alumnos de la sección y periodo de la carga.
        $matriculasValidas = [];
        $carga = self::findCarga($cid, $cdId);
        if ($carga !== null) {
            foreach (self::alumnosDeSeccion($cid, (int) $carga['periodo_id'], (int) $carga['grado_seccion_id']) as $alumno) {
                $matriculasValidas[(int) $alumno['matricula_id']] = true;
            }
        }

        $guardadas = 0;
        db()->beginTransaction();
        try {
            $upsert = db()->prepare(
                'INSERT INTO notas (colegio_id, evaluacion_id, matricula_id, nota)
                 VALUES (:cid, :ev, :mat, :nota)
                 ON DUPLICATE KEY UPDATE nota = VALUES(nota)'
            );
            $delete = db()->prepare(
                'DELETE FROM notas WHERE colegio_id = :cid AND evaluacion_id = :ev AND matricula_id = :mat'
            );

            foreach ($matriz as $evId => $porMatricula) {
                $evId = (int) $evId;
                if (!isset($validos[$evId]) || !is_array($porMatricula)) {
                    continue;
                }
                foreach ($porMatricula as $matId => $raw) {
                    $matId = (int) $matId;
                    if ($matId <= 0 || !isset($matriculasValidas[$matId])) {
                        continue;
                    }
                    $val = trim((string) $raw);
                    if ($val === '') {
                        $delete->execute([':cid' => $cid, ':ev' => $evId, ':mat' => $matId]);
                        continue;
                    }
                    if (!is_numeric($val)) {
                        continue;
                    }
                    $nota = max(0.0, min(20.0, round((float) $val, 2)));
                    $upsert->execute([
                        ':cid'  => $cid,
                        ':ev'   => $evId,
                        ':mat'  => $matId,
                        ':nota' => $nota,
                    ]);
                    $guardadas++;
                }
            }
            db()->commit();
            return $guardadas;
        } catch (\Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            throw $e;
        }
    }

    /** Escala literal peruana a partir de nota vigesimal 0-20. */
    public static function literal(?float $promedio): string
    {
        if ($promedio === null) {
            return '—';
        }
        if ($promedio >= 18.0) {
            return 'AD';
        }
        if ($promedio >= 14.0) {
            return 'A';
        }
        if ($promedio >= 11.0) {
            return 'B';
        }
        return 'C';
    }

    /** Boletín consolidado de un alumno matriculado (cursos de su sección × 4 bimestres). */
    public static function boletinDeMatricula(int $cid, int $matriculaId): array
    {
        $matricula = Matricula::find($cid, $matriculaId);
        if ($matricula === null) {
            return [];
        }

        $stmt = db()->prepare(
            'SELECT cd.id AS curso_docente_id, c.nombre AS curso, c.codigo, c.area,
                    CONCAT(d.apellidos, ", ", d.nombres) AS docente,
                    e.bimestre,
                    SUM(n.nota * e.peso) AS suma_ponderada,
                    SUM(CASE WHEN n.nota IS NOT NULL THEN e.peso ELSE 0 END) AS suma_pesos
             FROM curso_docente cd
             INNER JOIN cursos c ON c.id = cd.curso_id
             INNER JOIN docentes d ON d.id = cd.docente_id
             LEFT JOIN evaluaciones e ON e.curso_docente_id = cd.id AND e.colegio_id = cd.colegio_id
             LEFT JOIN notas n ON n.evaluacion_id = e.id AND n.matricula_id = :mat_id
             WHERE cd.colegio_id = :cid AND cd.periodo_id = :pid AND cd.grado_seccion_id = :gid
             GROUP BY cd.id, c.nombre, c.codigo, c.area, d.apellidos, d.nombres, e.bimestre
             ORDER BY c.nombre, e.bimestre'
        );
        $stmt->execute([
            ':mat_id' => $matriculaId,
            ':cid'    => $cid,
            ':pid'    => (int) $matricula['periodo_id'],
            ':gid'    => (int) $matricula['grado_seccion_id'],
        ]);

        $cursos = [];
        foreach ($stmt->fetchAll() as $row) {
            $cdId = (int) $row['curso_docente_id'];
            if (!isset($cursos[$cdId])) {
                $cursos[$cdId] = [
                    'curso'     => $row['curso'],
                    'codigo'    => $row['codigo'],
                    'area'      => $row['area'],
                    'docente'   => $row['docente'],
                    'bimestres' => [1 => null, 2 => null, 3 => null, 4 => null],
                    'final'     => null,
                ];
            }
            $b = (int) ($row['bimestre'] ?? 0);
            $pesos = (float) ($row['suma_pesos'] ?? 0);
            if ($b >= 1 && $b <= 4 && $pesos > 0) {
                $cursos[$cdId]['bimestres'][$b] = round((float) $row['suma_ponderada'] / $pesos, 2);
            }
        }

        foreach ($cursos as &$c) {
            $vals = array_values(array_filter($c['bimestres'], static fn(?float $v): bool => $v !== null));
            if ($vals !== []) {
                $c['final'] = round(array_sum($vals) / count($vals), 2);
            }
        }
        unset($c);

        $asist = db()->prepare(
            'SELECT
               SUM(estado = "puntual") AS puntuales,
               SUM(estado = "tardanza") AS tardanzas,
               SUM(estado = "falta") AS faltas,
               SUM(estado = "justificada") AS justificadas
             FROM asistencias WHERE colegio_id = :cid AND matricula_id = :m'
        );
        $asist->execute([':cid' => $cid, ':m' => $matriculaId]);

        return [
            'matricula'  => $matricula,
            'cursos'     => array_values($cursos),
            'asistencia' => $asist->fetch() ?: ['puntuales' => 0, 'tardanzas' => 0, 'faltas' => 0, 'justificadas' => 0],
        ];
    }
}
