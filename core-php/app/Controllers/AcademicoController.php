<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\GradoSeccion;
use App\Models\Nivel;
use App\Models\Periodo;
use Session;
use Throwable;

/** Estructura académica: periodos, niveles y grados/secciones. */
final class AcademicoController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('nivel_academico');

        $cid = Auth::colegioId() ?? 0;
        $periodos = Periodo::all($cid);
        $tab = (string) ($_GET['tab'] ?? 'periodos');
        if (!in_array($tab, ['periodos', 'niveles', 'grados'], true)) {
            $tab = 'periodos';
        }
        $periodoId = (int) ($_GET['periodo_id'] ?? 0);
        if ($periodoId === 0) {
            foreach ($periodos as $periodo) {
                if ((bool) $periodo['activo']) {
                    $periodoId = (int) $periodo['id'];
                    break;
                }
            }
        }

        $this->view('academico/index', [
            'tab'        => $tab,
            'periodos'   => $periodos,
            'niveles'    => Nivel::all($cid),
            'grados'     => GradoSeccion::all($cid, $periodoId ?: null),
            'periodoId'  => $periodoId,
            'errors'     => Session::pullFlash('errors', []),
            'success'    => Session::pullFlash('success'),
        ]);
    }

    public function store(): void
    {
        RbacMiddleware::forModule('nivel_academico');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('academico'));
        }

        $cid = Auth::colegioId() ?? 0;
        $entity = (string) ($_POST['entity'] ?? '');
        $tab = in_array($entity, ['periodo', 'nivel', 'grado'], true) ? $entity . 's' : 'periodos';
        if ($entity === 'grado') {
            $tab = 'grados';
        }

        try {
            if ($entity === 'periodo') {
                $input = [
                    'anio'   => (string) ($_POST['anio'] ?? ''),
                    'nombre' => trim((string) ($_POST['nombre'] ?? '')),
                ];
                $errors = Validator::validate($input, [
                    'anio' => 'required|integer', 'nombre' => 'required|min:4',
                ]);
                if ($errors !== []) {
                    throw new \InvalidArgumentException('Revisa el año y el nombre del periodo.');
                }
                Periodo::create($cid, (int) $input['anio'], $input['nombre'], isset($_POST['activo']));
                Session::flash('success', 'Periodo escolar creado.');
            } elseif ($entity === 'nivel') {
                $nombre = trim((string) ($_POST['nombre'] ?? ''));
                if ($nombre === '') {
                    throw new \InvalidArgumentException('El nombre del nivel es obligatorio.');
                }
                Nivel::create($cid, $nombre);
                Session::flash('success', 'Nivel académico creado.');
            } elseif ($entity === 'grado') {
                $input = [
                    'periodo_id' => (string) ($_POST['periodo_id'] ?? ''),
                    'nivel_id'   => (string) ($_POST['nivel_id'] ?? ''),
                    'grado'      => trim((string) ($_POST['grado'] ?? '')),
                    'seccion'    => trim((string) ($_POST['seccion'] ?? '')),
                    'vacantes'   => (string) ($_POST['vacantes'] ?? '30'),
                ];
                $errors = Validator::validate($input, [
                    'periodo_id' => 'required|integer', 'nivel_id' => 'required|integer',
                    'grado' => 'required', 'seccion' => 'required', 'vacantes' => 'required|integer',
                ]);
                if ($errors !== []) {
                    throw new \InvalidArgumentException('Revisa los datos del grado y sección.');
                }
                $id = (int) ($_POST['id'] ?? 0);
                $periodo = (int) $input['periodo_id'];
                $nivel = (int) $input['nivel_id'];
                $vacantes = (int) $input['vacantes'];
                if ($id > 0) {
                    GradoSeccion::update($cid, $id, $periodo, $nivel, $input['grado'], $input['seccion'], $vacantes);
                    Session::flash('success', 'Grado/sección actualizado.');
                } else {
                    GradoSeccion::create($cid, $periodo, $nivel, $input['grado'], $input['seccion'], $vacantes);
                    Session::flash('success', 'Grado/sección creado.');
                }
            } else {
                throw new \InvalidArgumentException('Entidad no válida.');
            }
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo guardar.' . $detail]);
        }

        $this->redirect(url('academico', ['tab' => $tab, 'periodo_id' => (int) ($_POST['periodo_id'] ?? 0)]));
    }

    public function activar(): void
    {
        RbacMiddleware::forModule('nivel_academico');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('academico', ['tab' => 'periodos']));
        }
        Periodo::activar(Auth::colegioId() ?? 0, (int) ($_POST['id'] ?? 0));
        Session::flash('success', 'Periodo activado.');
        $this->redirect(url('academico', ['tab' => 'periodos']));
    }

    public function delete(): void
    {
        RbacMiddleware::forModule('nivel_academico');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('academico'));
        }
        $cid = Auth::colegioId() ?? 0;
        $entity = (string) ($_POST['entity'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);
        $tab = $entity === 'nivel' ? 'niveles' : 'grados';

        if ($entity === 'nivel') {
            $ok = Nivel::delete($cid, $id);
        } elseif ($entity === 'grado') {
            $ok = GradoSeccion::delete($cid, $id);
        } else {
            $ok = false;
        }

        Session::flash($ok ? 'success' : 'errors', $ok
            ? 'Registro eliminado.'
            : ['general' => 'No se pudo eliminar (puede tener registros asociados).']);
        $this->redirect(url('academico', ['tab' => $tab, 'periodo_id' => (int) ($_POST['periodo_id'] ?? 0)]));
    }
}
