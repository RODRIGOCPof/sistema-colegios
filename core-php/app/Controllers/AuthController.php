<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Colegio;
use App\Models\Usuario;
use Session;
use Throwable;

/** Login, cierre de sesión y contexto multi-tenant. */
final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect(url('dashboard'));
        }

        $this->view('auth/login', [
            'error'   => Session::pullFlash('error'),
            'success' => Session::pullFlash('success'),
        ], 'auth');
    }

    public function login(): void
    {
        if (!verify_csrf()) {
            Session::flash('error', 'Token de seguridad inválido. Intenta nuevamente.');
            $this->redirect(url('login'));
        }

        $subdominio = trim((string) ($_POST['subdominio'] ?? ''));
        $email      = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password   = (string) ($_POST['password'] ?? '');

        Session::set('_old_input', ['subdominio' => $subdominio, 'email' => $email]);

        if ($subdominio === '' || $email === '' || $password === '') {
            Session::flash('error', 'Completa el colegio, el correo y la contraseña.');
            $this->redirect(url('login'));
        }

        try {
            $colegio = Colegio::findBySubdominio($subdominio);

            if ($colegio === null) {
                Session::flash('error', 'No existe un colegio con ese subdominio.');
                $this->redirect(url('login'));
            }
            if ($colegio['estado'] !== 'activo') {
                Session::flash('error', 'El colegio está suspendido. Contacta al administrador.');
                $this->redirect(url('login'));
            }

            $user = Usuario::findByEmail((int) $colegio['id'], $email);

            if ($user === null || !Usuario::verifyPassword($password, $user['password_hash'])) {
                Session::flash('error', 'Credenciales incorrectas.');
                $this->redirect(url('login'));
            }
            if (!(bool) $user['activo']) {
                Session::flash('error', 'Tu usuario está inactivo. Contacta al administrador.');
                $this->redirect(url('login'));
            }

            Auth::login($user);

            // El portal del apoderado necesita su vínculo con los alumnos.
            if ($user['rol'] === 'apoderado') {
                $apoderado = \App\Models\Apoderado::findByUsuarioId((int) $colegio['id'], (int) $user['id']);
                if ($apoderado !== null) {
                    Session::set('auth_apoderado_id', (int) $apoderado['id']);
                } else {
                    Auth::logout();
                    Session::flash('error', 'Tu usuario no está vinculado a ningún apoderado.');
                    $this->redirect(url('login'));
                }
            }

            Session::forget('_old_input');
            Session::flash('success', '¡Bienvenido, ' . Auth::nombre() . '!');
            $this->redirect(url('dashboard'));
        } catch (Throwable $e) {
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('error', 'No se pudo iniciar sesión.' . $detail);
            $this->redirect(url('login'));
        }
    }

    public function logout(): void
    {
        Auth::logout();
        Session::flash('success', 'Cerraste sesión correctamente.');
        $this->redirect(url('login'));
    }
}
