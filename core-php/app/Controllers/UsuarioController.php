<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\Usuario;
use Session;
use Throwable;

/** Administración de usuarios del colegio y asignación de roles. */
final class UsuarioController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('usuarios');

        $cid = Auth::colegioId() ?? 0;
        $q = trim((string) ($_GET['q'] ?? ''));
        $rol = (string) ($_GET['rol'] ?? 'todos');
        $estado = (string) ($_GET['estado'] ?? 'todos');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;

        $this->view('usuarios/index', [
            'usuarios' => Usuario::all($cid, $q, $rol, $estado, $perPage, ($page - 1) * $perPage),
            'total'    => Usuario::count($cid, $q, $rol, $estado),
            'page'     => $page,
            'perPage'  => $perPage,
            'q'        => $q,
            'rol'      => $rol,
            'estado'   => $estado,
            'roles'    => Usuario::ROLES,
            'stats'    => Usuario::stats($cid),
            'errors'   => Session::pullFlash('errors', []),
            'success'  => Session::pullFlash('success'),
        ]);
    }

    public function create(): void
    {
        RbacMiddleware::forModule('usuarios');
        $this->form(null);
    }

    public function edit(): void
    {
        RbacMiddleware::forModule('usuarios');
        $cid = Auth::colegioId() ?? 0;
        $usuario = Usuario::findInColegio($cid, (int) ($_GET['id'] ?? 0));
        if ($usuario === null) {
            abort(404, 'Usuario no encontrado');
        }
        if ($usuario['rol'] === 'superadmin' && !Auth::hasRole('superadmin')) {
            abort(403, 'Solo un superadmin puede editar cuentas superadmin.');
        }
        $this->form($usuario);
    }

    private function form(?array $usuario): void
    {
        $rolesDisponibles = Auth::hasRole('superadmin')
            ? Usuario::ROLES
            : array_values(array_filter(Usuario::ROLES, static fn(string $r): bool => $r !== 'superadmin'));

        $this->view('usuarios/form', [
            'usuario' => $usuario,
            'roles'   => $rolesDisponibles,
            'errors'  => Session::pullFlash('errors', []),
        ]);
    }

    public function store(): void
    {
        RbacMiddleware::forModule('usuarios');
        $this->guardar(false);
    }

    public function update(): void
    {
        RbacMiddleware::forModule('usuarios');
        $this->guardar(true);
    }

    private function guardar(bool $esEdicion): void
    {
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido. Vuelve a intentarlo.']);
            $this->redirect(url('usuarios'));
        }

        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        $rolesPermitidos = Auth::hasRole('superadmin')
            ? Usuario::ROLES
            : array_values(array_filter(Usuario::ROLES, static fn(string $r): bool => $r !== 'superadmin'));

        $input = [
            'nombres'   => trim((string) ($_POST['nombres'] ?? '')),
            'apellidos' => trim((string) ($_POST['apellidos'] ?? '')),
            'email'     => mb_strtolower(trim((string) ($_POST['email'] ?? ''))),
            'rol'       => (string) ($_POST['rol'] ?? 'docente'),
            'password'  => (string) ($_POST['password'] ?? ''),
            'activo'    => isset($_POST['activo']) ? '1' : '0',
        ];

        $rules = [
            'nombres'   => 'required|min:2',
            'apellidos' => 'required|min:2',
            'email'     => 'required|email',
            'rol'       => 'required|in:' . implode(',', $rolesPermitidos),
        ];
        if (!$esEdicion || $input['password'] !== '') {
            $rules['password'] = 'required|min:6';
        }

        $errors = Validator::validate($input, $rules);

        if (Usuario::emailExiste($cid, $input['email'], $esEdicion ? $id : null)) {
            $errors['email'] = 'Ya existe un usuario con ese correo en el colegio.';
        }

        if ($esEdicion) {
            $actual = Usuario::findInColegio($cid, $id);
            if ($actual === null) {
                abort(404, 'Usuario no encontrado');
            }
            if ($actual['rol'] === 'superadmin' && !Auth::hasRole('superadmin')) {
                abort(403, 'Solo un superadmin puede editar cuentas superadmin.');
            }
            if ($id === Auth::id() && $input['activo'] !== '1') {
                $errors['activo'] = 'No puedes desactivar tu propia cuenta.';
            }
        }

        if ($errors !== []) {
            $old = $input;
            unset($old['password']);
            Session::set('_old_input', $old);
            Session::flash('errors', $errors);
            $this->redirect(url($esEdicion ? 'usuarios/edit' : 'usuarios/create', $esEdicion ? ['id' => $id] : []));
        }

        try {
            $payload = [
                'nombres'   => $input['nombres'],
                'apellidos' => $input['apellidos'],
                'email'     => $input['email'],
                'rol'       => $input['rol'],
                'password'  => $input['password'],
                'activo'    => $input['activo'] === '1',
            ];

            if ($esEdicion) {
                Usuario::update($cid, $id, $payload);
                Session::flash('success', 'Usuario actualizado correctamente.');
            } else {
                Usuario::create($cid, $payload);
                Session::flash('success', 'Usuario creado correctamente.');
            }

            Session::forget('_old_input');
            $this->redirect(url('usuarios'));
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo guardar el usuario.' . $detail]);
            $old = $input;
            unset($old['password']);
            Session::set('_old_input', $old);
            $this->redirect(url($esEdicion ? 'usuarios/edit' : 'usuarios/create', $esEdicion ? ['id' => $id] : []));
        }
    }

    public function toggle(): void
    {
        RbacMiddleware::forModule('usuarios');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('usuarios'));
        }

        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        $usuario = Usuario::findInColegio($cid, $id);
        if ($usuario === null) {
            abort(404, 'Usuario no encontrado');
        }
        if ($usuario['rol'] === 'superadmin' && !Auth::hasRole('superadmin')) {
            abort(403, 'Solo un superadmin puede modificar cuentas superadmin.');
        }
        if ($id === Auth::id()) {
            Session::flash('errors', ['general' => 'No puedes desactivar tu propia cuenta.']);
            $this->redirect(url('usuarios'));
        }

        $nuevoEstado = !(bool) $usuario['activo'];
        Usuario::setActivo($cid, $id, $nuevoEstado);
        Session::flash('success', $nuevoEstado ? 'Usuario activado.' : 'Usuario desactivado.');
        $this->redirect(url('usuarios'));
    }
}
