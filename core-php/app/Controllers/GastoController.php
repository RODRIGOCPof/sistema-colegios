<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\CajaChica;
use App\Models\Gasto;
use App\Models\Periodo;
use App\Services\GastoService;
use Session;
use Throwable;

/** Gastos y egresos del colegio, con opción de cargarlos a caja chica. */
final class GastoController extends Controller
{
    private static function soloFinanzas(): void
    {
        if (!Auth::hasRole('superadmin', 'director', 'tesoreria')) {
            abort(403, 'Solo tesorería y dirección pueden gestionar gastos.');
        }
    }

    public function index(): void
    {
        RbacMiddleware::forModule('gastos');
        self::soloFinanzas();

        $cid = Auth::colegioId() ?? 0;
        $periodos = Periodo::all($cid);

        $periodoId = (int) ($_GET['periodo_id'] ?? -1);
        if ($periodoId === -1) {
            $activo = Periodo::active($cid);
            $periodoId = $activo ? (int) $activo['id'] : 0;
        }

        $estado = (string) ($_GET['estado'] ?? 'todos');
        if ($estado !== 'todos' && !array_key_exists($estado, Gasto::ESTADOS)) {
            $estado = 'todos';
        }
        $categoria = (string) ($_GET['categoria'] ?? 'todas');
        if ($categoria !== 'todas' && !in_array($categoria, Gasto::CATEGORIAS, true)) {
            $categoria = 'todas';
        }
        $search = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        CajaChica::ensureDefault($cid);
        $cajas = array_values(array_filter(
            CajaChica::all($cid),
            static fn(array $c): bool => (bool) $c['activo']
        ));

        $this->view('gastos/index', [
            'gastos'      => Gasto::all($cid, $periodoId, $estado, $categoria, $search, $perPage, ($page - 1) * $perPage),
            'total'       => Gasto::count($cid, $periodoId, $estado, $categoria, $search),
            'page'        => $page,
            'perPage'     => $perPage,
            'periodos'    => $periodos,
            'periodoId'   => $periodoId,
            'estado'      => $estado,
            'categoria'   => $categoria,
            'search'      => $search,
            'cajas'       => $cajas,
            'categorias'  => Gasto::CATEGORIAS,
            'comprobantes'=> Gasto::COMPROBANTES,
            'metodos'     => Gasto::METODOS,
            'resumen'     => Gasto::resumen($cid, $periodoId),
            'porCategoria'=> Gasto::porCategoria($cid, $periodoId),
            'errors'      => Session::pullFlash('errors', []),
            'success'     => Session::pullFlash('success'),
        ]);
    }

    public function store(): void
    {
        RbacMiddleware::forModule('gastos');
        self::soloFinanzas();

        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('gastos'));
        }

        $cid = Auth::colegioId() ?? 0;
        $input = [
            'periodo_id'        => (string) ($_POST['periodo_id'] ?? ''),
            'caja_chica_id'     => (string) ($_POST['caja_chica_id'] ?? '0'),
            'categoria'         => trim((string) ($_POST['categoria'] ?? '')),
            'descripcion'       => trim((string) ($_POST['descripcion'] ?? '')),
            'proveedor'         => trim((string) ($_POST['proveedor'] ?? '')),
            'comprobante_tipo'  => (string) ($_POST['comprobante_tipo'] ?? 'boleta'),
            'comprobante_numero'=> trim((string) ($_POST['comprobante_numero'] ?? '')),
            'monto'             => trim((string) ($_POST['monto'] ?? '')),
            'metodo_pago'       => (string) ($_POST['metodo_pago'] ?? 'efectivo'),
            'fecha_gasto'       => trim((string) ($_POST['fecha_gasto'] ?? '')),
        ];

        $errors = Validator::validate($input, [
            'periodo_id'       => 'required|integer',
            'categoria'        => 'required|in:' . implode(',', Gasto::CATEGORIAS),
            'descripcion'      => 'required|min:3',
            'monto'            => 'required',
            'metodo_pago'      => 'required|in:' . implode(',', array_keys(Gasto::METODOS)),
            'comprobante_tipo' => 'required|in:' . implode(',', array_keys(Gasto::COMPROBANTES)),
            'fecha_gasto'      => 'required|date',
        ]);

        if ($input['monto'] !== '' && (!is_numeric($input['monto']) || (float) $input['monto'] <= 0)) {
            $errors['monto'] = 'El monto debe ser mayor a cero.';
        }
        if (mb_strlen($input['descripcion']) > 180) {
            $errors['descripcion'] = 'La descripción no puede superar 180 caracteres.';
        }
        if (mb_strlen($input['proveedor']) > 120) {
            $errors['proveedor'] = 'El proveedor no puede superar 120 caracteres.';
        }
        if (mb_strlen($input['comprobante_numero']) > 40) {
            $errors['comprobante_numero'] = 'El número de comprobante no puede superar 40 caracteres.';
        }

        $periodoId = (int) $input['periodo_id'];
        if ($periodoId > 0 && Periodo::find($cid, $periodoId) === null) {
            $errors['periodo_id'] = 'Periodo no válido para este colegio.';
        }
        $cajaId = (int) $input['caja_chica_id'];
        if ($cajaId > 0) {
            $caja = CajaChica::find($cid, $cajaId);
            if ($caja === null) {
                $errors['caja_chica_id'] = 'Caja chica no válida.';
            } elseif (!(bool) $caja['activo']) {
                $errors['caja_chica_id'] = 'La caja chica seleccionada está inactiva.';
            }
        }

        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url('gastos'));
        }

        try {
            GastoService::registrar($cid, [
                'periodo_id'        => $periodoId,
                'caja_chica_id'     => $cajaId,
                'categoria'         => $input['categoria'],
                'descripcion'       => $input['descripcion'],
                'proveedor'         => $input['proveedor'],
                'comprobante_tipo'  => $input['comprobante_tipo'],
                'comprobante_numero'=> $input['comprobante_numero'],
                'monto'             => (float) $input['monto'],
                'metodo_pago'       => $input['metodo_pago'],
                'fecha_gasto'       => $input['fecha_gasto'],
            ], Auth::id() ?? 0);
            Session::forget('_old_input');
            Session::flash('success', $cajaId > 0
                ? 'Gasto registrado y descontado de la caja chica.'
                : 'Gasto registrado.');
        } catch (Throwable $e) {
            Session::set('_old_input', $input);
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo registrar el gasto.' . $detail]);
        }
        $this->redirect(url('gastos'));
    }

    public function anular(): void
    {
        RbacMiddleware::forModule('gastos');
        self::soloFinanzas();

        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('gastos'));
        }

        $cid = Auth::colegioId() ?? 0;
        $gastoId = (int) ($_POST['id'] ?? 0);
        $motivo = (string) ($_POST['motivo'] ?? '');

        try {
            GastoService::anular($cid, $gastoId, Auth::id() ?? 0, $motivo);
            Session::flash('success', 'Gasto anulado y monto revertido a la caja chica si correspondía.');
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo anular el gasto.' . $detail]);
        }
        $this->redirect(url('gastos'));
    }
}
