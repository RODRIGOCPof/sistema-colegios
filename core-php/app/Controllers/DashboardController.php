<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Middlewares\AuthMiddleware;
use App\Models\Colegio;
use App\Models\Modulo;
use Session;

/** Panel de Módulos: catálogo filtrado por el rol del usuario. */
final class DashboardController extends Controller
{
    public function index(): void
    {
        AuthMiddleware::handle();

        $rol = Auth::rol() ?? '';
        $colegio = Colegio::findById(Auth::colegioId() ?? 0);

        $this->view('dashboard/index', [
            'modulos'      => Modulo::forRole($rol),
            'totalModulos' => Modulo::countAll(),
            'rol'          => $rol,
            'colegio'      => $colegio,
            'error'        => Session::pullFlash('error'),
            'success'      => Session::pullFlash('success'),
        ]);
    }
}
