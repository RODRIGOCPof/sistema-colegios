<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\GradoSeccion;
use App\Models\Nivel;
use App\Models\Periodo;
use Session;
use Throwable;

/** Catálogo de cursos y carga académica (asignación docente-sección). */
final class CursoController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('cursos');

        $cid = Auth::colegioId() ?? 0;
        $nivelId = (int) ($_GET['nivel_id'] ?? 0);
        $q = trim((string) ($_GET['q'] ?? ''));

        $this->view('cursos/index', [
            'cursos'  => Curso::all($cid, $nivelId ?: null, $q),
            'niveles' => Nivel::all($cid),
            'nivelId' => $nivelId,
            'q'       => $q,
            'errors'  => Session::pullFlash('errors', []),
            'success' => Session::pullFlash('success'),
        ]);
    }

    public function store(): void
    {
        RbacMiddleware::forModule('cursos');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('cursos'));
        }

        $cid = Auth::colegioId() ?? 0;
        $input = [
            'id'       => (string) ($_POST['id'] ?? 0),
            'nivel_id' => (string) ($_POST['nivel_id'] ?? ''),
            'codigo'   => trim((string) ($_POST['codigo'] ?? '')),
            'nombre'   => trim((string) ($_POST['nombre'] ?? '')),
            'area'     => trim((string) ($_POST['area'] ?? '')),
        ];

        $errors = Validator::validate($input, [
            'nombre' => 'required|min:2',
        ]);
        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url('cursos'));
        }

        try {
            $id = (int) $input['id'];
            $nivelId = (int) $input['nivel_id'] ?: null;
            $activo = isset($_POST['activo']);
            if ($id > 0) {
                Curso::update($cid, $id, $nivelId, $input['codigo'], $input['nombre'], $input['area'], $activo);
                Session::flash('success', 'Curso actualizado.');
            } else {
                Curso::create($cid, $nivelId, $input['codigo'], $input['nombre'], $input['area'], $activo);
                Session::flash('success', 'Curso creado.');
            }
            Session::forget('_old_input');
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo guardar el curso.' . $detail]);
        }

        $this->redirect(url('cursos'));
    }

    public function delete(): void
    {
        RbacMiddleware::forModule('cursos');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('cursos'));
        }
        $ok = Curso::delete(Auth::colegioId() ?? 0, (int) ($_POST['id'] ?? 0));
        Session::flash($ok ? 'success' : 'errors', $ok
            ? 'Curso eliminado.'
            : ['general' => 'No se pudo eliminar: ya está asignado a una sección.']);
        $this->redirect(url('cursos'));
    }

    /** Carga académica: asignación de cursos y docentes por grado/sección. */
    public function asignacion(): void
    {
        RbacMiddleware::forModule('cursos_docentes');

        $cid = Auth::colegioId() ?? 0;
        $periodos = Periodo::all($cid);
        $periodoId = (int) ($_GET['periodo_id'] ?? 0);
        if ($periodoId === 0) {
            foreach ($periodos as $p) {
                if ((bool) $p['activo']) {
                    $periodoId = (int) $p['id'];
                    break;
                }
            }
            if ($periodoId === 0 && !empty($periodos)) {
                $periodoId = (int) $periodos[0]['id'];
            }
        }
        $gradoId = (int) ($_GET['grado_id'] ?? 0);
        $docenteId = (int) ($_GET['docente_id'] ?? 0);

        $this->view('cursos/asignacion', [
            'asignaciones' => Curso::asignaciones($cid, $periodoId ?: null, $gradoId, $docenteId),
            'periodos'     => $periodos,
            'periodoId'    => $periodoId,
            'grados'       => GradoSeccion::all($cid, $periodoId ?: null),
            'cursos'       => Curso::activosParaSelect($cid),
            'docentes'     => Docente::paraSelect($cid),
            'gradoId'      => $gradoId,
            'docenteId'    => $docenteId,
            'errors'       => Session::pullFlash('errors', []),
            'success'      => Session::pullFlash('success'),
        ]);
    }

    public function asignar(): void
    {
        RbacMiddleware::forModule('cursos_docentes');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('cursos/asignacion'));
        }

        $cid = Auth::colegioId() ?? 0;
        $periodoId = (int) ($_POST['periodo_id'] ?? 0);
        $gradoId = (int) ($_POST['grado_id'] ?? 0);
        $cursoId = (int) ($_POST['curso_id'] ?? 0);
        $docenteId = (int) ($_POST['docente_id'] ?? 0);
        $horas = max(1, min(40, (int) ($_POST['horas_semana'] ?? 2)));

        $grado = GradoSeccion::find($cid, $gradoId);
        $curso = Curso::find($cid, $cursoId);
        $docente = Docente::find($cid, $docenteId);

        if (!Periodo::find($cid, $periodoId) || $grado === null || (int) $grado['periodo_id'] !== $periodoId || $curso === null || $docente === null) {
            Session::flash('errors', ['general' => 'Selecciona periodo, sección, curso y docente válidos.']);
            $this->redirect(url('cursos/asignacion', ['periodo_id' => $periodoId]));
        }

        Curso::asignar($cid, $periodoId, $gradoId, $cursoId, $docenteId, $horas);
        Session::flash('success', 'Asignación guardada correctamente.');
        $this->redirect(url('cursos/asignacion', ['periodo_id' => $periodoId, 'grado_id' => $gradoId]));
    }

    public function desasignar(): void
    {
        RbacMiddleware::forModule('cursos_docentes');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('cursos/asignacion'));
        }
        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        $periodoId = (int) ($_POST['periodo_id'] ?? 0);
        Curso::desasignar($cid, $id);
        Session::flash('success', 'Asignación eliminada.');
        $this->redirect(url('cursos/asignacion', ['periodo_id' => $periodoId]));
    }
}
