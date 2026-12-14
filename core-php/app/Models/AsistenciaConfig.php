<?php

declare(strict_types=1);

namespace App\Models;

/** Reglas de asistencia por colegio. */
final class AsistenciaConfig
{
    public static function get(int $cid): array
    {
        $stmt = db()->prepare('SELECT * FROM asistencia_config WHERE colegio_id = :cid LIMIT 1');
        $stmt->execute([':cid' => $cid]);
        $row = $stmt->fetch();
        return $row ?: [
            'colegio_id' => $cid,
            'hora_limite' => '08:00:00',
            'tolerancia_minutos' => 10,
            'notificar' => 1,
        ];
    }

    public static function save(int $cid, string $horaLimite, int $tolerancia, bool $notificar): void
    {
        $stmt = db()->prepare(
            'INSERT INTO asistencia_config (colegio_id, hora_limite, tolerancia_minutos, notificar)
             VALUES (:cid, :h, :t, :n)
             ON DUPLICATE KEY UPDATE hora_limite = VALUES(hora_limite),
                                     tolerancia_minutos = VALUES(tolerancia_minutos),
                                     notificar = VALUES(notificar)'
        );
        $stmt->execute([
            ':cid' => $cid, ':h' => $horaLimite, ':t' => $tolerancia, ':n' => $notificar ? 1 : 0,
        ]);
    }
}
