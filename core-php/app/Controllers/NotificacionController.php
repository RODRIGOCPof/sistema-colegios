<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\Alumno;
use App\Models\Apoderado;
use App\Models\Notificacion;
use App\Services\NotifyService;
use Session;
use Throwable;

/** Envío de avisos a apoderados y historial de notificaciones. */
final class NotificacionController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('notificaciones');
        $cid = Auth::colegioId() ?? 0;
        $tipo = (string) ($_GET['tipo'] ?? 'todos');
        $estado = (string) ($_GET['estado'] ?? 'todos');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;

        $this->view('notificaciones/index', [
            'registros'  => Notificacion::all($cid, $tipo, $estado, $perPage, ($page - 1) * $perPage),
            'total'      => Notificacion::count($cid, $tipo, $estado),
            'page'       => $page,
            'perPage'    => $perPage,
            'tipo'       => $tipo,
            'estado'     => $estado,
            'stats'      => Notificacion::stats($cid),
            'apoderados' => Apoderado::paraSelect($cid),
            'alumnos'    => Alumno::paraSelect($cid),
            'errors'     => Session::pullFlash('errors', []),
            'success'    => Session::pullFlash('success'),
        ]);
    }

    public function send(): void
    {
        RbacMiddleware::forModule('notificaciones');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('notificaciones'));
        }

        $cid = Auth::colegioId() ?? 0;
        $input = [
            'apoderado_id' => (string) ($_POST['apoderado_id'] ?? ''),
            'alumno_id'    => (string) ($_POST['alumno_id'] ?? '0'),
            'tipo'         => (string) ($_POST['tipo'] ?? 'aviso'),
            'titulo'       => trim((string) ($_POST['titulo'] ?? '')),
            'mensaje'      => trim((string) ($_POST['mensaje'] ?? '')),
        ];

        $errors = Validator::validate($input, [
            'apoderado_id' => 'required|integer',
            'titulo'       => 'required|min:3',
            'mensaje'      => 'required|min:5',
            'tipo'         => 'in:aviso,pago,asistencia,morosidad',
        ]);
        $apoderado = Apoderado::find($cid, (int) $input['apoderado_id']);
        if ($apoderado === null) {
            $errors['apoderado_id'] = 'Apoderado no válido.';
        } elseif (trim((string) $apoderado['telefono_whatsapp']) === '') {
            $errors['apoderado_id'] = 'El apoderado no tiene WhatsApp registrado.';
        }

        if ($errors !== []) {
            Session::set('_old_input', $input);
            Session::flash('errors', $errors);
            $this->redirect(url('notificaciones'));
        }

        $alumnoId = (int) $input['alumno_id'];
        $alumno = $alumnoId > 0 ? Alumno::find($alumnoId) : null;
        $destinatario = trim((string) $apoderado['telefono_whatsapp']);

        try {
            $ok = NotifyService::emit($cid, 'notificacion:whatsapp', [
                'telefono' => $destinatario,
                'titulo'   => $input['titulo'],
                'mensaje'  => $input['mensaje'],
                'tipo'     => $input['tipo'],
                'alumno'   => $alumno ? $alumno['nombres'] . ' ' . $alumno['apellidos'] : '',
            ]);

            Notificacion::create(
                $cid,
                (int) $input['apoderado_id'],
                $alumnoId > 0 ? $alumnoId : null,
                $input['tipo'],
                $input['titulo'],
                $input['mensaje'],
                (string) env('WHATSAPP_PROVIDER', 'webhook') === 'meta' ? 'whatsapp' : 'webhook',
                $ok ? 'enviado' : 'fallido'
            );

            Session::forget('_old_input');
            Session::flash($ok ? 'success' : 'errors', $ok
                ? 'Aviso enviado al apoderado.'
                : ['general' => 'El aviso quedó registrado, pero no se pudo contactar con el servicio de notificaciones.']);
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo enviar el aviso.' . $detail]);
        }
        $this->redirect(url('notificaciones'));
    }
}
