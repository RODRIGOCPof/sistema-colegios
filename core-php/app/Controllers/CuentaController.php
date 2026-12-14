<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\Cuenta;
use App\Models\Pago;
use App\Models\Periodo;
use Session;
use Throwable;

/** Tesorería: cuentas por cobrar y registro de pagos. */
final class CuentaController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('pagos');

        $cid = Auth::colegioId() ?? 0;
        $periodos = Periodo::all($cid);
        $periodoId = (int) ($_GET['periodo_id'] ?? 0);
        if ($periodoId === 0) {
            foreach ($periodos as $periodo) {
                if ((bool) $periodo['activo']) {
                    $periodoId = (int) $periodo['id'];
                    break;
                }
            }
        }
        $estado = (string) ($_GET['estado'] ?? 'todos');
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;

        $this->view('cuentas/index', [
            'cuentas'   => Cuenta::all($cid, $periodoId ?: null, $estado, $q, $perPage, ($page - 1) * $perPage),
            'total'     => Cuenta::count($cid, $periodoId ?: null, $estado, $q),
            'page'      => $page,
            'perPage'   => $perPage,
            'q'         => $q,
            'estado'    => $estado,
            'periodos'  => $periodos,
            'periodoId' => $periodoId,
            'stats'     => Cuenta::stats($cid, $periodoId ?: null),
            'errors'    => Session::pullFlash('errors', []),
            'success'   => Session::pullFlash('success'),
        ]);
    }

    public function show(): void
    {
        RbacMiddleware::forModule('pagos');
        $cid = Auth::colegioId() ?? 0;
        $cuenta = Cuenta::find($cid, (int) ($_GET['id'] ?? 0));
        if ($cuenta === null) {
            abort(404, 'Cuenta no encontrada');
        }

        $this->view('cuentas/show', [
            'cuenta'  => $cuenta,
            'pagos'   => Pago::porCuenta($cid, (int) $cuenta['id']),
            'errors'  => Session::pullFlash('errors', []),
            'success' => Session::pullFlash('success'),
        ]);
    }

    public function pagar(): void
    {
        RbacMiddleware::forModule('pagos');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('cuentas'));
        }

        $cid = Auth::colegioId() ?? 0;
        $cuentaId = (int) ($_POST['cuenta_id'] ?? 0);
        $input = [
            'monto' => (string) ($_POST['monto'] ?? ''),
            'metodo' => (string) ($_POST['metodo_pago'] ?? ''),
            'numero' => trim((string) ($_POST['numero_operacion'] ?? '')),
        ];

        $cuenta = Cuenta::find($cid, $cuentaId);
        if ($cuenta === null) {
            abort(404, 'Cuenta no encontrada');
        }

        $errors = Validator::validate($input, [
            'monto'  => 'required',
            'metodo' => 'required|in:efectivo,yape_plin,transferencia,tarjeta',
        ]);
        if ($input['monto'] !== '' && (float) $input['monto'] <= 0) {
            $errors['monto'] = 'El monto debe ser mayor a cero.';
        }
        $saldo = (float) $cuenta['monto_final'] - (float) $cuenta['pagado'];
        if ($input['monto'] !== '' && (float) $input['monto'] > $saldo + 0.01) {
            $errors['monto'] = 'El monto supera el saldo pendiente (' . money($saldo) . ').';
        }

        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url('cuentas/show', ['id' => $cuentaId]));
        }

        try {
            db()->beginTransaction();
            Pago::create($cid, $cuentaId, Auth::id() ?? 0, (float) $input['monto'], $input['metodo'], $input['numero'] ?: null);
            $total = Pago::totalCuenta($cuentaId);
            $estado = $total >= (float) $cuenta['monto_final'] - 0.01 ? 'pagado' : 'parcial';
            Cuenta::setEstado($cid, $cuentaId, $estado);
            db()->commit();

            Session::forget('_old_input');
            Session::flash('success', 'Pago registrado. Cuenta marcada como ' . $estado . '.');
        } catch (Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo registrar el pago.' . $detail]);
        }
        $this->redirect(url('cuentas/show', ['id' => $cuentaId]));
    }
}
