<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Pdf;
use App\Middlewares\RbacMiddleware;
use App\Models\Pago;
use App\Models\Periodo;
use App\Services\ComprobanteService;
use Session;

/** Comprobantes de pago individuales y en lote (PDF). */
final class ComprobanteController extends Controller
{
    private function cid(): int
    {
        return Auth::colegioId() ?? 0;
    }

    private function filtros(): array
    {
        return [
            'periodo_id' => (int) ($_GET['periodo_id'] ?? 0),
            'desde' => (string) ($_GET['desde'] ?? ''),
            'hasta' => (string) ($_GET['hasta'] ?? ''),
            'metodo' => (string) ($_GET['metodo'] ?? 'todos'),
        ];
    }

    public function index(): void
    {
        RbacMiddleware::forModule('control_pdf');
        $f = $this->filtros();
        $cid = $this->cid();

        $this->view('comprobantes/index', [
            'pagos'    => Pago::paraComprobantes(
                $cid, $f['periodo_id'] ?: null, $f['desde'], $f['hasta'], $f['metodo']
            ),
            'periodos' => Periodo::all($cid),
            'filtros'  => $f,
            'errors'   => Session::pullFlash('errors', []),
            'success'  => Session::pullFlash('success'),
        ]);
    }

    public function pdf(): void
    {
        RbacMiddleware::forModule('control_pdf');
        $pago = Pago::findComprobante($this->cid(), (int) ($_GET['id'] ?? 0));
        if ($pago === null) {
            abort(404, 'Comprobante no encontrado');
        }

        $pdf = new Pdf('Comprobante de pago', true);
        ComprobanteService::render($pdf, $pago);
        $pdf->download('comprobante_' . str_pad((string) $pago['id'], 6, '0', STR_PAD_LEFT) . '.pdf');
    }

    public function lote(): void
    {
        RbacMiddleware::forModule('control_pdf');
        $f = $this->filtros();
        $pagos = Pago::paraComprobantes(
            $this->cid(), $f['periodo_id'] ?: null, $f['desde'], $f['hasta'], $f['metodo']
        );

        if ($pagos === []) {
            Session::flash('errors', ['general' => 'No hay comprobantes para exportar con esos filtros.']);
            $this->redirect(url('comprobantes', $f));
        }

        $pdf = new Pdf('Comprobantes de pago', true);
        foreach ($pagos as $i => $pago) {
            if ($i > 0) {
                $pdf->newPage();
            }
            ComprobanteService::render($pdf, $pago);
        }
        $pdf->download('comprobantes_lote_' . date('Ymd') . '.pdf');
    }
}
