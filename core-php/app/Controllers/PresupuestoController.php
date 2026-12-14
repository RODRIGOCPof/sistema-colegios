<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\Gasto;
use App\Models\Periodo;
use App\Models\Presupuesto;
use App\Services\PresupuestoService;
use Session;
use Throwable;

/** Presupuestos por periodo con partidas y control de ejecución. */
final class PresupuestoController extends Controller
{
    private static function soloFinanzas(): void
    {
        if (!Auth::hasRole('superadmin', 'director', 'tesoreria')) {
            abort(403, 'Solo tesorería y dirección pueden gestionar presupuestos.');
        }
    }

    public function index(): void
    {
        RbacMiddleware::forModule('presupuesto');
        self::soloFinanzas();

        $cid = Auth::colegioId() ?? 0;
        $periodos = Periodo::all($cid);
        $presupuestos = Presupuesto::all($cid);

        $id = (int) ($_GET['id'] ?? 0);
        $presupuesto = null;
        foreach ($presupuestos as $p) {
            if ((int) $p['id'] === $id) {
                $presupuesto = $p;
                break;
            }
        }
        if ($presupuesto === null) {
            $presupuesto = $presupuestos[0] ?? null;
            $id = $presupuesto ? (int) $presupuesto['id'] : 0;
        }

        $periodoId = $presupuesto ? (int) $presupuesto['periodo_id'] : 0;
        $partidas = $id > 0 ? Presupuesto::partidas($cid, $id) : [];
        $porCategoria = Gasto::porCategoria($cid, $periodoId);
        $enPartida = array_column($partidas, 'categoria');
        $sinPartida = array_values(array_filter(
            $porCategoria,
            static fn(array $f): bool => !in_array($f['categoria'], $enPartida, true)
        ));

        $this->view('presupuesto/index', [
            'presupuestos' => $presupuestos,
            'presupuesto'  => $presupuesto,
            'periodos'     => $periodos,
            'partidas'     => $partidas,
            'resumen'      => $id > 0
                ? Presupuesto::resumen($cid, $id)
                : ['partidas' => 0, 'aprobado' => 0.0, 'ejecutado' => 0.0,
                   'disponible' => 0.0, 'avance' => 0, 'excedidas' => 0],
            'categorias'   => Gasto::CATEGORIAS,
            'sinPartida'   => $sinPartida,
            'estados'      => Presupuesto::ESTADOS,
            'errors'       => Session::pullFlash('errors', []),
            'success'      => Session::pullFlash('success'),
        ]);
    }

    public function crear(): void
    {
        $this->autorizar();
        $cid = Auth::colegioId() ?? 0;
        $input = [
            'periodo_id'  => (string) ($_POST['periodo_id'] ?? ''),
            'nombre'      => trim((string) ($_POST['nombre'] ?? '')),
            'descripcion' => trim((string) ($_POST['descripcion'] ?? '')),
        ];

        $errors = Validator::validate($input, [
            'periodo_id' => 'required|integer',
            'nombre'     => 'required|min:3',
        ]);
        if (mb_strlen($input['descripcion']) > 255) {
            $errors['descripcion'] = 'La descripción no puede superar 255 caracteres.';
        }
        if (Periodo::find($cid, (int) $input['periodo_id']) === null) {
            $errors['periodo_id'] = 'Periodo no válido para este colegio.';
        }
        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url('presupuesto'));
        }

        try {
            $id = PresupuestoService::crear(
                $cid,
                (int) $input['periodo_id'],
                $input['nombre'],
                $input['descripcion']
            );
            Session::forget('_old_input');
            Session::flash('success', 'Presupuesto creado. Agrega las partidas y luego apruébalo.');
            $this->redirect(url('presupuesto', ['id' => $id]));
        } catch (Throwable $e) {
            $this->fallo($e, $input, 0);
        }
        $this->redirect(url('presupuesto'));
    }

    public function partida(): void
    {
        $this->autorizar();
        $cid = Auth::colegioId() ?? 0;
        $input = [
            'presupuesto_id' => (string) ($_POST['presupuesto_id'] ?? ''),
            'categoria'      => (string) ($_POST['categoria'] ?? ''),
            'monto'          => trim((string) ($_POST['monto'] ?? '')),
            'notas'          => trim((string) ($_POST['notas'] ?? '')),
        ];
        $id = (int) $input['presupuesto_id'];

        $errors = Validator::validate($input, [
            'presupuesto_id' => 'required|integer',
            'categoria'      => 'required|in:' . implode(',', Gasto::CATEGORIAS),
            'monto'          => 'required',
        ]);
        if ($input['monto'] !== '' && (!is_numeric($input['monto']) || (float) $input['monto'] <= 0)) {
            $errors['monto'] = 'El monto debe ser mayor a cero.';
        }
        if (mb_strlen($input['notas']) > 255) {
            $errors['notas'] = 'Las notas no pueden superar 255 caracteres.';
        }
        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url('presupuesto', ['id' => $id]));
        }

        try {
            PresupuestoService::addPartida(
                $cid,
                $id,
                $input['categoria'],
                (float) $input['monto'],
                $input['notas']
            );
            Session::forget('_old_input');
            Session::flash('success', 'Partida agregada al presupuesto.');
        } catch (Throwable $e) {
            $this->fallo($e, $input, $id);
        }
        $this->redirect(url('presupuesto', ['id' => $id]));
    }

    public function editarPartida(): void
    {
        $this->autorizar();
        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['presupuesto_id'] ?? 0);
        $partidaId = (int) ($_POST['partida_id'] ?? 0);
        $monto = trim((string) ($_POST['monto'] ?? ''));
        $notas = trim((string) ($_POST['notas'] ?? ''));

        if (!is_numeric($monto) || (float) $monto <= 0 || mb_strlen($notas) > 255) {
            Session::flash('errors', ['general' => 'Revisa el monto y las notas de la partida.']);
            $this->redirect(url('presupuesto', ['id' => $id]));
        }

        try {
            PresupuestoService::editarPartida($cid, $partidaId, (float) $monto, $notas);
            Session::flash('success', 'Partida actualizada.');
        } catch (Throwable $e) {
            $this->fallo($e, [], $id);
        }
        $this->redirect(url('presupuesto', ['id' => $id]));
    }

    public function eliminarPartida(): void
    {
        $this->autorizar();
        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['presupuesto_id'] ?? 0);

        try {
            PresupuestoService::eliminarPartida($cid, (int) ($_POST['partida_id'] ?? 0));
            Session::flash('success', 'Partida eliminada.');
        } catch (Throwable $e) {
            $this->fallo($e, [], $id);
        }
        $this->redirect(url('presupuesto', ['id' => $id]));
    }

    public function aprobar(): void
    {
        $this->autorizar();
        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['presupuesto_id'] ?? 0);

        try {
            PresupuestoService::aprobar($cid, $id, Auth::id() ?? 0);
            Session::flash('success', 'Presupuesto aprobado. Los gastos se validarán contra las partidas.');
        } catch (Throwable $e) {
            $this->fallo($e, [], $id);
        }
        $this->redirect(url('presupuesto', ['id' => $id]));
    }

    public function cerrar(): void
    {
        $this->autorizar();
        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['presupuesto_id'] ?? 0);

        try {
            PresupuestoService::cerrar($cid, $id);
            Session::flash('success', 'Presupuesto cerrado.');
        } catch (Throwable $e) {
            $this->fallo($e, [], $id);
        }
        $this->redirect(url('presupuesto', ['id' => $id]));
    }

    public function eliminar(): void
    {
        $this->autorizar();
        $cid = Auth::colegioId() ?? 0;
        try {
            PresupuestoService::eliminar($cid, (int) ($_POST['presupuesto_id'] ?? 0));
            Session::flash('success', 'Presupuesto eliminado.');
            $this->redirect(url('presupuesto'));
        } catch (Throwable $e) {
            $this->fallo($e, [], 0);
        }
        $this->redirect(url('presupuesto'));
    }

    private function autorizar(): void
    {
        RbacMiddleware::forModule('presupuesto');
        self::soloFinanzas();
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('presupuesto'));
        }
    }

    private function fallo(Throwable $e, array $input, int $id): void
    {
        if ($input !== []) {
            Session::set('_old_input', $input);
        }
        $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
        Session::flash('errors', ['general' => 'No se pudo completar la operación.' . $detail]);
    }
}
