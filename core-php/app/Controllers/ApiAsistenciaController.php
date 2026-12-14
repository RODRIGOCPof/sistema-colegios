<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Signature;
use App\Models\Colegio;
use App\Services\AsistenciaException;
use App\Services\AsistenciaService;
use Throwable;

/** API firmada para lectores QR externos (kioscos, ESP32, etc.). */
final class ApiAsistenciaController extends Controller
{
    public function registrar(): void
    {
        $token = $this->header('X-Api-Token');
        $timestamp = $this->header('X-Timestamp');
        $firma = $this->header('X-Signature');
        $raw = (string) file_get_contents('php://input');

        $colegio = Colegio::findByApiToken($token);
        if ($colegio === null || !Signature::timestampOK($timestamp) || !Signature::verify($timestamp . '.' . $raw, $firma, $token)) {
            $this->json(['ok' => false, 'error' => 'Firma inválida o expirada'], 401);
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || !isset($data['codigo']) || !is_string($data['codigo'])) {
            $this->json(['ok' => false, 'error' => 'Cuerpo JSON inválido'], 400);
        }

        try {
            $r = AsistenciaService::registrar((int) $colegio['id'], $data['codigo'], 0, 'lector');
            $this->json([
                'ok' => true,
                'duplicado' => $r['duplicado'],
                'alumno' => $r['alumno']['nombres'] . ' ' . $r['alumno']['apellidos'],
                'estado' => $r['asistencia']['estado'] ?? null,
                'hora' => $r['asistencia']['hora_ingreso'] ?? null,
            ], $r['duplicado'] ? 200 : 201);
        } catch (AsistenciaException $e) {
            $status = $e->clave === 'no_encontrado' || $e->clave === 'sin_matricula' ? 404 : 422;
            $this->json(['ok' => false, 'error' => $e->getMessage(), 'code' => $e->clave], $status);
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            $this->json(['ok' => false, 'error' => 'Error interno.' . $detail], 500);
        }
    }

    private function header(string $name): string
    {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$serverKey])) {
            return (string) $_SERVER[$serverKey];
        }
        if (function_exists('getallheaders')) {
            $headers = array_change_key_case(getallheaders(), CASE_LOWER);
            return (string) ($headers[strtolower($name)] ?? '');
        }
        return '';
    }
}
