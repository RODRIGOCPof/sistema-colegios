<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Alumno;
use App\Models\Apoderado;
use App\Models\Asistencia;
use App\Models\AsistenciaConfig;
use App\Models\Matricula;
use PDOException;
use RuntimeException;

/** Excepción de dominio con clave legible para la API. */
final class AsistenciaException extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $clave)
    {
        parent::__construct($mensaje);
    }
}

/** Registro de ingresos por carné QR (web o lector externo). */
final class AsistenciaService
{
    private const CODIGO = '/^[A-Z0-9-]{4,40}$/';

    /** @return array{duplicado:bool,asistencia:array,alumno:array,matricula:array} */
    public static function registrar(int $cid, string $codigo, int $usuarioId = 0, string $origen = 'web'): array
    {
        $codigo = strtoupper(trim($codigo));
        if (!preg_match(self::CODIGO, $codigo)) {
            throw new AsistenciaException('El código de carné no es válido.', 'codigo_invalido');
        }

        $alumno = Alumno::findByCarnet($cid, $codigo);
        if ($alumno === null) {
            throw new AsistenciaException('No existe un alumno activo con ese carné.', 'no_encontrado');
        }

        $matricula = Matricula::vigenteDeAlumno($cid, (int) $alumno['id']);
        if ($matricula === null) {
            throw new AsistenciaException('El alumno no tiene matrícula vigente en el periodo activo.', 'sin_matricula');
        }

        $fecha = date('Y-m-d');
        $hora = date('H:i:s');
        $matriculaId = (int) $matricula['id'];

        $existente = Asistencia::existe($matriculaId, $fecha);
        if ($existente !== null) {
            return [
                'duplicado' => true,
                'asistencia' => $existente,
                'alumno' => $alumno,
                'matricula' => $matricula,
            ];
        }

        $config = AsistenciaConfig::get($cid);
        $estado = self::calcularEstado($hora, $config);

        try {
            $id = Asistencia::create($cid, $matriculaId, $fecha, $hora, $estado, $origen, $usuarioId);
        } catch (PDOException $e) {
            // La restricción UNIQUE evita duplicados si dos lectores escanean a la vez.
            $existente = Asistencia::existe($matriculaId, $fecha);
            if ($existente !== null) {
                return [
                    'duplicado' => true,
                    'asistencia' => $existente,
                    'alumno' => $alumno,
                    'matricula' => $matricula,
                ];
            }
            throw $e;
        }

        $registro = Asistencia::find($cid, $id);
        $apoderado = Apoderado::responsableDePago($cid, (int) $alumno['id']);

        if ((bool) $config['notificar']) {
            NotifyService::broadcast($cid, [
                'id' => $id,
                'fecha' => $fecha,
                'hora' => $hora,
                'estado' => $estado,
                'codigo' => $codigo,
                'alumno' => $alumno['nombres'] . ' ' . $alumno['apellidos'],
                'curso' => $matricula['curso'],
                'origen' => $origen,
                'apoderado' => $apoderado === null ? null : [
                    'nombre' => $apoderado['nombres'] . ' ' . $apoderado['apellidos'],
                    'telefono' => $apoderado['telefono_whatsapp'],
                ],
                'usuario_id' => $usuarioId,
            ]);
        }

        return [
            'duplicado' => false,
            'asistencia' => $registro ?? [],
            'alumno' => $alumno,
            'matricula' => $matricula,
        ];
    }

    private static function calcularEstado(string $hora, array $config): string
    {
        $limite = new \DateTime($config['hora_limite']);
        $limite->modify('+' . (int) $config['tolerancia_minutos'] . ' minutes');
        return new \DateTime($hora) <= $limite ? 'puntual' : 'tardanza';
    }
}
