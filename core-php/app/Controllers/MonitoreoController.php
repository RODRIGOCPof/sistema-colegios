<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Signature;
use App\Middlewares\RbacMiddleware;
use App\Services\MonitoreoService;

/** Panel de monitoreo del sistema y eventos en vivo. */
final class MonitoreoController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('monitoreo');
        $cid = Auth::colegioId() ?? 0;
        $secret = (string) env('INTERNAL_TOKEN', '');

        $this->view('monitoreo/index', [
            'db'          => MonitoreoService::dbStatus(),
            'node'        => MonitoreoService::nodeStatus(),
            'metricas'    => MonitoreoService::metricas($cid),
            'actividad'   => MonitoreoService::actividad($cid),
            'nodeUrl'     => rtrim((string) env('NODE_PUBLIC_URL', 'http://127.0.0.1:3001'), '/'),
            'socketToken' => Signature::socketToken($cid, Auth::id() ?? 0, $secret),
        ]);
    }

    /** Endpoint ligero para sondeo desde el navegador. */
    public function health(): void
    {
        RbacMiddleware::forModule('monitoreo');
        $cid = Auth::colegioId() ?? 0;
        $db = MonitoreoService::dbStatus();
        $node = MonitoreoService::nodeStatus();

        $this->json([
            'ok' => $db['ok'] && $node['ok'],
            'db' => $db,
            'node' => $node,
            'metricas' => MonitoreoService::metricas($cid),
            'servidor' => date('Y-m-d H:i:s'),
        ]);
    }
}
