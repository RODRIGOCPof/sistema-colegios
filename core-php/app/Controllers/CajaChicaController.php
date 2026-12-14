<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\CajaChica;
use Session;
use Throwable;

/** Cajas chicas del colegio: fondo, reposiciones y movimientos. */
final class CajaChicaController extends Controller
{
    private static function soloFinanzas(): void
    {
        if (!Auth::hasRole('superadmin', 'director', 'tesoreria')) {
            abort(403, 'Solo tesorería y dirección pueden gestionar la caja chica.');
        }
    }

    public function index(): void
    {
        RbacMiddleware::forModule('caja_chica');
        self::soloFinanzas();

        $cid = Auth::colegioId() ?? 0;
        CajaChica::ensureDefault($cid);

        $cajas = CajaChica::all($cid);
        $cajaId = (int) ($_GET['caja'] ?? 0);
        $caja = $cajaId > 0 ? CajaChica::find($cid, $cajaId) : null;
        if ($caja === null) {
            $caja = $cajas[0] ?? null;
            $cajaId = $caja ? (int) $caja['id'] : 0;
        }

        $this->view('caja_chica/index', [
            'cajas'       => $cajas,
            'cajaId'      => $cajaId,
            'caja'        => $caja,
            'movimientos' => $cajaId > 0 ? CajaChica::movimientos($cid, $cajaId, 100) : [],
            'resumen'     => CajaChica::resumen($cid),
            'errors'      => Session::pullFlash('errors', []),
            'success'     => Session::pullFlash('success'),
        ]);
    }

    public function crear(): void
    {
        RbacMiddleware::forModule('caja_chica');
        self::soloFinanzas();

        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('caja_chica'));
        }

        $cid = Auth::colegioId() ?? 0;
        $input = [
            'nombre'        => trim((string) ($_POST['nombre'] ?? '')),
            'responsable'   => trim((string) ($_POST['responsable'] ?? '')),
            'fondo_inicial' => trim((string) ($_POST['fondo_inicial'] ?? '0')),
        ];

        $errors = Validator::validate($input, [
            'nombre' => 'required|min:3',
        ]);
        if (!is_numeric($input['fondo_inicial']) || (float) $input['fondo_inicial'] < 0) {
            $errors['fondo_inicial'] = 'El fondo inicial debe ser un monto válido.';
        }
        if (mb_strlen($input['nombre']) > 80) {
            $errors['nombre'] = 'El nombre no puede superar 80 caracteres.';
        }
        if (mb_strlen($input['responsable']) > 120) {
            $errors['responsable'] = 'El responsable no puede superar 120 caracteres.';
        }
        if ($input['nombre'] !== '' && CajaChica::nombreExiste($cid, $input['nombre'])) {
            $errors['nombre'] = 'Ya existe una caja chica con ese nombre.';
        }

        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url('caja_chica'));
        }

        try {
            $id = CajaChica::create(
                $cid,
                $input['nombre'],
                $input['responsable'],
                (float) $input['fondo_inicial']
            );
            Session::forget('_old_input');
            Session::flash('success', 'Caja chica creada.');
            $this->redirect(url('caja_chica', ['caja' => $id]));
        } catch (Throwable $e) {
            Session::set('_old_input', $input);
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo crear la caja chica.' . $detail]);
        }
        $this->redirect(url('caja_chica'));
    }

    public function ingreso(): void
    {
        RbacMiddleware::forModule('caja_chica');
        self::soloFinanzas();

        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('caja_chica'));
        }

        $cid = Auth::colegioId() ?? 0;
        $input = [
            'caja_id'     => (string) ($_POST['caja_id'] ?? ''),
            'monto'       => trim((string) ($_POST['monto'] ?? '')),
            'descripcion' => trim((string) ($_POST['descripcion'] ?? '')),
            'fecha'       => trim((string) ($_POST['fecha'] ?? '')),
        ];

        $errors = Validator::validate($input, [
            'caja_id'     => 'required|integer',
            'monto'       => 'required',
            'descripcion' => 'required|min:3',
            'fecha'       => 'required|date',
        ]);
        if ($input['monto'] !== '' && (!is_numeric($input['monto']) || (float) $input['monto'] <= 0)) {
            $errors['monto'] = 'El monto debe ser mayor a cero.';
        }
        if (mb_strlen($input['descripcion']) > 180) {
            $errors['descripcion'] = 'La descripción no puede superar 180 caracteres.';
        }

        $cajaId = (int) $input['caja_id'];
        $caja = $cajaId > 0 ? CajaChica::find($cid, $cajaId) : null;
        if ($caja === null) {
            $errors['caja_id'] = 'Caja chica no válida.';
        } elseif (!(bool) $caja['activo']) {
            $errors['caja_id'] = 'La caja chica está inactiva.';
        }

        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url('caja_chica', $cajaId > 0 ? ['caja' => $cajaId] : []));
        }

        try {
            CajaChica::registrarMovimiento(
                $cid,
                $cajaId,
                Auth::id() ?? 0,
                'ingreso',
                (float) $input['monto'],
                $input['descripcion'],
                $input['fecha']
            );
            Session::forget('_old_input');
            Session::flash('success', 'Ingreso registrado en la caja chica.');
        } catch (Throwable $e) {
            Session::set('_old_input', $input);
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo registrar el movimiento.' . $detail]);
        }
        $this->redirect(url('caja_chica', $cajaId > 0 ? ['caja' => $cajaId] : []));
    }

    public function toggle(): void
    {
        RbacMiddleware::forModule('caja_chica');
        self::soloFinanzas();

        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('caja_chica'));
        }

        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        $caja = CajaChica::find($cid, $id);
        if ($caja === null) {
            Session::flash('errors', ['general' => 'Caja chica no encontrada.']);
            $this->redirect(url('caja_chica'));
        }

        $nuevo = !(bool) $caja['activo'];
        CajaChica::setActivo($cid, $id, $nuevo);
        Session::flash('success', $nuevo ? 'Caja chica activada.' : 'Caja chica desactivada.');
        $this->redirect(url('caja_chica', ['caja' => $id]));
    }
}
