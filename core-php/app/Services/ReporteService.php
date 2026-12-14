<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Presupuesto;
use App\Models\Reporte;

/** Consultas y armado de datos para los reportes del panel. */
final class ReporteService
{
    public static function tipos(): array
    {
        return [
            'resumen'    => ['Resumen general', 'Indicadores del colegio por periodo'],
            'matriculas' => ['Matrículas', 'Padrón de matrículas por periodo y curso'],
            'pensiones'  => ['Pensiones y cobros', 'Cuentas por cobrar, montos y estados'],
            'asistencia' => ['Asistencia', 'Ingresos diarios por fecha y curso'],
            'alumnos'    => ['Padrón de alumnos', 'Fichas básicas de estudiantes'],
            'ingresos'   => ['Ingresos por pagos', 'Detalle de cobros registrados'],
            'financiero' => ['Financiero', 'Cobros por concepto y resumen general'],
            'morosidad'  => ['Morosidad', 'Alumnos con saldo pendiente y apoderado'],
            'asistencia_avanzada' => ['Asistencia por sección', 'Puntualidad e incidencias agrupadas'],
            'ocupacion'  => ['Ocupación de secciones', 'Matriculados, vacantes y cupos libres'],
            'antiguedad' => ['Antigüedad de deuda', 'Saldo por tramos de vencimiento'],
            'recaudacion' => ['Recaudación por método', 'Cobros por método y rango de fechas'],
            'consolidado' => ['Finanzas consolidadas', 'Ingresos, egresos, presupuesto y facturación'],
        ];
    }

    /** @return array{titulo:string,headers:array,rows:array,widths:array,landscape:bool,nota:string} */
    public static function data(string $tipo, int $cid, array $f): array
    {
        return match ($tipo) {
            'resumen'    => self::resumen($cid, $f),
            'matriculas' => self::matriculas($cid, $f),
            'pensiones'  => self::pensiones($cid, $f),
            'asistencia' => self::asistencia($cid, $f),
            'alumnos'    => self::alumnos($cid, $f),
            'ingresos'   => self::ingresos($cid, $f),
            'financiero' => self::financiero($cid, $f),
            'morosidad'  => self::morosidad($cid, $f),
            'asistencia_avanzada' => self::asistenciaAvanzada($cid, $f),
            'ocupacion'  => self::ocupacion($cid, $f),
            'antiguedad' => self::antiguedad($cid, $f),
            'recaudacion' => self::recaudacion($cid, $f),
            'consolidado' => self::consolidado($cid, $f),
            default      => throw new \InvalidArgumentException('Reporte no válido.'),
        };
    }

    private static function resumen(int $cid, array $f): array
    {
        $periodo = (int) ($f['periodo_id'] ?? 0);
        $stmt = db()->prepare('SELECT COUNT(*) FROM alumnos WHERE colegio_id = :c AND estado = "activo"');
        $stmt->execute([':c' => $cid]);
        $alumnos = (int) $stmt->fetchColumn();

        $sql = 'SELECT SUM(estado = "vigente") vigentes, SUM(estado = "anulada") anuladas
                FROM matriculas WHERE colegio_id = :c';
        $params = [':c' => $cid];
        if ($periodo > 0) {
            $sql .= ' AND periodo_id = :p';
            $params[':p'] = $periodo;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $mat = $stmt->fetch() ?: [];

        $sql = 'SELECT COALESCE(SUM(c.monto_final),0) emitido,
                       COALESCE(SUM((SELECT COALESCE(SUM(pa.monto_pagado),0) FROM pagos pa WHERE pa.cuenta_id = c.id)),0) cobrado,
                       SUM(c.estado = "pendiente") pendientes
                FROM cuentas_por_cobrar c
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                WHERE c.colegio_id = :c';
        $params = [':c' => $cid];
        if ($periodo > 0) {
            $sql .= ' AND co.periodo_id = :p';
            $params[':p'] = $periodo;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $cobros = $stmt->fetch() ?: [];

        $hoy = date('Y-m-d');
        $stmt = db()->prepare(
            'SELECT COUNT(*) total, SUM(a.estado = "puntual") puntuales, SUM(a.estado = "tardanza") tardanzas
             FROM asistencias a WHERE a.colegio_id = :c AND a.fecha = :f'
        );
        $stmt->execute([':c' => $cid, ':f' => $hoy]);
        $asis = $stmt->fetch() ?: [];

        $emitido = (float) ($cobros['emitido'] ?? 0);
        $cobrado = (float) ($cobros['cobrado'] ?? 0);

        return [
            'titulo' => 'Resumen general',
            'headers' => ['Indicador', 'Valor'],
            'rows' => [
                ['Alumnos activos', (string) $alumnos],
                ['Matrículas vigentes', (string) ((int) ($mat['vigentes'] ?? 0))],
                ['Matrículas anuladas', (string) ((int) ($mat['anuladas'] ?? 0))],
                ['Total emitido', money($emitido)],
                ['Total cobrado', money($cobrado)],
                ['Por cobrar', money($emitido - $cobrado)],
                ['Cuentas pendientes', (string) ((int) ($cobros['pendientes'] ?? 0))],
                ['Asistencias hoy', (string) ((int) ($asis['total'] ?? 0))],
                ['Ingresos puntuales hoy', (string) ((int) ($asis['puntuales'] ?? 0))],
                ['Tardanzas hoy', (string) ((int) ($asis['tardanzas'] ?? 0))],
            ],
            'widths' => [300, 180],
            'landscape' => false,
            'nota' => 'Indicadores calculados a la fecha del reporte.',
        ];
    }

    private static function matriculas(int $cid, array $f): array
    {
        $sql = 'SELECT m.fecha_matricula, CONCAT(a.apellidos, ", ", a.nombres) alumno, a.dni,
                       CONCAT(gs.grado, " - ", gs.seccion) curso, p.nombre periodo,
                       m.condicion, m.estado
                FROM matriculas m
                INNER JOIN alumnos a ON a.id = m.alumno_id
                INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
                INNER JOIN periodos_escolares p ON p.id = m.periodo_id
                WHERE m.colegio_id = :c';
        $params = [':c' => $cid];
        if ((int) ($f['periodo_id'] ?? 0) > 0) {
            $sql .= ' AND m.periodo_id = :p';
            $params[':p'] = (int) $f['periodo_id'];
        }
        if ((int) ($f['curso_id'] ?? 0) > 0) {
            $sql .= ' AND gs.id = :g';
            $params[':g'] = (int) $f['curso_id'];
        }
        if (($f['estado'] ?? 'todos') !== 'todos') {
            $sql .= ' AND m.estado = :e';
            $params[':e'] = $f['estado'];
        }
        $sql .= ' ORDER BY p.anio DESC, a.apellidos, a.nombres';

        return [
            'titulo' => 'Reporte de matrículas',
            'headers' => ['Fecha', 'Alumno', 'DNI', 'Curso', 'Periodo', 'Condición', 'Estado'],
            'rows' => self::rows($sql, $params),
            'widths' => [58, 155, 68, 80, 130, 70, 60],
            'landscape' => true,
            'nota' => 'Matrículas filtradas según los criterios seleccionados.',
        ];
    }

    private static function pensiones(int $cid, array $f): array
    {
        $sql = 'SELECT CONCAT(a.apellidos, ", ", a.nombres) alumno, a.dni, co.nombre concepto,
                       c.monto_original, c.descuento_beca, c.monto_final,
                       (SELECT COALESCE(SUM(pa.monto_pagado),0) FROM pagos pa WHERE pa.cuenta_id = c.id) pagado,
                       c.estado
                FROM cuentas_por_cobrar c
                INNER JOIN matriculas m ON m.id = c.matricula_id
                INNER JOIN alumnos a ON a.id = m.alumno_id
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                WHERE c.colegio_id = :c';
        $params = [':c' => $cid];
        if ((int) ($f['periodo_id'] ?? 0) > 0) {
            $sql .= ' AND co.periodo_id = :p';
            $params[':p'] = (int) $f['periodo_id'];
        }
        if (($f['estado'] ?? 'todos') !== 'todos') {
            $sql .= ' AND c.estado = :e';
            $params[':e'] = $f['estado'];
        }
        $sql .= ' ORDER BY a.apellidos, a.nombres, c.id';

        $rows = self::rows($sql, $params);
        foreach ($rows as &$row) {
            $row[3] = money($row[3]);
            $row[4] = money($row[4]);
            $row[5] = money($row[5]);
            $row[6] = money($row[6]);
        }
        unset($row);

        return [
            'titulo' => 'Reporte de pensiones y cobros',
            'headers' => ['Alumno', 'DNI', 'Concepto', 'Monto', 'Beca', 'Total', 'Pagado', 'Estado'],
            'rows' => $rows,
            'widths' => [150, 70, 160, 65, 60, 65, 65, 70],
            'landscape' => true,
            'nota' => 'Se muestran todas las cuentas generadas para el periodo.',
        ];
    }

    private static function asistencia(int $cid, array $f): array
    {
        $sql = 'SELECT a.fecha, a.hora_ingreso, CONCAT(al.apellidos, ", ", al.nombres) alumno,
                       al.dni, CONCAT(gs.grado, " - ", gs.seccion) curso, a.estado
                FROM asistencias a
                INNER JOIN matriculas m ON m.id = a.matricula_id
                INNER JOIN alumnos al ON al.id = m.alumno_id
                INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
                WHERE a.colegio_id = :c';
        $params = [':c' => $cid];
        if (($f['fecha_desde'] ?? '') !== '') {
            $sql .= ' AND a.fecha >= :fd';
            $params[':fd'] = $f['fecha_desde'];
        }
        if (($f['fecha_hasta'] ?? '') !== '') {
            $sql .= ' AND a.fecha <= :fh';
            $params[':fh'] = $f['fecha_hasta'];
        }
        if ((int) ($f['curso_id'] ?? 0) > 0) {
            $sql .= ' AND gs.id = :g';
            $params[':g'] = (int) $f['curso_id'];
        }
        if (($f['estado'] ?? 'todos') !== 'todos') {
            $sql .= ' AND a.estado = :e';
            $params[':e'] = $f['estado'];
        }
        $sql .= ' ORDER BY a.fecha DESC, a.hora_ingreso DESC';

        $rows = self::rows($sql, $params);
        foreach ($rows as &$row) {
            $row[1] = substr((string) $row[1], 0, 5);
        }
        unset($row);

        return [
            'titulo' => 'Reporte de asistencia',
            'headers' => ['Fecha', 'Hora', 'Alumno', 'DNI', 'Curso', 'Estado'],
            'rows' => $rows,
            'widths' => [70, 50, 160, 75, 80, 80],
            'landscape' => true,
            'nota' => 'Registros de ingreso por carné QR y portería web.',
        ];
    }

    private static function alumnos(int $cid, array $f): array
    {
        $sql = 'SELECT codigo_carnet, CONCAT(apellidos, ", ", nombres) alumno, dni, fecha_nacimiento, estado
                FROM alumnos WHERE colegio_id = :c';
        $params = [':c' => $cid];
        if (($f['estado'] ?? 'todos') !== 'todos') {
            $sql .= ' AND estado = :e';
            $params[':e'] = $f['estado'];
        } else {
            $sql .= ' AND estado = "activo"';
        }
        $sql .= ' ORDER BY apellidos, nombres';

        return [
            'titulo' => 'Padrón de alumnos',
            'headers' => ['Código', 'Alumno', 'DNI', 'Nacimiento', 'Estado'],
            'rows' => self::rows($sql, $params),
            'widths' => [110, 180, 80, 85, 70],
            'landscape' => false,
            'nota' => 'El código de carnet se usa para la lectura QR.',
        ];
    }

    private static function ingresos(int $cid, array $f): array
    {
        $sql = 'SELECT p.fecha_pago, CONCAT(a.apellidos, ", ", a.nombres) alumno,
                       co.nombre concepto, p.metodo_pago, p.numero_operacion,
                       p.monto_pagado, CONCAT(u.nombres, " ", u.apellidos) cajero
                FROM pagos p
                INNER JOIN cuentas_por_cobrar c ON c.id = p.cuenta_id
                INNER JOIN matriculas m ON m.id = c.matricula_id
                INNER JOIN alumnos a ON a.id = m.alumno_id
                INNER JOIN conceptos_pago co ON co.id = c.concepto_id
                INNER JOIN usuarios u ON u.id = p.usuario_id
                WHERE p.colegio_id = :c';
        $params = [':c' => $cid];
        if (($f['fecha_desde'] ?? '') !== '') {
            $sql .= ' AND DATE(p.fecha_pago) >= :fd';
            $params[':fd'] = $f['fecha_desde'];
        }
        if (($f['fecha_hasta'] ?? '') !== '') {
            $sql .= ' AND DATE(p.fecha_pago) <= :fh';
            $params[':fh'] = $f['fecha_hasta'];
        }
        if (($f['metodo'] ?? 'todos') !== 'todos') {
            $sql .= ' AND p.metodo_pago = :m';
            $params[':m'] = $f['metodo'];
        }
        $sql .= ' ORDER BY p.fecha_pago DESC';

        $rows = self::rows($sql, $params);
        foreach ($rows as &$row) {
            $row[0] = substr((string) $row[0], 0, 16);
            $row[3] = str_replace('_', ' / ', ucfirst((string) $row[3]));
            $row[5] = money($row[5]);
        }
        unset($row);

        return [
            'titulo' => 'Reporte de ingresos por pagos',
            'headers' => ['Fecha', 'Alumno', 'Concepto', 'Método', 'Operación', 'Monto', 'Cajero'],
            'rows' => $rows,
            'widths' => [80, 150, 140, 85, 80, 70, 110],
            'landscape' => true,
            'nota' => 'Incluye todos los métodos de pago registrados.',
        ];
    }

    private static function financiero(int $cid, array $f): array
    {
        $periodoId = (int) ($f['periodo_id'] ?? 0);
        $resumen = Reporte::financieroResumen($cid, $periodoId);
        $rows = [];
        foreach (Reporte::financieroPorConcepto($cid, $periodoId) as $c) {
            $rows[] = [
                $c['concepto'], (string) (int) $c['cuentas'], money($c['emitido']),
                money($c['cobrado']), money($c['pendiente']),
            ];
        }
        $rows[] = [
            'TOTAL', (string) (int) $resumen['total_cuentas'], money($resumen['emitido']),
            money($resumen['cobrado']), money($resumen['pendiente']),
        ];

        return [
            'titulo' => 'Reporte financiero',
            'headers' => ['Concepto', 'Cuentas', 'Emitido', 'Cobrado', 'Pendiente'],
            'rows' => $rows,
            'widths' => [230, 70, 100, 100, 100],
            'landscape' => true,
            'nota' => 'Porcentaje cobrado: ' . $resumen['porcentaje'] . '%',
        ];
    }

    private static function morosidad(int $cid, array $f): array
    {
        $rows = [];
        foreach (Reporte::morosidad($cid, (int) ($f['periodo_id'] ?? 0), (int) ($f['curso_id'] ?? 0)) as $m) {
            $rows[] = [
                $m['alumno'], $m['dni'], $m['curso'],
                $m['apoderado'] ?: '—', $m['whatsapp'] ?: '—',
                (string) (int) $m['cuentas_pendientes'], money($m['saldo']),
            ];
        }

        return [
            'titulo' => 'Reporte de morosidad',
            'headers' => ['Alumno', 'DNI', 'Curso', 'Apoderado', 'WhatsApp', 'Cuentas', 'Saldo'],
            'rows' => $rows,
            'widths' => [150, 70, 80, 140, 90, 55, 80],
            'landscape' => true,
            'nota' => 'Deudores con cuentas pendientes o parciales.',
        ];
    }

    private static function consolidado(int $cid, array $f): array
    {
        $periodoId = (int) ($f['periodo_id'] ?? 0);
        $desde = (string) ($f['fecha_desde'] ?? '');
        $hasta = (string) ($f['fecha_hasta'] ?? '');

        $ingresos = Reporte::consolidadoIngresos($cid, $periodoId, $desde, $hasta);
        $egresos = Reporte::consolidadoEgresos($cid, $periodoId, $desde, $hasta);
        $categorias = Reporte::consolidadoCategorias($cid, $periodoId, $desde, $hasta);
        $facturacion = Reporte::consolidadoFacturacion($cid, $desde, $hasta);

        $totalIngresos = 0.0;
        $operaciones = 0;
        foreach ($ingresos as $r) {
            $totalIngresos += (float) $r['total'];
            $operaciones += (int) $r['operaciones'];
        }
        $totalEgresos = 0.0;
        $comprobantesGasto = 0;
        foreach ($egresos as $r) {
            $totalEgresos += (float) $r['total'];
            $comprobantesGasto += (int) $r['comprobantes'];
        }

        $factEmitido = 0.0;
        $factAnulado = 0.0;
        $nEmitidos = 0;
        $nAnulados = 0;
        foreach ($facturacion as $r) {
            if ($r['estado'] === 'emitido') {
                $factEmitido += (float) $r['total'];
                $nEmitidos += (int) $r['comprobantes'];
            } else {
                $factAnulado += (float) $r['total'];
                $nAnulados += (int) $r['comprobantes'];
            }
        }

        $presupuesto = null;
        foreach (Presupuesto::all($cid) as $p) {
            if ($p['estado'] === 'aprobado' && ($periodoId === 0 || (int) $p['periodo_id'] === $periodoId)) {
                $presupuesto = $p;
                break;
            }
        }
        $resumen = $presupuesto !== null
            ? Presupuesto::resumen($cid, (int) $presupuesto['id'])
            : ['partidas' => 0, 'aprobado' => 0.0, 'ejecutado' => 0.0,
               'disponible' => 0.0, 'avance' => 0, 'excedidas' => 0];
        $partidas = [];
        if ($presupuesto !== null) {
            foreach (Presupuesto::partidas($cid, (int) $presupuesto['id']) as $p) {
                $partidas[$p['categoria']] = $p;
            }
        }

        $rows = [
            ['Resumen', 'Ingresos cobrados', money($totalIngresos), $operaciones . ' operaciones de pago'],
            ['Resumen', 'Egresos registrados', money($totalEgresos), $comprobantesGasto . ' comprobantes de gasto'],
            ['Resumen', 'Resultado operativo', money($totalIngresos - $totalEgresos), 'Ingresos menos egresos'],
            ['Presupuesto', 'Monto aprobado', money($resumen['aprobado']), $presupuesto['nombre'] ?? 'Sin presupuesto aprobado'],
            ['Presupuesto', 'Monto ejecutado', money($resumen['ejecutado']), (int) $resumen['partidas'] . ' partidas · avance ' . (int) $resumen['avance'] . '%'],
            ['Presupuesto', 'Monto disponible', money($resumen['disponible']), (int) $resumen['excedidas'] . ' partidas excedidas'],
            ['Facturación', 'Comprobantes emitidos', money($factEmitido), $nEmitidos . ' emitidos'],
            ['Facturación', 'Comprobantes anulados', money($factAnulado), $nAnulados . ' anulados'],
        ];

        $ingPorMes = [];
        foreach ($ingresos as $r) {
            $ingPorMes[$r['mes']] = (float) $r['total'];
        }
        $egrPorMes = [];
        foreach ($egresos as $r) {
            $egrPorMes[$r['mes']] = (float) $r['total'];
        }
        $meses = array_values(array_unique(array_merge(array_keys($ingPorMes), array_keys($egrPorMes))));
        sort($meses);
        foreach ($meses as $mes) {
            $ing = $ingPorMes[$mes] ?? 0.0;
            $egr = $egrPorMes[$mes] ?? 0.0;
            $rows[] = [
                'Mensual', $mes, money($ing - $egr),
                'Ingresos ' . money($ing) . ' · egresos ' . money($egr),
            ];
        }

        foreach ($categorias as $c) {
            $partida = $partidas[$c['categoria']] ?? null;
            $aprobado = $partida ? (float) $partida['monto_aprobado'] : 0.0;
            $disponible = $partida ? (float) $partida['disponible'] : 0.0;
            $rows[] = [
                'Categoría', $c['categoria'], money($c['ejecutado']),
                'Aprobado ' . money($aprobado) . ' · disponible ' . money($disponible)
                    . ' · ' . (int) $c['comprobantes'] . ' comprobantes',
            ];
        }

        $rows[] = [
            'TOTAL', 'Resultado consolidado', money($totalIngresos - $totalEgresos),
            'Ingresos ' . money($totalIngresos) . ' · egresos ' . money($totalEgresos),
        ];

        $partes = [];
        if ($periodoId > 0) {
            $partes[] = 'periodo_id=' . $periodoId;
        }
        if ($desde !== '') {
            $partes[] = 'desde ' . $desde;
        }
        if ($hasta !== '') {
            $partes[] = 'hasta ' . $hasta;
        }

        return [
            'titulo' => 'Finanzas consolidadas',
            'headers' => ['Sección', 'Detalle', 'Monto', 'Complemento'],
            'rows' => $rows,
            'widths' => [90, 150, 90, 195],
            'landscape' => true,
            'nota' => 'Ingresos = pagos cobrados; egresos = gastos registrados; presupuesto = partidas aprobadas; facturación = comprobantes electrónicos. '
                    . 'Filtros: ' . ($partes === [] ? 'todos los registros' : implode(' · ', $partes)) . '.',
        ];
    }

    private static function antiguedad(int $cid, array $f): array
    {
        $periodoId = (int) ($f['periodo_id'] ?? 0);
        $gradoId = (int) ($f['curso_id'] ?? 0);
        $rows = [];
        $totales = array_fill(0, 6, 0.0);

        foreach (Reporte::antiguedadCobranza($cid, $periodoId > 0 ? $periodoId : null, $gradoId) as $r) {
            $buckets = [
                (float) $r['corriente'], (float) $r['d1_30'], (float) $r['d31_60'],
                (float) $r['d61_90'], (float) $r['d90_mas'], (float) $r['total'],
            ];
            foreach ($buckets as $i => $valor) {
                $totales[$i] += $valor;
            }
            $rows[] = [
                $r['alumno'], $r['dni'], $r['curso'], $r['apoderado'],
                money($buckets[0]), money($buckets[1]), money($buckets[2]),
                money($buckets[3]), money($buckets[4]), money($buckets[5]),
            ];
        }

        $rows[] = [
            'TOTAL', '', '', '',
            money($totales[0]), money($totales[1]), money($totales[2]),
            money($totales[3]), money($totales[4]), money($totales[5]),
        ];

        return [
            'titulo' => 'Antigüedad de deuda',
            'headers' => ['Alumno', 'DNI', 'Curso', 'Apoderado', 'Corriente', '1-30 d', '31-60 d', '61-90 d', '+90 d', 'Total'],
            'rows' => $rows,
            'widths' => [145, 60, 65, 120, 55, 50, 50, 50, 50, 70],
            'landscape' => true,
            'nota' => 'Tramos calculados al ' . date('d/m/Y') . ' según la fecha de vencimiento.',
        ];
    }

    private static function recaudacion(int $cid, array $f): array
    {
        $periodoId = (int) ($f['periodo_id'] ?? 0);
        $metodo = (string) ($f['metodo'] ?? 'todos');
        $desde = (string) ($f['fecha_desde'] ?? '');
        $hasta = (string) ($f['fecha_hasta'] ?? '');

        $rows = [];
        $totalOperaciones = 0;
        $totalMonto = 0.0;
        foreach (Reporte::recaudacionPorMetodo(
            $cid, $periodoId > 0 ? $periodoId : null, $metodo, $desde, $hasta
        ) as $r) {
            $operaciones = (int) $r['operaciones'];
            $monto = (float) $r['total'];
            $totalOperaciones += $operaciones;
            $totalMonto += $monto;
            $rows[] = [
                str_replace('_', ' / ', ucfirst((string) $r['metodo_pago'])),
                (string) $operaciones,
                money($monto),
                (string) $r['primera'],
                (string) $r['ultima'],
            ];
        }
        $rows[] = ['TOTAL', (string) $totalOperaciones, money($totalMonto), '', ''];

        $partes = [];
        if ($desde !== '') {
            $partes[] = 'desde ' . $desde;
        }
        if ($hasta !== '') {
            $partes[] = 'hasta ' . $hasta;
        }
        if ($metodo !== '' && $metodo !== 'todos') {
            $partes[] = 'método ' . str_replace('_', ' / ', ucfirst($metodo));
        }

        return [
            'titulo' => 'Recaudación por método de pago',
            'headers' => ['Método', 'Operaciones', 'Total', 'Primera', 'Última'],
            'rows' => $rows,
            'widths' => [150, 90, 100, 85, 85],
            'landscape' => false,
            'nota' => 'Rango: ' . ($partes === [] ? 'todo el periodo' : implode(' · ', $partes)) . '.',
        ];
    }

    private static function asistenciaAvanzada(int $cid, array $f): array
    {
        $desde = (string) ($f['fecha_desde'] ?? '') ?: date('Y-m-01');
        $hasta = (string) ($f['fecha_hasta'] ?? '') ?: date('Y-m-d');
        $gradoId = (int) ($f['curso_id'] ?? 0);
        $rows = [];
        foreach (Reporte::asistenciaPorSeccion($cid, $desde, $hasta, $gradoId) as $a) {
            $rows[] = [
                $a['nivel'], $a['seccion'], (string) (int) $a['total'],
                (string) (int) $a['puntuales'], (string) (int) $a['tardanzas'],
                (string) (int) $a['faltas'], (string) (int) $a['justificadas'],
            ];
        }

        return [
            'titulo' => 'Asistencia por sección',
            'headers' => ['Nivel', 'Sección', 'Total', 'Puntuales', 'Tardanzas', 'Faltas', 'Justificadas'],
            'rows' => $rows,
            'widths' => [100, 90, 60, 75, 80, 60, 95],
            'landscape' => true,
            'nota' => 'Periodo: ' . $desde . ' al ' . $hasta,
        ];
    }

    private static function ocupacion(int $cid, array $f): array
    {
        $rows = [];
        foreach (Reporte::ocupacionSecciones($cid, (int) ($f['periodo_id'] ?? 0)) as $g) {
            $rows[] = [
                $g['nivel'], $g['grado'], $g['seccion'], $g['periodo'],
                (string) (int) $g['matriculados'], (string) (int) $g['vacantes'], (string) (int) $g['libres'],
            ];
        }

        return [
            'titulo' => 'Ocupación de secciones',
            'headers' => ['Nivel', 'Grado', 'Sección', 'Periodo', 'Matriculados', 'Vacantes', 'Libres'],
            'rows' => $rows,
            'widths' => [90, 60, 60, 170, 90, 70, 60],
            'landscape' => true,
            'nota' => 'Cupos disponibles por sección y periodo.',
        ];
    }

    private static function rows(string $sql, array $params): array
    {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return array_map(static fn(array $r): array => array_values($r), $stmt->fetchAll());
    }
}
