<?php

declare(strict_types=1);

/** Front controller: todas las peticiones pasan por aquí. */
require __DIR__ . '/../config/config.php';

use App\Controllers\AcademicoController;
use App\Controllers\ApiAsistenciaController;
use App\Controllers\AsistenciaController;
use App\Controllers\AuthController;
use App\Controllers\BecaController;
use App\Controllers\ConceptoPagoController;
use App\Controllers\ComprobanteController;
use App\Controllers\CuentaController;
use App\Controllers\CursoController;
use App\Controllers\DashboardController;
use App\Controllers\DocenteController;
use App\Controllers\HorarioController;
use App\Controllers\InscripcionController;
use App\Controllers\MatriculaController;
use App\Controllers\MonitoreoController;
use App\Controllers\MorosidadController;
use App\Controllers\NotaController;
use App\Controllers\NotificacionController;
use App\Controllers\PortalController;
use App\Controllers\ReporteController;
use App\Controllers\RolController;
use App\Controllers\UsuarioController;
use App\Controllers\VencimientoController;
use App\Core\Router;

if (env('APP_INSTALLED', false) !== true) {
    redirect(base_url('install.php'));
}

$auth     = new AuthController();
$dash     = new DashboardController();
$ins      = new InscripcionController();
$mat      = new MatriculaController();
$acad     = new AcademicoController();
$concepto = new ConceptoPagoController();
$cuenta   = new CuentaController();
$beca     = new BecaController();
$asist    = new AsistenciaController();
$apiAsist = new ApiAsistenciaController();
$usuario  = new UsuarioController();
$rolCtrl  = new RolController();
$docente  = new DocenteController();
$curso    = new CursoController();
$reporte  = new ReporteController();
$horario  = new HorarioController();
$nota     = new NotaController();
$portal   = new PortalController();
$aviso    = new NotificacionController();
$moros    = new MorosidadController();
$monitor  = new MonitoreoController();
$vence    = new VencimientoController();
$comprob  = new ComprobanteController();

$router = new Router();

// Autenticación y panel
$router->get('login', [$auth, 'showLogin']);
$router->post('login', [$auth, 'login']);
$router->get('logout', [$auth, 'logout']);
$router->get('dashboard', [$dash, 'index']);

// Inscripción
$router->get('inscripcion', [$ins, 'index']);
$router->get('inscripcion/create', [$ins, 'create']);
$router->get('inscripcion/edit', [$ins, 'edit']);
$router->get('inscripcion/show', [$ins, 'show']);
$router->post('inscripcion/store', [$ins, 'store']);
$router->post('inscripcion/update', [$ins, 'update']);
$router->post('inscripcion/estado', [$ins, 'setEstado']);

// Matrículas y pensiones
$router->get('matriculas', [$mat, 'index']);
$router->get('matriculas/create', [$mat, 'create']);
$router->get('matriculas/show', [$mat, 'show']);
$router->post('matriculas/store', [$mat, 'store']);
$router->post('matriculas/anular', [$mat, 'anular']);
$router->post('matriculas/generar', [$mat, 'generar']);
$router->post('matriculas/generar-una', [$mat, 'generarUna']);

// Estructura académica
$router->get('academico', [$acad, 'index']);
$router->post('academico/store', [$acad, 'store']);
$router->post('academico/activar', [$acad, 'activar']);
$router->post('academico/delete', [$acad, 'delete']);

// Conceptos de pago
$router->get('conceptos', [$concepto, 'index']);
$router->post('conceptos/store', [$concepto, 'store']);
$router->post('conceptos/delete', [$concepto, 'delete']);

// Cuentas y cobros
$router->get('cuentas', [$cuenta, 'index']);
$router->get('cuentas/show', [$cuenta, 'show']);
$router->post('cuentas/pagar', [$cuenta, 'pagar']);

// Becas
$router->get('becas', [$beca, 'index']);
$router->post('becas/store', [$beca, 'store']);
$router->post('becas/assign', [$beca, 'assign']);
$router->post('becas/toggle', [$beca, 'toggle']);
$router->post('becas/delete', [$beca, 'delete']);

// Asistencia QR y tiempo real
$router->get('asistencia', [$asist, 'index']);
$router->get('asistencia/porteria', [$asist, 'porteria']);
$router->get('asistencia/config', [$asist, 'config']);
$router->get('asistencia/carnets', [$asist, 'carnets']);
$router->post('asistencia/escanear', [$asist, 'escanear']);
$router->post('asistencia/estado', [$asist, 'setEstado']);
$router->post('asistencia/config', [$asist, 'saveConfig']);
$router->post('api/asistencia/registrar', [$apiAsist, 'registrar']);

// Usuarios
$router->get('usuarios', [$usuario, 'index']);
$router->get('usuarios/create', [$usuario, 'create']);
$router->get('usuarios/edit', [$usuario, 'edit']);
$router->post('usuarios/store', [$usuario, 'store']);
$router->post('usuarios/update', [$usuario, 'update']);
$router->post('usuarios/toggle', [$usuario, 'toggle']);

// Roles y permisos
$router->get('roles', [$rolCtrl, 'index']);
$router->post('roles/save', [$rolCtrl, 'save']);

// Docentes y cursos
$router->get('docentes', [$docente, 'index']);
$router->get('docentes/create', [$docente, 'create']);
$router->get('docentes/edit', [$docente, 'edit']);
$router->post('docentes/store', [$docente, 'store']);
$router->post('docentes/update', [$docente, 'update']);
$router->post('docentes/toggle', [$docente, 'toggle']);

$router->get('cursos', [$curso, 'index']);
$router->post('cursos/store', [$curso, 'store']);
$router->post('cursos/delete', [$curso, 'delete']);
$router->get('cursos/asignacion', [$curso, 'asignacion']);
$router->post('cursos/asignar', [$curso, 'asignar']);
$router->post('cursos/desasignar', [$curso, 'desasignar']);

// Reportes
$router->get('reportes', [$reporte, 'index']);
$router->get('reportes/pdf', [$reporte, 'pdf']);
$router->get('reportes/csv', [$reporte, 'csv']);

// Evaluaciones, notas y boletines
$router->get('evaluaciones', [$nota, 'evaluaciones']);
$router->post('evaluaciones/store', [$nota, 'storeEvaluacion']);
$router->post('evaluaciones/delete', [$nota, 'deleteEvaluacion']);
$router->get('notas', [$nota, 'index']);
$router->post('notas/save', [$nota, 'save']);
$router->get('boletines', [$nota, 'boletin']);

// Portal del apoderado
$router->get('portal', [$portal, 'index']);
$router->get('portal/pagos', [$portal, 'pagos']);
$router->get('portal/asistencia', [$portal, 'asistencia']);
$router->get('portal/notas', [$portal, 'notas']);
$router->get('portal/perfil', [$portal, 'perfil']);

// Notificaciones a apoderados
$router->get('notificaciones', [$aviso, 'index']);
$router->post('notificaciones/send', [$aviso, 'send']);

// Recordatorios de morosidad
$router->get('morosidad', [$moros, 'index']);
$router->post('morosidad/enviar', [$moros, 'enviar']);

// Vencimientos
$router->get('vencimientos', [$vence, 'index']);
$router->post('vencimientos/enviar', [$vence, 'enviar']);

// Comprobantes PDF
$router->get('comprobantes', [$comprob, 'index']);
$router->get('comprobantes/pdf', [$comprob, 'pdf']);
$router->get('comprobantes/lote', [$comprob, 'lote']);

// Monitoreo
$router->get('monitoreo', [$monitor, 'index']);
$router->get('monitoreo/health', [$monitor, 'health']);

// Horarios
$router->get('horarios', [$horario, 'index']);
$router->post('horarios/store', [$horario, 'store']);
$router->post('horarios/delete', [$horario, 'delete']);

$router->dispatch();
