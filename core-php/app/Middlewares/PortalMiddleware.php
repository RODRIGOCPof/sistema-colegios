<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Auth;

/** Asegura que el usuario sea un apoderado con vínculo de familia cargado. */
final class PortalMiddleware
{
    public static function handle(): void
    {
        AuthMiddleware::handle();

        if (!Auth::hasRole('apoderado') || Auth::apoderadoId() === null) {
            abort(403, 'Esta sección es exclusiva del portal de apoderados.');
        }
    }
}
