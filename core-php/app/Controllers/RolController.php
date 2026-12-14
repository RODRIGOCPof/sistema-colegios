<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Middlewares\RbacMiddleware;
use App\Models\Modulo;
use Session;
use Throwable;

/** Gestión de permisos RBAC por rol sobre el catálogo de módulos. */
final class RolController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('roles_permisos');

        $roles = Modulo::CONFIGURABLE_ROLES;
        $rol = (string) ($_GET['rol'] ?? 'director');
        if (!in_array($rol, $roles, true)) {
            $rol = 'director';
        }

        $modulos = Modulo::allActive();
        $asignados = array_flip(Modulo::idsForRole($rol));

        $this->view('roles/index', [
            'rol'          => $rol,
            'roles'        => $roles,
            'modulos'      => $modulos,
            'totalModulos' => count($modulos),
            'asignados'    => $asignados,
            'counts'       => Modulo::countsByRole(),
            'errors'       => Session::pullFlash('errors', []),
            'success'      => Session::pullFlash('success'),
        ]);
    }

    public function save(): void
    {
        RbacMiddleware::forModule('roles_permisos');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido. Vuelve a intentarlo.']);
            $this->redirect(url('roles'));
        }

        $rol = (string) ($_POST['rol'] ?? '');
        if (!in_array($rol, Modulo::CONFIGURABLE_ROLES, true)) {
            Session::flash('errors', ['general' => 'Rol no válido o protegido.']);
            $this->redirect(url('roles'));
        }

        $seleccionados = is_array($_POST['modulos'] ?? null) ? $_POST['modulos'] : [];

        try {
            $total = Modulo::syncRole($rol, $seleccionados);
            Session::flash('success', "Permisos actualizados para el rol «{$rol}»: {$total} módulos asignados.");
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudieron guardar los permisos.' . $detail]);
        }

        $this->redirect(url('roles', ['rol' => $rol]));
    }
}
