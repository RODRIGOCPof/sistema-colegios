<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Auth;
use Session;

/** Bloquea el acceso a rutas privadas. */
final class AuthMiddleware
{
    public static function handle(): void
    {
        if (Auth::check()) {
            return;
        }

        Session::flash('error', 'Debes iniciar sesión para continuar.');
        redirect(url('login'));
    }
}
