<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Middlewares\RbacMiddleware;
use App\Services\ConciliacionService;
use Session;
use Throwable;

/** Revisión de anomalías de cobranza (duplicados, sobrepagos, estados). */
final class ConciliacionController extends Controller
{
    private static function soloFinanzas(): void
    {
        if (!Auth::hasRole('superadmin', 'director', 'tesoreria')) {
            abort(403, 'Solo tesorería y dirección pueden revisar la conciliación.');
        }
    }

    public function index(): void
    {
        RbacMiddleware::forModule('conciliacion');
        self::soloFinanzas();

        $cid = Auth::colegioId() ?? 0;
        $tipo = (string) ($_GET['tipo'] ?? 'todos');
        if ($tipo !== 'todos' && !array_key_exists($tipo, ConciliacionService::TIPOS)) {
            $tipo = 'todos';
        }
        $estado = (string) ($_GET['estado'] ?? 'pendientes');
        if (!in_array($estado, ['pendientes', 'revisadas', 'todas'], true)) {
            $estado = 'pendientes';
        }

        $this->view('conciliacion/index', [
            'anomalias' => ConciliacionService::anomalias($cid, $tipo, $estado),
            'resumen'   => ConciliacionService::resumen($cid),
            'tipos'     => ConciliacionService::TIPOS,
            'tipo'      => $tipo,
            'estado'    => $estado,
            'errors'    => Session::pullFlash('errors', []),
            'success'   => Session::pullFlash('success'),
        ]);
    }

    public function revisar(): void
    {
        RbacMiddleware::forModule('conciliacion');
        self::soloFinanzas();

        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('conciliacion'));
        }

        $cid = Auth::colegioId() ?? 0;
        $clave = (string) ($_POST['clave'] ?? '');
        $tipo = (string) ($_POST['tipo'] ?? '');
        $nota = (string) ($_POST['nota'] ?? '');

        try {
            ConciliacionService::revisar($cid, $clave, $tipo, Auth::id() ?? 0, $nota);
            Session::flash('success', 'Anomalía marcada como revisada.');
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo registrar la revisión.' . $detail]);
        }

        $this->redirect(url('conciliacion'));
    }
}
