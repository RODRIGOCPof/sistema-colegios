<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Middlewares\PortalMiddleware;
use App\Models\Apoderado;
use App\Services\PortalService;
use Session;

/** Portal del apoderado: solo puede ver a los alumnos con los que está vinculado. */
final class PortalController extends Controller
{
    private function cid(): int
    {
        return Auth::colegioId() ?? 0;
    }

    private function apoderadoId(): int
    {
        return Auth::apoderadoId() ?? 0;
    }

    /** @return array{0:array,1:int,2:array|null} */
    private function seleccion(): array
    {
        $cid = $this->cid();
        $apoId = $this->apoderadoId();
        $hijos = PortalService::hijos($cid, $apoId);
        $id = (int) ($_GET['alumno_id'] ?? 0);
        $alumno = $id > 0 ? PortalService::alumno($cid, $apoId, $id) : null;
        if ($alumno === null && $hijos !== []) {
            $id = (int) $hijos[0]['id'];
            $alumno = PortalService::alumno($cid, $apoId, $id);
        }
        return [$hijos, $id, $alumno];
    }

    private function render(string $view, array $extra = []): void
    {
        PortalMiddleware::handle();
        [$hijos, $alumnoId, $alumno] = $this->seleccion();

        $this->view('portal/' . $view, $extra + [
            'hijos'    => $hijos,
            'alumnoId' => $alumnoId,
            'alumno'   => $alumno,
            'apoderado' => Apoderado::find($this->cid(), $this->apoderadoId()),
            'success'  => Session::pullFlash('success'),
            'errors'   => Session::pullFlash('errors', []),
        ], 'portal');
    }

    public function index(): void
    {
        PortalMiddleware::handle();
        $this->view('portal/index', [
            'resumen'   => PortalService::resumen($this->cid(), $this->apoderadoId()),
            'apoderado' => Apoderado::find($this->cid(), $this->apoderadoId()),
            'success'   => Session::pullFlash('success'),
        ], 'portal');
    }

    public function pagos(): void
    {
        PortalMiddleware::handle();
        [$hijos, $alumnoId] = $this->seleccion();
        $this->render('pagos', [
            'cuentas' => $alumnoId > 0 ? PortalService::cuentas($this->cid(), $this->apoderadoId(), $alumnoId) : [],
        ]);
    }

    public function asistencia(): void
    {
        PortalMiddleware::handle();
        [$hijos, $alumnoId] = $this->seleccion();
        $this->render('asistencia', [
            'registros' => $alumnoId > 0 ? PortalService::asistencias($this->cid(), $this->apoderadoId(), $alumnoId) : [],
        ]);
    }

    public function notas(): void
    {
        PortalMiddleware::handle();
        [$hijos, $alumnoId] = $this->seleccion();
        $this->render('notas', [
            'boletin' => $alumnoId > 0 ? PortalService::boletin($this->cid(), $this->apoderadoId(), $alumnoId) : null,
        ]);
    }

    public function perfil(): void
    {
        $this->render('perfil');
    }
}
