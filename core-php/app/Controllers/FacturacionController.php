<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Pdf;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\Facturacion;
use App\Services\FacturacionService;
use Session;
use Throwable;

/** Emisión, consulta, firma y anulación de comprobantes electrónicos. */
final class FacturacionController extends Controller
{
    private static function autorizar(): void
    {
        RbacMiddleware::forModule('facturacion');
        if (!Auth::hasRole('superadmin', 'director', 'tesoreria')) {
            abort(403, 'Solo tesorería y dirección pueden facturar.');
        }
    }

    private static function csrf(): void
    {
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            redirect(url('facturacion'));
        }
    }

    private static function filtros(): array
    {
        return [
            'tipo'   => (string) ($_GET['tipo'] ?? 'todos'),
            'estado' => (string) ($_GET['estado'] ?? 'todos'),
            'desde'  => trim((string) ($_GET['desde'] ?? '')),
            'hasta'  => trim((string) ($_GET['hasta'] ?? '')),
            'q'      => trim((string) ($_GET['q'] ?? '')),
        ];
    }

    public function index(): void
    {
        self::autorizar();
        $cid = Auth::colegioId() ?? 0;
        $f = self::filtros();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $this->view('facturacion/index', [
            'comprobantes' => Facturacion::comprobantes(
                $cid, $f['tipo'], $f['estado'], $f['desde'], $f['hasta'], $f['q'],
                $perPage, ($page - 1) * $perPage
            ),
            'total'     => Facturacion::count($cid, $f['tipo'], $f['estado'], $f['desde'], $f['hasta'], $f['q']),
            'page'      => $page,
            'perPage'   => $perPage,
            'filtros'   => $f,
            'series'    => Facturacion::series($cid),
            'pagos'     => Facturacion::pagosFacturables($cid),
            'resumen'   => Facturacion::resumen($cid),
            'tipos'     => Facturacion::TIPOS,
            'estados'   => Facturacion::ESTADOS,
            'errors'    => Session::pullFlash('errors', []),
            'success'   => Session::pullFlash('success'),
        ]);
    }

    public function crearSerie(): void
    {
        self::autorizar();
        self::csrf();
        $cid = Auth::colegioId() ?? 0;
        $input = [
            'tipo'  => (string) ($_POST['tipo'] ?? 'boleta'),
            'serie' => strtoupper(trim((string) ($_POST['serie'] ?? ''))),
        ];

        $errors = Validator::validate($input, [
            'tipo'  => 'required|in:boleta,factura',
            'serie' => 'required',
        ]);
        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            redirect(url('facturacion'));
        }

        try {
            FacturacionService::crearSerie($cid, $input['tipo'], $input['serie']);
            Session::forget('_old_input');
            Session::flash('success', 'Serie creada con correlativo en 0.');
        } catch (Throwable $e) {
            self::fallo($e, $input);
        }
        redirect(url('facturacion'));
    }

    public function toggleSerie(): void
    {
        self::autorizar();
        self::csrf();
        $cid = Auth::colegioId() ?? 0;
        try {
            FacturacionService::toggleSerie($cid, (int) ($_POST['serie_id'] ?? 0));
            Session::flash('success', 'Estado de la serie actualizado.');
        } catch (Throwable $e) {
            self::fallo($e, []);
        }
        redirect(url('facturacion'));
    }

    public function emitir(): void
    {
        self::autorizar();
        self::csrf();
        $cid = Auth::colegioId() ?? 0;
        $input = [
            'pago_id' => (string) ($_POST['pago_id'] ?? ''),
            'tipo'    => (string) ($_POST['tipo'] ?? 'boleta'),
        ];

        $errors = Validator::validate($input, [
            'pago_id' => 'required|integer',
            'tipo'    => 'required|in:boleta,factura',
        ]);
        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            redirect(url('facturacion'));
        }

        try {
            $id = FacturacionService::emitir($cid, (int) $input['pago_id'], $input['tipo']);
            Session::forget('_old_input');
            Session::flash('success', 'Comprobante emitido con firma verificable.');
            redirect(url('facturacion', ['id' => $id]));
        } catch (Throwable $e) {
            self::fallo($e, $input);
        }
        redirect(url('facturacion'));
    }

    public function anular(): void
    {
        self::autorizar();
        self::csrf();
        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        $motivo = (string) ($_POST['motivo'] ?? '');

        try {
            FacturacionService::anular($cid, $id, Auth::id() ?? 0, $motivo);
            Session::flash('success', 'Comprobante anulado. El correlativo no se reutiliza.');
        } catch (Throwable $e) {
            self::fallo($e, []);
        }
        redirect(url('facturacion', ['id' => $id]));
    }

    public function verificar(): void
    {
        self::autorizar();
        self::csrf();
        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);

        try {
            if (FacturacionService::verificar($cid, $id)) {
                Session::flash('success', 'Firma válida: el comprobante no ha sido modificado.');
            } else {
                Session::flash('errors', ['general' => 'La firma no coincide: el comprobante pudo haber sido alterado.']);
            }
        } catch (Throwable $e) {
            self::fallo($e, []);
        }
        redirect(url('facturacion', ['id' => $id]));
    }

    public function pdf(): void
    {
        self::autorizar();
        $cid = Auth::colegioId() ?? 0;
        $comprobante = Facturacion::find($cid, (int) ($_GET['id'] ?? 0));
        if ($comprobante === null) {
            abort(404, 'Comprobante no encontrado');
        }

        $pdf = new Pdf('Comprobante electrónico');
        FacturacionService::renderPdf($pdf, $comprobante);
        $pdf->download('factura_' . preg_replace('/[^A-Za-z0-9-]/', '_', (string) $comprobante['numero']) . '.pdf');
    }

    private static function fallo(Throwable $e, array $input): void
    {
        if ($input !== []) {
            Session::set('_old_input', $input);
        }
        $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
        Session::flash('errors', ['general' => 'No se pudo completar la operación.' . $detail]);
    }
}
