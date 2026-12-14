<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Signature;
use App\Middlewares\RbacMiddleware;
use App\Models\Alumno;
use App\Models\Asistencia;
use App\Models\AsistenciaConfig;
use App\Models\GradoSeccion;
use App\Services\AsistenciaException;
use App\Services\AsistenciaService;
use Session;
use Throwable;

/** Asistencia diaria: escáner web, panel en vivo, reportes, carnéts y reglas. */
final class AsistenciaController extends Controller
{
    private function cid(): int
    {
        return Auth::colegioId() ?? 0;
    }

    /** Reporte histórico / del día. */
    public function index(): void
    {
        RbacMiddleware::forModule('asistencia_alumnos');

        $cid = $this->cid();
        $fecha = (string) ($_GET['fecha'] ?? date('Y-m-d'));
        $estado = (string) ($_GET['estado'] ?? 'todos');
        $gradoId = (int) ($_GET['grado_id'] ?? 0);
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $this->view('asistencia/index', [
            'registros' => Asistencia::all($cid, $fecha, $estado, $gradoId, $q, $perPage, ($page - 1) * $perPage),
            'total'     => Asistencia::count($cid, $fecha, $estado, $gradoId, $q),
            'page'      => $page,
            'perPage'   => $perPage,
            'fecha'     => $fecha,
            'estado'    => $estado,
            'gradoId'   => $gradoId,
            'q'         => $q,
            'grados'    => GradoSeccion::all($cid),
            'stats'     => Asistencia::stats($cid, $fecha),
            'errors'    => Session::pullFlash('errors', []),
            'success'   => Session::pullFlash('success'),
        ]);
    }

    /** Panel de portería con escáner y eventos Socket.io en vivo. */
    public function porteria(): void
    {
        RbacMiddleware::forModule('qr_asistencia');

        $cid = $this->cid();
        $secret = (string) env('INTERNAL_TOKEN', '');
        if ($secret === '') {
            Session::flash('error', 'Falta INTERNAL_TOKEN en config/.env y en realtime-node/.env.');
        }

        $this->view('asistencia/porteria', [
            'nodeUrl'     => rtrim((string) env('NODE_PUBLIC_URL', 'http://127.0.0.1:3001'), '/'),
            'socketToken' => Signature::socketToken($cid, Auth::id() ?? 0, $secret),
            'recientes'   => Asistencia::all($cid, date('Y-m-d'), 'todos', 0, '', 20, 0),
            'config'      => AsistenciaConfig::get($cid),
            'error'       => Session::pullFlash('error'),
            'errors'      => Session::pullFlash('errors', []),
            'success'     => Session::pullFlash('success'),
        ]);
    }

    /** Escaneo desde el navegador (teclado/lector USB). */
    public function escanear(): void
    {
        RbacMiddleware::forModule('qr_asistencia');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('asistencia/porteria'));
        }

        $codigo = (string) ($_POST['codigo'] ?? '');
        try {
            $r = AsistenciaService::registrar($this->cid(), $codigo, Auth::id() ?? 0, 'web');
            $nombre = $r['alumno']['nombres'] . ' ' . $r['alumno']['apellidos'];
            if ($r['duplicado']) {
                Session::flash('success', $nombre . ': ya tenía registro hoy a las ' . $r['asistencia']['hora_ingreso'] . '.');
            } else {
                Session::flash('success', $nombre . ' registrado como ' . $r['asistencia']['estado'] . ' a las ' . $r['asistencia']['hora_ingreso'] . '.');
            }
        } catch (AsistenciaException $e) {
            Session::flash('errors', ['codigo' => $e->getMessage()]);
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['codigo' => 'No se pudo registrar el ingreso.' . $detail]);
        }
        $this->redirect(url('asistencia/porteria'));
    }

    /** Cambia el estado de un registro (justificada / falta, etc.). */
    public function setEstado(): void
    {
        RbacMiddleware::forModule('asistencia_alumnos');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('asistencia'));
        }
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');
        if (!in_array($estado, ['puntual', 'tardanza', 'falta', 'justificada'], true)) {
            Session::flash('errors', ['general' => 'Estado no válido.']);
        } else {
            Asistencia::setEstado($this->cid(), $id, $estado);
            Session::flash('success', 'Estado actualizado.');
        }
        $this->redirect(url('asistencia', array_filter([
            'fecha' => $_GET['fecha'] ?? '', 'estado' => $_GET['estado'] ?? '',
            'grado_id' => $_GET['grado_id'] ?? 0, 'q' => $_GET['q'] ?? '',
        ])));
    }

    /** Configuración de puntualidad y notificaciones. */
    public function config(): void
    {
        RbacMiddleware::forModule('qr_asistencia');
        $this->view('asistencia/config', [
            'config'  => AsistenciaConfig::get($this->cid()),
            'token'   => $this->apiToken(),
            'nodeUrl' => rtrim((string) env('NODE_PUBLIC_URL', 'http://127.0.0.1:3001'), '/'),
            'errors'  => Session::pullFlash('errors', []),
            'success' => Session::pullFlash('success'),
        ]);
    }

    public function saveConfig(): void
    {
        RbacMiddleware::forModule('qr_asistencia');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('asistencia/config'));
        }
        $hora = (string) ($_POST['hora_limite'] ?? '');
        $tolerancia = (int) ($_POST['tolerancia_minutos'] ?? 0);
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $hora) || $tolerancia < 0 || $tolerancia > 120) {
            Session::flash('errors', ['general' => 'Revisa la hora límite y la tolerancia (0-120 min).']);
            $this->redirect(url('asistencia/config'));
        }
        AsistenciaConfig::save($this->cid(), strlen($hora) === 5 ? $hora . ':00' : $hora, $tolerancia, isset($_POST['notificar']));
        Session::flash('success', 'Configuración de asistencia guardada.');
        $this->redirect(url('asistencia/config'));
    }

    /** Imprimir carnéts con QR. */
    public function carnets(): void
    {
        RbacMiddleware::forModule('config_carnes');
        $cid = $this->cid();
        $q = trim((string) ($_GET['q'] ?? ''));
        $alumnos = $q !== ''
            ? Alumno::all($q, 'activo', 200, 0)
            : Alumno::all('', 'activo', 200, 0);

        $this->view('asistencia/carnets', [
            'alumnos' => $alumnos,
            'q'       => $q,
            'baseUrl' => base_url('index.php?r=asistencia/porteria'),
        ]);
    }

    private function apiToken(): string
    {
        $stmt = db()->prepare('SELECT api_token FROM colegios WHERE id = :cid LIMIT 1');
        $stmt->execute([':cid' => $this->cid()]);
        return (string) ($stmt->fetchColumn() ?: '');
    }
}
