<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Pdf;
use App\Middlewares\RbacMiddleware;
use App\Models\GradoSeccion;
use App\Models\Periodo;
use App\Services\ReporteService;
use Session;

/** Reportes institucionales con exportación PDF y CSV. */
final class ReporteController extends Controller
{
    private function filtros(): array
    {
        $f = [
            'tipo'        => (string) ($_GET['tipo'] ?? 'resumen'),
            'periodo_id'  => (int) ($_GET['periodo_id'] ?? 0),
            'curso_id'    => (int) ($_GET['curso_id'] ?? 0),
            'estado'      => (string) ($_GET['estado'] ?? 'todos'),
            'metodo'      => (string) ($_GET['metodo'] ?? 'todos'),
            'fecha_desde' => (string) ($_GET['fecha_desde'] ?? ''),
            'fecha_hasta' => (string) ($_GET['fecha_hasta'] ?? ''),
        ];
        foreach (['fecha_desde', 'fecha_hasta'] as $key) {
            if ($f[$key] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$key])) {
                $f[$key] = '';
            }
        }
        if (!array_key_exists($f['tipo'], ReporteService::tipos())) {
            $f['tipo'] = 'resumen';
        }
        return $f;
    }

    public function index(): void
    {
        RbacMiddleware::forModule('reportes');
        $cid = Auth::colegioId() ?? 0;
        $f = $this->filtros();
        $data = ReporteService::data($f['tipo'], $cid, $f);

        $this->view('reportes/index', [
            'tipos'    => ReporteService::tipos(),
            'filtros'  => $f,
            'reporte'  => $data,
            'periodos' => Periodo::all($cid),
            'cursos'   => GradoSeccion::all($cid),
            'errors'   => Session::pullFlash('errors', []),
            'success'  => Session::pullFlash('success'),
        ]);
    }

    public function pdf(): void
    {
        RbacMiddleware::forModule('reportes');
        $f = $this->filtros();
        $data = ReporteService::data($f['tipo'], Auth::colegioId() ?? 0, $f);

        $pdf = new Pdf($data['titulo'], (bool) $data['landscape']);
        $pdf->heading($data['titulo']);
        $pdf->note($this->descripcionFiltros($f));
        $pdf->note($data['nota']);
        $pdf->spacer(4);
        $pdf->table($data['headers'], $data['rows'], $data['widths'], 14);
        $pdf->download('reporte_' . $f['tipo'] . '_' . date('Ymd') . '.pdf');
    }

    public function csv(): void
    {
        RbacMiddleware::forModule('reportes');
        $f = $this->filtros();
        $data = ReporteService::data($f['tipo'], Auth::colegioId() ?? 0, $f);

        $csv = "\xEF\xBB\xBF"; // BOM para Excel
        $csv .= $this->csvFila($data['headers']);
        foreach ($data['rows'] as $row) {
            $csv .= $this->csvFila($row);
        }

        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="reporte_' . $f['tipo'] . '_' . date('Ymd') . '.csv"');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('Content-Length: ' . strlen($csv));
        }
        echo $csv;
        exit;
    }

    private function csvFila(array $celdas): string
    {
        $escaped = array_map(static function ($valor): string {
            return '"' . str_replace('"', '""', (string) $valor) . '"';
        }, $celdas);
        return implode(',', $escaped) . "\r\n";
    }

    private function descripcionFiltros(array $f): string
    {
        $partes = [];
        if ((int) $f['periodo_id'] > 0) {
            $partes[] = 'periodo_id=' . (int) $f['periodo_id'];
        }
        if ($f['fecha_desde'] !== '') {
            $partes[] = 'desde ' . $f['fecha_desde'];
        }
        if ($f['fecha_hasta'] !== '') {
            $partes[] = 'hasta ' . $f['fecha_hasta'];
        }
        if (($f['estado'] ?? 'todos') !== 'todos') {
            $partes[] = 'estado ' . $f['estado'];
        }
        return 'Filtros: ' . ($partes === [] ? 'todos los registros' : implode(' · ', $partes));
    }
}
