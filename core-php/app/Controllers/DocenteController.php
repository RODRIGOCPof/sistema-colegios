<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\Docente;
use App\Models\Usuario;
use Session;
use Throwable;

/** Gestión de docentes del colegio. */
final class DocenteController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('docentes');

        $cid = Auth::colegioId() ?? 0;
        $q = trim((string) ($_GET['q'] ?? ''));
        $estado = (string) ($_GET['estado'] ?? 'todos');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;

        $this->view('docentes/index', [
            'docentes' => Docente::all($cid, $q, $estado, $perPage, ($page - 1) * $perPage),
            'total'    => Docente::count($cid, $q, $estado),
            'page'     => $page,
            'perPage'  => $perPage,
            'q'        => $q,
            'estado'   => $estado,
            'stats'    => Docente::stats($cid),
            'errors'   => Session::pullFlash('errors', []),
            'success'  => Session::pullFlash('success'),
        ]);
    }

    public function create(): void
    {
        RbacMiddleware::forModule('docentes');
        $this->form(null);
    }

    public function edit(): void
    {
        RbacMiddleware::forModule('docentes');
        $docente = Docente::find(Auth::colegioId() ?? 0, (int) ($_GET['id'] ?? 0));
        if ($docente === null) {
            abort(404, 'Docente no encontrado');
        }
        $this->form($docente);
    }

    private function form(?array $docente): void
    {
        $cid = Auth::colegioId() ?? 0;
        $this->view('docentes/form', [
            'docente'  => $docente,
            'usuarios' => Docente::usuariosDocente($cid),
            'errors'   => Session::pullFlash('errors', []),
        ]);
    }

    public function store(): void
    {
        RbacMiddleware::forModule('docentes');
        $this->guardar(false);
    }

    public function update(): void
    {
        RbacMiddleware::forModule('docentes');
        $this->guardar(true);
    }

    private function guardar(bool $esEdicion): void
    {
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido. Vuelve a intentarlo.']);
            $this->redirect(url('docentes'));
        }

        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        $input = [
            'dni'          => trim((string) ($_POST['dni'] ?? '')),
            'nombres'      => trim((string) ($_POST['nombres'] ?? '')),
            'apellidos'    => trim((string) ($_POST['apellidos'] ?? '')),
            'especialidad' => trim((string) ($_POST['especialidad'] ?? '')),
            'telefono'     => trim((string) ($_POST['telefono'] ?? '')),
            'email'        => trim((string) ($_POST['email'] ?? '')),
            'usuario_id'   => (string) ($_POST['usuario_id'] ?? ''),
            'estado'       => (string) ($_POST['estado'] ?? 'activo'),
        ];

        $rules = [
            'dni'       => 'required|min:8',
            'nombres'   => 'required|min:2',
            'apellidos' => 'required|min:2',
            'estado'    => 'in:activo,inactivo',
        ];
        if ($input['email'] !== '') {
            $rules['email'] = 'email';
        }
        if ($input['usuario_id'] !== '') {
            $rules['usuario_id'] = 'integer';
        }

        $errors = Validator::validate($input, $rules);

        if (Docente::dniExiste($cid, $input['dni'], $esEdicion ? $id : null)) {
            $errors['dni'] = 'Ya existe un docente con ese DNI en el colegio.';
        }
        if ($input['usuario_id'] !== '') {
            $u = Usuario::findInColegio($cid, (int) $input['usuario_id']);
            if ($u === null || $u['rol'] !== 'docente') {
                $errors['usuario_id'] = 'La cuenta vinculada debe pertenecer al colegio con rol docente.';
            }
        }

        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url($esEdicion ? 'docentes/edit' : 'docentes/create', $esEdicion ? ['id' => $id] : []));
        }

        try {
            if ($esEdicion) {
                if (Docente::find($cid, $id) === null) {
                    abort(404, 'Docente no encontrado');
                }
                Docente::update($cid, $id, $input);
                Session::flash('success', 'Docente actualizado correctamente.');
            } else {
                Docente::create($cid, $input);
                Session::flash('success', 'Docente registrado correctamente.');
            }
            Session::forget('_old_input');
            $this->redirect(url('docentes'));
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo guardar el docente.' . $detail]);
            Session::set('_old_input', $input);
            $this->redirect(url($esEdicion ? 'docentes/edit' : 'docentes/create', $esEdicion ? ['id' => $id] : []));
        }
    }

    public function toggle(): void
    {
        RbacMiddleware::forModule('docentes');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('docentes'));
        }
        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        $docente = Docente::find($cid, $id);
        if ($docente === null) {
            abort(404, 'Docente no encontrado');
        }
        $nuevo = $docente['estado'] === 'activo' ? 'inactivo' : 'activo';
        Docente::setEstado($cid, $id, $nuevo);
        Session::flash('success', $nuevo === 'activo' ? 'Docente activado.' : 'Docente desactivado.');
        $this->redirect(url('docentes'));
    }
}
