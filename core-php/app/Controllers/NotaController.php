<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\Colegio;
use App\Models\GradoSeccion;
use App\Models\Matricula;
use App\Models\Nota;
use App\Models\Periodo;
use Session;
use Throwable;

/** Evaluaciones, registro de notas y boletines escolares. */
final class NotaController extends Controller
{
    public function evaluaciones(): void
    {
        RbacMiddleware::forModule('evaluaciones');

        $cid = Auth::colegioId() ?? 0;
        [$periodos, $periodoId, $cargas, $cdId, $bimestre] = $this->seleccion($cid);

        $this->view('notas/evaluaciones', [
            'periodos'     => $periodos,
            'periodoId'    => $periodoId,
            'cargas'       => $cargas,
            'cdId'         => $cdId,
            'bimestre'     => $bimestre,
            'bimestres'    => Nota::BIMESTRES,
            'evaluaciones' => $cdId > 0 ? Nota::evaluaciones($cid, $cdId, $bimestre) : [],
            'errors'       => Session::pullFlash('errors', []),
            'success'      => Session::pullFlash('success'),
        ]);
    }

    public function storeEvaluacion(): void
    {
        RbacMiddleware::forModule('evaluaciones');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('evaluaciones'));
        }

        $cid = Auth::colegioId() ?? 0;
        $cdId = (int) ($_POST['curso_docente_id'] ?? 0);
        $bimestre = max(1, min(4, (int) ($_POST['bimestre'] ?? 1)));
        $periodoId = (int) ($_POST['periodo_id'] ?? 0);
        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $peso = (float) ($_POST['peso'] ?? 1);
        $fecha = trim((string) ($_POST['fecha'] ?? ''));

        $redirect = url('evaluaciones', ['periodo_id' => $periodoId, 'curso_docente_id' => $cdId, 'bimestre' => $bimestre]);

        $carga = Nota::findCarga($cid, $cdId);
        if ($carga === null || !$this->puedeEditarCarga($carga)) {
            Session::flash('errors', ['general' => 'No tienes permiso o el curso seleccionado no es válido.']);
            $this->redirect($redirect);
        }

        $errors = Validator::validate([
            'titulo' => $titulo,
            'fecha'  => $fecha,
        ], [
            'titulo' => 'required|min:2',
            'fecha'  => 'date',
        ]);
        if ($peso <= 0 || $peso > 100) {
            $errors['peso'] = 'El peso debe ser mayor a 0 y hasta 100.';
        }

        if ($errors !== []) {
            Session::flash('errors', $errors);
            $this->redirect($redirect);
        }

        try {
            Nota::createEvaluacion($cid, $cdId, $bimestre, $titulo, round($peso, 2), $fecha ?: null);
            Session::flash('success', 'Evaluación creada correctamente.');
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo crear la evaluación.' . $detail]);
        }

        $this->redirect($redirect);
    }

    public function deleteEvaluacion(): void
    {
        RbacMiddleware::forModule('evaluaciones');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('evaluaciones'));
        }

        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        $periodoId = (int) ($_POST['periodo_id'] ?? 0);
        $cdId = (int) ($_POST['curso_docente_id'] ?? 0);
        $bimestre = (int) ($_POST['bimestre'] ?? 1);

        $ev = Nota::findEvaluacion($cid, $id);
        if ($ev !== null) {
            $carga = Nota::findCarga($cid, (int) $ev['curso_docente_id']);
            if ($carga !== null && $this->puedeEditarCarga($carga)) {
                Nota::deleteEvaluacion($cid, $id);
                Session::flash('success', 'Evaluación eliminada.');
            }
        }
        $this->redirect(url('evaluaciones', ['periodo_id' => $periodoId, 'curso_docente_id' => $cdId, 'bimestre' => $bimestre]));
    }

    public function index(): void
    {
        RbacMiddleware::forModule('notas');

        $cid = Auth::colegioId() ?? 0;
        [$periodos, $periodoId, $cargas, $cdId, $bimestre] = $this->seleccion($cid);
        $carga = $cdId > 0 ? Nota::findCarga($cid, $cdId) : null;

        $evaluaciones = ($carga !== null) ? Nota::evaluaciones($cid, $cdId, $bimestre) : [];
        $alumnos = ($carga !== null)
            ? Nota::alumnosDeSeccion($cid, (int) $carga['periodo_id'], (int) $carga['grado_seccion_id'])
            : [];
        $mapa = ($carga !== null) ? Nota::mapaNotas($cid, $cdId, $bimestre) : [];

        $this->view('notas/index', [
            'periodos'     => $periodos,
            'periodoId'    => $periodoId,
            'cargas'       => $cargas,
            'cdId'         => $cdId,
            'carga'        => $carga,
            'bimestre'     => $bimestre,
            'bimestres'    => Nota::BIMESTRES,
            'evaluaciones' => $evaluaciones,
            'alumnos'      => $alumnos,
            'mapa'         => $mapa,
            'errors'       => Session::pullFlash('errors', []),
            'success'      => Session::pullFlash('success'),
        ]);
    }

    public function save(): void
    {
        RbacMiddleware::forModule('notas');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('notas'));
        }

        $cid = Auth::colegioId() ?? 0;
        $periodoId = (int) ($_POST['periodo_id'] ?? 0);
        $cdId = (int) ($_POST['curso_docente_id'] ?? 0);
        $bimestre = max(1, min(4, (int) ($_POST['bimestre'] ?? 1)));

        $redirect = url('notas', ['periodo_id' => $periodoId, 'curso_docente_id' => $cdId, 'bimestre' => $bimestre]);
        $carga = Nota::findCarga($cid, $cdId);

        if ($carga === null || !$this->puedeEditarCarga($carga)) {
            Session::flash('errors', ['general' => 'No puedes registrar notas en este curso.']);
            $this->redirect($redirect);
        }

        $matriz = is_array($_POST['notas'] ?? null) ? $_POST['notas'] : [];
        try {
            $count = Nota::guardarMatriz($cid, $cdId, $bimestre, $matriz);
            Session::flash('success', "Calificaciones guardadas ({$count} notas registradas).");
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudieron guardar las notas.' . $detail]);
        }
        $this->redirect($redirect);
    }

    public function boletin(): void
    {
        RbacMiddleware::forModule('boletines');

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
        $matriculas = $periodoId > 0
            ? Matricula::all($cid, $periodoId, 'vigente', '', 300, 0)
            : [];
        if ($gradoId > 0) {
            $matriculas = array_values(array_filter(
                $matriculas,
                static fn(array $m): bool => (int) $m['grado_seccion_id'] === $gradoId
            ));
        }

        $matriculaId = (int) ($_GET['matricula_id'] ?? 0);
        if ($matriculaId === 0 && !empty($matriculas)) {
            $matriculaId = (int) $matriculas[0]['id'];
        }

        $boletin = $matriculaId > 0 ? Nota::boletinDeMatricula($cid, $matriculaId) : [];

        $this->view('notas/boletin', [
            'colegio'     => Colegio::findById($cid),
            'periodos'    => $periodos,
            'periodoId'   => $periodoId,
            'grados'      => GradoSeccion::all($cid, $periodoId ?: null),
            'gradoId'     => $gradoId,
            'matriculas'  => $matriculas,
            'matriculaId' => $matriculaId,
            'boletin'     => $boletin,
        ]);
    }

    private function seleccion(int $cid): array
    {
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

        $soloDocente = Auth::hasRole('docente') ? Auth::id() : null;
        $cargas = $periodoId > 0 ? Nota::cargasParaUsuario($cid, $periodoId, $soloDocente) : [];
        $cdId = (int) ($_GET['curso_docente_id'] ?? 0);
        $ids = array_map(static fn(array $c): int => (int) $c['id'], $cargas);
        if ($cdId === 0 || !in_array($cdId, $ids, true)) {
            $cdId = $ids[0] ?? 0;
        }

        $bimestre = max(1, min(4, (int) ($_GET['bimestre'] ?? 1)));
        return [$periodos, $periodoId, $cargas, $cdId, $bimestre];
    }

    private function puedeEditarCarga(array $carga): bool
    {
        if (!Auth::hasRole('docente')) {
            return true;
        }
        return (int) ($carga['docente_usuario_id'] ?? 0) === (int) (Auth::id() ?? 0);
    }
}
