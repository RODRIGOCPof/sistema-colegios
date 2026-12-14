<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Middlewares\RbacMiddleware;
use App\Services\VencimientoService;
use Session;
use Throwable;

/** Cuentas vencidas y avisos automáticos por fecha. */
final class VencimientoController extends Controller
{
    /** Los avisos de deuda solo los gestiona personal administrativo. */
    private static function soloAdministrativos(): void
    {
        if (!Auth::hasRole('superadmin', 'director', 'secretaria', 'tesoreria')) {
            abort(403, 'Solo el personal administrativo puede gestionar avisos de vencimiento.');
        }
    }

    public function index(): void
    {
        RbacMiddleware::forModule('notificaciones');
        self::soloAdministrativos();
        $cid = Auth::colegioId() ?? 0;
        $cuentas = VencimientoService::vencidas($cid);
        $saldo = 0.0;
        foreach ($cuentas as $cuenta) {
            $saldo += (float) $cuenta['saldo'];
        }

        $this->view('vencimientos/index', [
            'cuentas' => $cuentas,
            'saldo'   => round($saldo, 2),
            'dias'    => (int) env('RECORDATORIO_DIAS', 7),
            'errors'  => Session::pullFlash('errors', []),
            'success' => Session::pullFlash('success'),
        ]);
    }

    public function enviar(): void
    {
        RbacMiddleware::forModule('notificaciones');
        self::soloAdministrativos();
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('vencimientos'));
        }

        $cid = Auth::colegioId() ?? 0;
        $dias = max(1, min(90, (int) ($_POST['dias'] ?? 7)));
        $force = isset($_POST['force']);

        try {
            $r = VencimientoService::enviarAvisos($cid, $dias, $force, false);
            Session::flash('success', sprintf(
                'Avisos de vencimiento: %d enviados, %d omitidos, %d fallidos.',
                $r['enviados'], $r['omitidos'], $r['fallidos']
            ));
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudieron enviar los avisos.' . $detail]);
        }
        $this->redirect(url('vencimientos'));
    }
}
