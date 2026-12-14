<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\ConceptoPago;
use App\Models\Periodo;
use Session;
use Throwable;

/** Conceptos de cobro (matrícula, pensiones, etc.). */
final class ConceptoPagoController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('pagos');
        $cid = Auth::colegioId() ?? 0;

        $this->view('conceptos/index', [
            'conceptos' => ConceptoPago::all($cid),
            'periodos'  => Periodo::all($cid),
            'errors'    => Session::pullFlash('errors', []),
            'success'   => Session::pullFlash('success'),
        ]);
    }

    public function store(): void
    {
        RbacMiddleware::forModule('pagos');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('conceptos'));
        }

        $cid = Auth::colegioId() ?? 0;
        $input = [
            'id'        => (string) ($_POST['id'] ?? 0),
            'periodo_id'=> (string) ($_POST['periodo_id'] ?? ''),
            'nombre'    => trim((string) ($_POST['nombre'] ?? '')),
            'monto'     => (string) ($_POST['monto'] ?? ''),
            'vencimiento' => (string) ($_POST['fecha_vencimiento'] ?? ''),
        ];

        $errors = Validator::validate($input, [
            'periodo_id' => 'required|integer',
            'nombre'     => 'required|min:3',
            'monto'      => 'required',
        ]);
        if ($input['monto'] !== '' && (float) $input['monto'] <= 0) {
            $errors['monto'] = 'El monto debe ser mayor a cero.';
        }
        if ($input['vencimiento'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['vencimiento'])) {
            $errors['vencimiento'] = 'Fecha no válida.';
        }

        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url('conceptos'));
        }

        try {
            $periodo = (int) $input['periodo_id'];
            $nombre = $input['nombre'];
            $monto = (float) $input['monto'];
            $vencimiento = $input['vencimiento'] !== '' ? $input['vencimiento'] : null;
            $id = (int) $input['id'];
            if ($id > 0) {
                ConceptoPago::update($cid, $id, $periodo, $nombre, $monto, $vencimiento);
                Session::flash('success', 'Concepto actualizado.');
            } else {
                ConceptoPago::create($cid, $periodo, $nombre, $monto, $vencimiento);
                Session::flash('success', 'Concepto creado. Recuerda generar las pensiones.');
            }
            Session::forget('_old_input');
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo guardar.' . $detail]);
        }
        $this->redirect(url('conceptos'));
    }

    public function delete(): void
    {
        RbacMiddleware::forModule('pagos');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('conceptos'));
        }
        $cid = Auth::colegioId() ?? 0;
        $ok = ConceptoPago::delete($cid, (int) ($_POST['id'] ?? 0));
        Session::flash($ok ? 'success' : 'errors', $ok
            ? 'Concepto eliminado.'
            : ['general' => 'No se pudo eliminar: ya tiene cuentas asociadas.']);
        $this->redirect(url('conceptos'));
    }
}
