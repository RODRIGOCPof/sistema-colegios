<?php

declare(strict_types=1);

/**
 * Datos de prueba idempotentes (alumnos, apoderados, matrículas, beca, cuentas y asistencias de ayer).
 * Uso: php database/seeds/demo_alumnos.php
 */

require __DIR__ . '/../../core-php/config/config.php';

use App\Models\Alumno;
use App\Models\Apoderado;
use App\Models\Asistencia;
use App\Models\Beca;
use App\Models\Cuenta;
use App\Models\GradoSeccion;
use App\Models\Matricula;
use App\Models\Pago;
use App\Models\Periodo;
use App\Services\PensionService;

$pdo = db();
$cid = (int) ($pdo->query('SELECT id FROM colegios WHERE estado = "activo" ORDER BY id LIMIT 1')->fetchColumn() ?: 0);
if ($cid <= 0) {
    fwrite(STDERR, "No hay ningún colegio activo.\n");
    exit(1);
}

$periodo = Periodo::active($cid);
if ($periodo === null) {
    fwrite(STDERR, "No hay un periodo escolar activo para el colegio #{$cid}.\n");
    exit(1);
}
$periodoId = (int) $periodo['id'];

$grados = GradoSeccion::all($cid, $periodoId);
if ($grados === []) {
    fwrite(STDERR, "No hay grados/secciones en el periodo activo.\n");
    exit(1);
}

$adminId = (int) ($pdo->query("SELECT id FROM usuarios WHERE colegio_id = {$cid} ORDER BY id LIMIT 1")->fetchColumn() ?: 0);

$muestra = [
    [
        'dni' => '71000001', 'carnet' => 'AL-DEMO0001', 'nombres' => 'Lucía', 'apellidos' => 'Quispe Paredes',
        'nac' => '2014-04-12', 'sexo' => 'F',
        'apo_dni' => '41000001', 'apo_nombres' => 'Carmen', 'apo_apellidos' => 'Paredes Soto',
        'apo_tel' => '51987654301', 'apo_email' => 'carmen.paredes@demo.local', 'parentesco' => 'Madre',
    ],
    [
        'dni' => '71000002', 'carnet' => 'AL-DEMO0002', 'nombres' => 'Mateo', 'apellidos' => 'Rojas Mendoza',
        'nac' => '2013-08-25', 'sexo' => 'M',
        'apo_dni' => '41000002', 'apo_nombres' => 'Carlos', 'apo_apellidos' => 'Rojas Vega',
        'apo_tel' => '51987654302', 'apo_email' => 'carlos.rojas@demo.local', 'parentesco' => 'Padre',
    ],
    [
        'dni' => '71000003', 'carnet' => 'AL-DEMO0003', 'nombres' => 'Valentina', 'apellidos' => 'Torres Chávez',
        'nac' => '2015-01-19', 'sexo' => 'F',
        'apo_dni' => '41000003', 'apo_nombres' => 'Elena', 'apo_apellidos' => 'Chávez Díaz',
        'apo_tel' => '51987654303', 'apo_email' => 'elena.chavez@demo.local', 'parentesco' => 'Madre',
    ],
    [
        'dni' => '71000004', 'carnet' => 'AL-DEMO0004', 'nombres' => 'Sebastián', 'apellidos' => 'Huamán Flores',
        'nac' => '2012-11-03', 'sexo' => 'M',
        'apo_dni' => '41000004', 'apo_nombres' => 'Rosa', 'apo_apellidos' => 'Flores León',
        'apo_tel' => '51987654304', 'apo_email' => 'rosa.flores@demo.local', 'parentesco' => 'Madre',
    ],
    [
        'dni' => '71000005', 'carnet' => 'AL-DEMO0005', 'nombres' => 'Camila', 'apellidos' => 'Salazar Núñez',
        'nac' => '2020-06-14', 'sexo' => 'F',
        'apo_dni' => '41000005', 'apo_nombres' => 'Jorge', 'apo_apellidos' => 'Salazar Cruz',
        'apo_tel' => '51987654305', 'apo_email' => 'jorge.salazar@demo.local', 'parentesco' => 'Padre',
    ],
    [
        'dni' => '71000006', 'carnet' => 'AL-DEMO0006', 'nombres' => 'Diego', 'apellidos' => 'Castro Herrera',
        'nac' => '2011-09-29', 'sexo' => 'M',
        'apo_dni' => '41000006', 'apo_nombres' => 'Patricia', 'apo_apellidos' => 'Herrera Ruiz',
        'apo_tel' => '51987654306', 'apo_email' => 'patricia.herrera@demo.local', 'parentesco' => 'Madre',
    ],
];

$creadosAlumnos = 0;
$creadasMatriculas = 0;
$creadasCuentas = 0;
$matriculasIds = [];

$pdo->beginTransaction();
try {
    // Beca de ejemplo
    $becaId = (int) ($pdo->query("SELECT id FROM becas WHERE colegio_id = {$cid} AND nombre = 'Beca Mérito 25%' LIMIT 1")->fetchColumn() ?: 0);
    if ($becaId === 0) {
        $becaId = Beca::create($cid, 'Beca Mérito 25%', 'porcentaje', 25.00);
    }

    foreach ($muestra as $i => $row) {
        $stmt = $pdo->prepare('SELECT id FROM alumnos WHERE colegio_id = :cid AND dni = :dni LIMIT 1');
        $stmt->execute([':cid' => $cid, ':dni' => $row['dni']]);
        $alumnoId = (int) ($stmt->fetchColumn() ?: 0);

        if ($alumnoId === 0) {
            $alumnoId = Alumno::create($cid, [
                'dni' => $row['dni'],
                'codigo_carnet' => $row['carnet'],
                'nombres' => $row['nombres'],
                'apellidos' => $row['apellidos'],
                'fecha_nacimiento' => $row['nac'],
                'sexo' => $row['sexo'],
                'foto_url' => '',
                'estado' => 'activo',
            ]);
            $creadosAlumnos++;
        }

        $apo = Apoderado::findByDni($cid, $row['apo_dni']);
        $apoId = $apo !== null
            ? (int) $apo['id']
            : Apoderado::create($cid, [
                'dni' => $row['apo_dni'],
                'nombres' => $row['apo_nombres'],
                'apellidos' => $row['apo_apellidos'],
                'telefono_whatsapp' => $row['apo_tel'],
                'email' => $row['apo_email'],
            ]);
        Apoderado::link($alumnoId, $apoId, $row['parentesco'], true);

        // Asignar beca al primer alumno antes de generar pensiones
        if ($i === 0) {
            Beca::assign($alumnoId, $becaId, $periodoId);
        }

        if (!Matricula::existeEnPeriodo($cid, $periodoId, $alumnoId)) {
            $grado = $grados[$i % count($grados)];
            $matriculaId = Matricula::create(
                $cid,
                $periodoId,
                $alumnoId,
                (int) $grado['id'],
                date('Y-m-d'),
                'nuevo'
            );
            $creadasMatriculas++;
            $gen = PensionService::generarDentroDeTransaccion($cid, $matriculaId);
            $creadasCuentas += $gen['creadas'];
        } else {
            $stmtM = $pdo->prepare('SELECT id FROM matriculas WHERE colegio_id = :cid AND periodo_id = :p AND alumno_id = :a LIMIT 1');
            $stmtM->execute([':cid' => $cid, ':p' => $periodoId, ':a' => $alumnoId]);
            $matriculaId = (int) $stmtM->fetchColumn();
        }
        $matriculasIds[] = $matriculaId;
    }

    // Registrar 1 pago de ejemplo en la primera cuenta del primer alumno si aún no tiene pagos
    if (!empty($matriculasIds[0]) && $adminId > 0) {
        $cuentas = Cuenta::porMatricula($cid, $matriculasIds[0]);
        if (!empty($cuentas[0]) && (float) $cuentas[0]['pagado'] <= 0 && (float) $cuentas[0]['monto_final'] > 0) {
            $cuentaId = (int) $cuentas[0]['id'];
            Pago::create($cid, $cuentaId, $adminId, (float) $cuentas[0]['monto_final'], 'yape_plin', 'OP-DEMO-001');
            Cuenta::setEstado($cid, $cuentaId, 'pagado');
        }
    }

    // Registrar 2 asistencias de ayer para que el historial tenga datos y hoy queden libres para escanear
    $ayer = date('Y-m-d', strtotime('-1 day'));
    foreach ([0 => ['07:52:10', 'puntual'], 1 => ['08:16:40', 'tardanza']] as $idx => [$hora, $estado]) {
        $matId = $matriculasIds[$idx] ?? 0;
        if ($matId > 0 && Asistencia::existe($matId, $ayer) === null) {
            Asistencia::create($cid, $matId, $ayer, $hora, $estado, 'web', $adminId);
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Error en seed: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Seed completado:\n";
echo "  - Alumnos nuevos: {$creadosAlumnos}\n";
echo "  - Matrículas nuevas: {$creadasMatriculas}\n";
echo "  - Cuentas por cobrar creadas: {$creadasCuentas}\n";
echo "  - Carnés listos para escanear hoy: AL-DEMO0001 .. AL-DEMO0006\n";
