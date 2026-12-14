<?php

declare(strict_types=1);

namespace App\Core;

use Session;

/** Contexto de autenticación y permisos por rol (RBAC). */
final class Auth
{
    private static array $canCache = [];

    public static function check(): bool
    {
        return Session::get('auth', false) === true && self::id() !== null;
    }

    public static function user(): ?array
    {
        return self::check() ? Session::get('auth_user', null) : null;
    }

    public static function id(): ?int
    {
        $id = Session::get('auth_id');
        return is_numeric($id) ? (int) $id : null;
    }

    public static function colegioId(): ?int
    {
        $id = Session::get('auth_colegio_id');
        return is_numeric($id) ? (int) $id : null;
    }

    public static function apoderadoId(): ?int
    {
        $id = Session::get('auth_apoderado_id');
        return is_numeric($id) ? (int) $id : null;
    }

    public static function rol(): ?string
    {
        $rol = Session::get('auth_rol');
        return is_string($rol) ? $rol : null;
    }

    public static function nombre(): string
    {
        $user = self::user();
        return $user ? trim($user['nombres'] . ' ' . $user['apellidos']) : '';
    }

    public static function email(): string
    {
        return (string) (self::user()['email'] ?? '');
    }

    public static function hasRole(string ...$roles): bool
    {
        return in_array(self::rol(), $roles, true);
    }

    /** ¿El rol actual tiene acceso al módulo indicado por su clave? */
    public static function can(string $moduloClave): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::hasRole('superadmin')) {
            return true;
        }
        if (array_key_exists($moduloClave, self::$canCache)) {
            return self::$canCache[$moduloClave];
        }

        $stmt = db()->prepare(
            'SELECT 1 FROM rol_modulo rm
             INNER JOIN modulos m ON m.id = rm.modulo_id
             WHERE rm.rol = :rol AND m.clave = :clave AND m.activo = 1
             LIMIT 1'
        );
        $stmt->execute([':rol' => self::rol(), ':clave' => $moduloClave]);
        return self::$canCache[$moduloClave] = (bool) $stmt->fetchColumn();
    }

    /** Establece la sesión tras un login válido. */
    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('auth', true);
        Session::set('auth_id', (int) $user['id']);
        Session::set('auth_colegio_id', (int) $user['colegio_id']);
        Session::set('auth_rol', $user['rol']);
        Session::set('auth_user', $user);
    }

    /** Cierra la sesión conservando un mensaje flash. */
    public static function logout(): void
    {
        Session::set('auth', false);
        Session::forget('auth_id');
        Session::forget('auth_colegio_id');
        Session::forget('auth_rol');
        Session::forget('auth_user');
        Session::forget('auth_apoderado_id');
        Session::regenerate();
        self::$canCache = [];
    }
}
