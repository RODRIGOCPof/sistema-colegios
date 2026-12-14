<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\Cuenta;
use App\Models\GradoSeccion;
use App\Models\Matricula;
use App\Models\Periodo;
use App\Services\PensionService;
use Session;
use Throwable;

/** Matrículas y generación automática de pensiones. */
final class MatriculaController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('matriculados');

        $cid = Auth::colegioId() ?? 0;
        $periodos = Periodo::all($cid);
        $periodoId = $this->periodoFiltro($periodos);
        $estado = (string) ($_GET['estado'] ?? 'todos');
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;

        $this->view('matriculas/index', [
            'matriculas' => Matricula::all($cid, $periodoId, $estado, $q, $perPage, ($page - 1) * $perPage),
            'total'      => Matricula::count($cid, $periodoId, $estado, $q),
            'page'       => $page,
            'perPage'    => $perPage,
            'q'          => $q,
            'estado'     => $estado,
            'periodos'   => $periodos,
            'periodoId'  => $periodoId,
            'stats'      => Matricula::stats($cid, $periodoId),
            'conceptos'  => \App\Models\ConceptoPago::countPeriodo($cid, $periodoId),
            'errors'     => Session::pullFlash('errors', []),
            'success'    => Session::pullFlash('success'),
        ]);
    }

    private function periodoFiltro(array $periodos): ?int
    {
        $id = (int) ($_GET['periodo_id'] ?? 0);
        if ($id > 0) {
            return $id;
        }
        foreach ($periodos as $periodo) {
            if ((bool) $periodo['activo']) {
                return (int) $periodo['id'];
            }
        }
        return empty($periodos) ? null : (int) $periodos[0]['id'];
    }

    public function create(): void
    {
        RbacMiddleware::forModule('matriculados');
        $cid = Auth::colegioId() ?? 0;
        $periodos = Periodo::all($cid);
        $periodoId = $this->periodoFiltro($periodos);
        $alumnoId = (int) ($_GET['alumno_id'] ?? 0);

        $this->view('matriculas/form', [
            'periodos'  => $periodos,
            'grados'    => GradoSeccion::all($cid, $periodoId),
            'alumnos'   => Matricula::alumnosDisponibles($cid, (int) $periodoId),
            'periodoId' => $periodoId,
            'alumnoId'  => $alumnoId,
            'errors'    => Session::pullFlash('errors', []),
        ]);
    }

    public function store(): void
    {
        RbacMiddleware::forModule('matriculados');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('matriculas'));
        }

        $cid = Auth::colegioId() ?? 0;
        $input = [
            'periodo_id' => (string) ($_POST['periodo_id'] ?? ''),
            'alumno_id'  => (string) ($_POST['alumno_id'] ?? ''),
            'grado_id'   => (string) ($_POST['grado_id'] ?? ''),
            'fecha'      => (string) ($_POST['fecha_matricula'] ?? date('Y-m-d')),
            'condicion'  => (string) ($_POST['condicion'] ?? 'nuevo'),
            'generar'    => isset($_POST['generar_pensiones']) ? '1' : '0',
        ];

        $errors = Validator::validate($input, [
            'periodo_id' => 'required|integer',
            'alumno_id'  => 'required|integer',
            'grado_id'   => 'required|integer',
            'fecha'      => 'required|date',
            'condicion'  => 'in:nuevo,promovido,repitente,traslado',
        ]);

        $periodoId = (int) $input['periodo_id'];
        $alumnoId = (int) $input['alumno_id'];
        $gradoId = (int) $input['grado_id'];

        if (!Periodo::find($cid, $periodoId)) {
            $errors['periodo_id'] = 'Periodo no válido.';
        }
        if (GradoSeccion::find($cid, $gradoId) === null) {
            $errors['grado_id'] = 'Grado/sección no válido.';
        } elseif ((int) GradoSeccion::find($cid, $gradoId)['periodo_id'] !== $periodoId) {
            $errors['grado_id'] = 'El grado no pertenece al periodo elegido.';
        } elseif (GradoSeccion::plazasLibres($cid, $gradoId) <= 0) {
            $errors['grado_id'] = 'No hay vacantes disponibles en esta sección.';
        }
        if (Matricula::existeEnPeriodo($cid, $periodoId, $alumnoId)) {
            $errors['alumno_id'] = 'El alumno ya está matriculado en este periodo.';
        }

        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url('matriculas/create'));
        }

        try {
            db()->beginTransaction();
            $matriculaId = Matricula::create(
                $cid, $periodoId, $alumnoId, $gradoId, $input['fecha'], $input['condicion']
            );
            $generadas = 0;
            if ($input['generar'] === '1') {
                $generadas = PensionService::generarDentroDeTransaccion($cid, $matriculaId)['creadas'];
            }
            db()->commit();

            Session::forget('_old_input');
            $msg = 'Matrícula registrada correctamente.';
            if ($generadas > 0) {
                $msg .= " Se generaron {$generadas} cuentas por cobrar.";
            }
            Session::flash('success', $msg);
            $this->redirect(url('matriculas/show', ['id' => $matriculaId]));
        } catch (Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo registrar la matrícula.' . $detail]);
            Session::set('_old_input', $input);
            $this->redirect(url('matriculas/create'));
        }
    }

    public function show(): void
    {
        RbacMiddleware::forModule('matriculados');
        $cid = Auth::colegioId() ?? 0;
        $matricula = Matricula::find($cid, (int) ($_GET['id'] ?? 0));
        if ($matricula === null) {
            abort(404, 'Matrícula no encontrada');
        }

        $this->view('matriculas/show', [
            'matricula' => $matricula,
            'cuentas'   => Cuenta::porMatricula($cid, (int) $matricula['id']),
            'success'   => Session::pullFlash('success'),
            'errors'    => Session::pullFlash('errors', []),
        ]);
    }

    public function anular(): void
    {
        RbacMiddleware::forModule('matriculados');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('matriculas'));
        }
        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        Matricula::anular($cid, $id);
        Session::flash('success', 'Matrícula anulada y cuentas pendientes eliminadas.');
        $this->redirect(url('matriculas/show', ['id' => $id]));
    }

    /** Genera cuentas para TODAS las matrículas vigentes del periodo. */
    public function generar(): void
    {
        RbacMiddleware::forModule('matriculados');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('matriculas'));
        }
        $cid = Auth::colegioId() ?? 0;
        $periodoId = (int) ($_POST['periodo_id'] ?? 0);

        try {
            $r = PensionService::generarPeriodo($cid, $periodoId);
            Session::flash('success', sprintf(
                'Generación completada: %d matrículas procesadas, %d cuentas nuevas, %d ya existían. Total: %s.',
                $r['matriculas'], $r['creadas'], $r['omitidas'], money($r['monto'])
            ));
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo generar.' . $detail]);
        }
        $this->redirect(url('matriculas', ['periodo_id' => $periodoId]));
    }

    /** Genera cuentas solo para una matrícula. */
    public function generarUna(): void
    {
        RbacMiddleware::forModule('matriculados');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('matriculas'));
        }
        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);

        try {
            $r = PensionService::generarMatricula($cid, $id);
            $msg = $r['creadas'] > 0
                ? "Se generaron {$r['creadas']} cuentas por " . money($r['monto']) . '.'
                : 'No había cuentas nuevas por generar.';
            if ($r['omitidas'] > 0) {
                $msg .= " {$r['omitidas']} conceptos ya tenían cuenta.";
            }
            Session::flash('success', $msg);
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo generar.' . $detail]);
        }
        $this->redirect(url('matriculas/show', ['id' => $id]));
    }
}
