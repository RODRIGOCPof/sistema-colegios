<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Signature;

/** Envía eventos firmados al microservicio Node (nunca comparte el secreto por wire). */
final class NotifyService
{
    /** Notifica al Node para que emita por Socket.io y dispare la alerta al apoderado. */
    public static function broadcast(int $colegioId, array $data): bool
    {
        return self::emit($colegioId, 'asistencia:nueva', $data);
    }

    /** Envía cualquier evento firmado al Node (uso para avisos y notificaciones). */
    public static function emit(int $colegioId, string $event, array $data): bool
    {
        $secret = (string) env('INTERNAL_TOKEN', '');
        if ($secret === '') {
            self::log('INTERNAL_TOKEN vacío: no se pudo notificar');
            return false;
        }

        $url = rtrim((string) env('NODE_INTERNAL_URL', 'http://127.0.0.1:3001'), '/') . '/internal/event';
        $body = json_encode([
            'event' => $event,
            'colegio_id' => $colegioId,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            return false;
        }

        $timestamp = (string) time();
        $signature = Signature::sign($timestamp . '.' . $body, $secret);

        $ok = self::post($url, $body, [
            'Content-Type: application/json',
            'X-Timestamp: ' . $timestamp,
            'X-Signature: ' . $signature,
            'X-Event: ' . $event,
        ]);

        if (!$ok) {
            self::log('No se pudo contactar con realtime-node en ' . $url);
        }
        return $ok;
    }

    private static function post(string $url, string $body, array $headers): bool
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 2,
                CURLOPT_CONNECTTIMEOUT => 1,
            ]);
            $response = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            return $response !== false && $status >= 200 && $status < 300;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $body,
                'timeout' => 2,
                'ignore_errors' => true,
            ],
        ]);
        $response = @file_get_contents($url, false, $context);
        return $response !== false;
    }

    private static function log(string $message): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(
            $dir . '/notificaciones.log',
            date('Y-m-d H:i:s') . ' ' . $message . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}
