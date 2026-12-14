<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\Alumno;
use App\Models\Beca;
use App\Models\Periodo;
use Session;
use Throwable;

/** Becas: catálogo y asignación por alumno/periodo. */
final class BecaController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('becas');
        $cid = Auth::colegioId() ?? 0;
        $periodos = Periodo::all($cid);
        $periodoId = (int) ($_GET['periodo_id'] ?? 0);
        if ($periodoId === 0) {
            foreach ($periodos as $periodo) {
                if ((bool) $periodo['activo']) {
                    $periodoId = (int) $periodo['id'];
                    break;
                }
            }
        }

        $this->view('becas/index', [
            'becas'       => Beca::all($cid),
            'asignaciones'=> Beca::asignacionesGenerales($cid, $periodoId ?: null),
            'alumnos'     => Alumno::paraSelect($cid),
            'periodos'    => $periodos,
            'periodoId'   => $periodoId,
            'errors'      => Session::pullFlash('errors', []),
            'success'     => Session::pullFlash('success'),
        ]);
    }

    public function store(): void
    {
        RbacMiddleware::forModule('becas');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('becas'));
        }
        $cid = Auth::colegioId() ?? 0;
        $input = [
            'id'     => (string) ($_POST['id'] ?? 0),
            'nombre' => trim((string) ($_POST['nombre'] ?? '')),
            'tipo'   => (string) ($_POST['tipo'] ?? 'porcentaje'),
            'valor'  => (string) ($_POST['valor'] ?? ''),
        ];
        $errors = Validator::validate($input, [
            'nombre' => 'required|min:3', 'tipo' => 'in:porcentaje,fijo', 'valor' => 'required',
        ]);
        if ($input['valor'] !== '' && (float) $input['valor'] <= 0) {
            $errors['valor'] = 'El valor debe ser mayor a cero.';
        }
        if ($input['tipo'] === 'porcentaje' && (float) $input['valor'] > 100) {
            $errors['valor'] = 'El porcentaje no puede superar 100.';
        }

        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url('becas'));
        }

        $id = (int) $input['id'];
        if ($id > 0) {
            Beca::update($cid, $id, $input['nombre'], $input['tipo'], (float) $input['valor'], isset($_POST['activo']));
            Session::flash('success', 'Beca actualizada.');
        } else {
            Beca::create($cid, $input['nombre'], $input['tipo'], (float) $input['valor']);
            Session::flash('success', 'Beca creada.');
        }
        Session::forget('_old_input');
        $this->redirect(url('becas'));
    }

    public function assign(): void
    {
        RbacMiddleware::forModule('becas');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('becas'));
        }
        $cid = Auth::colegioId() ?? 0;
        $alumnoId = (int) ($_POST['alumno_id'] ?? 0);
        $becaId = (int) ($_POST['beca_id'] ?? 0);
        $periodoId = (int) ($_POST['periodo_id'] ?? 0);
        $periodoId = $periodoId > 0 ? $periodoId : (int) (Periodo::active($cid)['id'] ?? 0);

        if ($alumnoId === 0 || Beca::find($cid, $becaId) === null || $periodoId === 0) {
            Session::flash('errors', ['general' => 'Datos de asignación no válidos.']);
        } else {
            Beca::assign($alumnoId, $becaId, $periodoId);
            Session::flash('success', 'Beca asignada al alumno.');
        }
        $this->redirect(url('becas', ['periodo_id' => $periodoId]));
    }

    public function toggle(): void
    {
        RbacMiddleware::forModule('becas');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('becas'));
        }
        $alumnoId = (int) ($_POST['alumno_id'] ?? 0);
        $becaId = (int) ($_POST['beca_id'] ?? 0);
        $periodoId = (int) ($_POST['periodo_id'] ?? 0);
        $estado = ($_POST['estado'] ?? '') === 'activo' ? 'inactivo' : 'activo';
        Beca::unassign($alumnoId, $becaId, $periodoId);
        if ($estado === 'activo') {
            Beca::assign($alumnoId, $becaId, $periodoId);
        }
        Session::flash('success', 'Estado de la beca actualizado.');
        $this->redirect(url('becas', ['periodo_id' => $periodoId]));
    }

    public function delete(): void
    {
        RbacMiddleware::forModule('becas');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('becas'));
        }
        $ok = Beca::delete(Auth::colegioId() ?? 0, (int) ($_POST['id'] ?? 0));
        Session::flash($ok ? 'success' : 'errors', $ok
            ? 'Beca eliminada.'
            : ['general' => 'No se pudo eliminar la beca.']);
        $this->redirect(url('becas'));
    }
}
