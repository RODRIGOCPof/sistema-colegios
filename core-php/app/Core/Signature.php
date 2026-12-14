<?php

declare(strict_types=1);

namespace App\Core;

/** Utilidades HMAC compartidas por PHP y el microservicio Node. */
final class Signature
{
    public static function sign(string $data, string $secret): string
    {
        return hash_hmac('sha256', $data, $secret);
    }

    public static function verify(string $data, string $signature, string $secret): bool
    {
        return is_string($signature)
            && strlen($signature) === 64
            && hash_equals(self::sign($data, $secret), $signature);
    }

    /** Anti-replay: la petición debe tener menos de 60 segundos. */
    public static function timestampOK(string|int $timestamp, int $window = 60): bool
    {
        $ts = (string) $timestamp;
        if (!ctype_digit($ts) || strlen($ts) < 10) {
            return false;
        }
        return abs(time() - (int) $ts) <= $window;
    }

    /** Token de corta duración para autenticar sockets (nunca se expone el secreto). */
    public static function socketToken(int $colegioId, int $usuarioId, string $secret): string
    {
        $payload = self::b64UrlEncode(json_encode([
            'c' => $colegioId,
            'u' => $usuarioId,
            'e' => time() + 3600,
        ], JSON_UNESCAPED_SLASHES) ?: '{}');
        return $payload . '.' . self::sign($payload, $secret);
    }

    /** @return array{colegio_id:int,usuario_id:int}|null */
    public static function verifySocketToken(string $token, string $secret): ?array
    {
        $parts = explode('.', $token, 2);
        if (count($parts) !== 2 || !self::verify($parts[0], $parts[1], $secret)) {
            return null;
        }
        $data = json_decode(self::b64UrlDecode($parts[0]), true);
        if (!is_array($data) || !isset($data['c'], $data['e']) || (int) $data['e'] < time()) {
            return null;
        }
        return [
            'colegio_id' => (int) $data['c'],
            'usuario_id' => (int) ($data['u'] ?? 0),
        ];
    }

    private static function b64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function b64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }
        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }
}
