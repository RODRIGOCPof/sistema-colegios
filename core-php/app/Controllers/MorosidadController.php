<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Middlewares\RbacMiddleware;
use App\Services\MorosidadService;
use Session;
use Throwable;

/** Vista y disparo manual de recordatorios de morosidad. */
final class MorosidadController extends Controller
{
    /** Los avisos de deuda solo los gestiona personal administrativo. */
    private static function soloAdministrativos(): void
    {
        if (!Auth::hasRole('superadmin', 'director', 'secretaria', 'tesoreria')) {
            abort(403, 'Solo el personal administrativo puede gestionar recordatorios de deuda.');
        }
    }

    public function index(): void
    {
        RbacMiddleware::forModule('notificaciones');
        self::soloAdministrativos();
        $cid = Auth::colegioId() ?? 0;
        $deudores = MorosidadService::deudores($cid);
        $saldo = 0.0;
        foreach ($deudores as $d) {
            $saldo += (float) $d['saldo'];
        }

        $this->view('morosidad/index', [
            'deudores' => $deudores,
            'saldo'    => round($saldo, 2),
            'dias'     => (int) (env('RECORDATORIO_DIAS', 7)),
            'errors'   => Session::pullFlash('errors', []),
            'success'  => Session::pullFlash('success'),
        ]);
    }

    public function enviar(): void
    {
        RbacMiddleware::forModule('notificaciones');
        self::soloAdministrativos();
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('morosidad'));
        }

        $cid = Auth::colegioId() ?? 0;
        $dias = max(1, min(90, (int) ($_POST['dias'] ?? 7)));
        $force = isset($_POST['force']);

        try {
            $r = MorosidadService::enviarRecordatorios($cid, $dias, $force, false);
            Session::flash('success', sprintf(
                'Recordatorios: %d enviados, %d omitidos, %d fallidos (de %d deudores).',
                $r['enviados'], $r['omitidos'], $r['fallidos'], count($r['detalle'])
            ));
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudieron enviar los recordatorios.' . $detail]);
        }
        $this->redirect(url('morosidad'));
    }
}
