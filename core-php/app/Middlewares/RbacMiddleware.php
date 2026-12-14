<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Auth;

/** Verifica sesión y permiso sobre un módulo (RBAC). */
final class RbacMiddleware
{
    public static function forModule(string $moduloClave): void
    {
        AuthMiddleware::handle();

        if (!Auth::can($moduloClave)) {
            abort(403, 'No tienes permiso para acceder a este módulo.');
        }
    }
}
