<?php

declare(strict_types=1);

/** Manejo centralizado de sesión y mensajes flash. */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => env('APP_SECURE_COOKIES', false) === true,
        ]);
        session_name('sistema_escolar_session');
        session_start();

        // Los mensajes flash viven exactamente un redirect.
        $_SESSION['_flash_old'] = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    /** Lee y elimina un mensaje flash (o devuelve el valor por defecto). */
    public static function pullFlash(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION['_flash_old'][$key] ?? $default;
        unset($_SESSION['_flash_old'][$key]);
        return $value;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], '', $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}
