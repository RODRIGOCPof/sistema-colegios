<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Middlewares\RbacMiddleware;
use App\Models\Docente;
use App\Models\GradoSeccion;
use App\Models\Horario;
use App\Models\Periodo;
use Session;
use Throwable;

/** Horarios escolares semanales por grado/sección y por docente. */
final class HorarioController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('horarios');

        $cid = Auth::colegioId() ?? 0;
        $periodos = Periodo::all($cid);
        $periodoId = (int) ($_GET['periodo_id'] ?? 0);
        if ($periodoId === 0) {
            foreach ($periodos as $p) {
                if ((bool) $p['activo']) {
                    $periodoId = (int) $p['id'];
                    break;
                }
            }
            if ($periodoId === 0 && !empty($periodos)) {
                $periodoId = (int) $periodos[0]['id'];
            }
        }

        $gradoId = (int) ($_GET['grado_id'] ?? 0);
        $docenteId = (int) ($_GET['docente_id'] ?? 0);
        $grados = GradoSeccion::all($cid, $periodoId ?: null);
        $docentes = Docente::paraSelect($cid);

        $bloques = $periodoId > 0 ? Horario::all($cid, $periodoId, $gradoId, $docenteId) : [];
        $porDia = [];
        foreach (Horario::DIAS as $num => $nombre) {
            $porDia[$num] = [];
        }
        foreach ($bloques as $b) {
            $porDia[(int) $b['dia_semana']][] = $b;
        }

        $this->view('horarios/index', [
            'dias'      => Horario::DIAS,
            'porDia'    => $porDia,
            'total'     => count($bloques),
            'cargas'    => $periodoId > 0 ? Horario::cargaDisponible($cid, $periodoId) : [],
            'periodos'  => $periodos,
            'periodoId' => $periodoId,
            'grados'    => $grados,
            'docentes'  => $docentes,
            'gradoId'   => $gradoId,
            'docenteId' => $docenteId,
            'errors'    => Session::pullFlash('errors', []),
            'success'   => Session::pullFlash('success'),
        ]);
    }

    public function store(): void
    {
        RbacMiddleware::forModule('horarios');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('horarios'));
        }

        $cid = Auth::colegioId() ?? 0;
        $periodoId = (int) ($_POST['periodo_id'] ?? 0);
        $cdId = (int) ($_POST['curso_docente_id'] ?? 0);
        $dia = (int) ($_POST['dia_semana'] ?? 0);
        $inicio = trim((string) ($_POST['hora_inicio'] ?? ''));
        $fin = trim((string) ($_POST['hora_fin'] ?? ''));
        $aula = trim((string) ($_POST['aula'] ?? ''));
        $gradoFiltro = (int) ($_POST['grado_id'] ?? 0);
        $docenteFiltro = (int) ($_POST['docente_id'] ?? 0);

        $redirectUrl = url('horarios', array_filter([
            'periodo_id' => $periodoId,
            'grado_id'   => $gradoFiltro,
            'docente_id' => $docenteFiltro,
        ]));

        $carga = Horario::findCarga($cid, $cdId);
        if ($carga === null) {
            Session::flash('errors', ['general' => 'Selecciona una asignación curso-docente válida.']);
            $this->redirect($redirectUrl);
        }

        if (!array_key_exists($dia, Horario::DIAS)) {
            Session::flash('errors', ['general' => 'Día de la semana no válido.']);
            $this->redirect($redirectUrl);
        }

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $inicio) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $fin)) {
            Session::flash('errors', ['general' => 'Formato de hora inválido.']);
            $this->redirect($redirectUrl);
        }

        $inicioSql = $inicio . ':00';
        $finSql = $fin . ':00';
        if ($inicioSql >= $finSql) {
            Session::flash('errors', ['general' => 'La hora de fin debe ser mayor a la hora de inicio.']);
            $this->redirect($redirectUrl);
        }

        $cruce = Horario::detectarCruce(
            $cid,
            (int) $carga['periodo_id'],
            (int) $carga['grado_seccion_id'],
            (int) $carga['docente_id'],
            $dia,
            $inicioSql,
            $finSql
        );
        if ($cruce !== null) {
            Session::flash('errors', ['cruce' => $cruce]);
            $this->redirect($redirectUrl);
        }

        try {
            Horario::create($cid, $cdId, $dia, $inicioSql, $finSql, $aula);
            Session::flash('success', 'Bloque de horario agregado.');
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo guardar el horario.' . $detail]);
        }

        $this->redirect($redirectUrl);
    }

    public function delete(): void
    {
        RbacMiddleware::forModule('horarios');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('horarios'));
        }

        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        Horario::delete($cid, $id);
        Session::flash('success', 'Bloque eliminado del horario.');
        $this->redirect(url('horarios', array_filter([
            'periodo_id' => (int) ($_POST['periodo_id'] ?? 0),
            'grado_id'   => (int) ($_POST['grado_id'] ?? 0),
            'docente_id' => (int) ($_POST['docente_id'] ?? 0),
        ])));
    }
}
