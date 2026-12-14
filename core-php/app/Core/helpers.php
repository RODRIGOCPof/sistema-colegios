<?php

declare(strict_types=1);

/** Lee una variable de entorno con valor por defecto. */
function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return match (strtolower((string) $value)) {
        'true'  => true,
        'false' => false,
        'null'  => null,
        default => $value,
    };
}

/** Escapa HTML para salida segura. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL absoluta del proyecto. */
function base_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . ($path !== '' ? '/' . $path : '');
}

/** URL de una ruta interna del front controller. */
function url(string $route = '', array $params = []): string
{
    $query = ['r' => $route] + $params;
    return base_url('index.php?' . http_build_query($query));
}

/** URL de un asset público. */
function asset(string $path): string
{
    return base_url('assets/' . ltrim($path, '/'));
}

/** Redirección HTTP y salida. */
function redirect(string $to): never
{
    if (!headers_sent()) {
        header('Location: ' . $to, true, 302);
    }
    exit;
}

/** Valor enviado en el formulario anterior (tras validación fallida). */
function old(string $key, string $default = ''): string
{
    $old = Session::get('_old_input', []);
    return e($old[$key] ?? $default);
}

/** Detiene la ejecución con una vista de error. */
function abort(int $code = 404, string $message = 'Página no encontrada'): never
{
    http_response_code($code);
    $content = "{$code} — " . e($message);
    require BASE_PATH . '/app/Views/layouts/message.php';
    exit;
}

/** Token CSRF de la sesión actual. */
function csrf_token(): string
{
    $token = Session::get('csrf_token');
    if (!is_string($token) || $token === '') {
        $token = bin2hex(random_bytes(32));
        Session::set('csrf_token', $token);
    }
    return $token;
}

/** Campo oculto CSRF para formularios. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Valida el token CSRF recibido por POST. */
function verify_csrf(?string $token = null): bool
{
    $token ??= (string) ($_POST['csrf_token'] ?? '');
    return is_string($token) && hash_equals(csrf_token(), $token);
}

/** Formatea un importe en soles. */
function money(float|int|string|null $amount): string
{
    return 'S/ ' . number_format((float) ($amount ?? 0), 2, '.', ',');
}

/** Muestra el primer error de validación de un campo. */
function field_error(string $field, array $errors): string
{
    $message = $errors[$field] ?? '';
    return $message !== '' ? '<small class="field-error">' . e($message) . '</small>' : '';
}

/** Enlaces de paginación (devuelven HTML). */
function pagination_links(int $total, int $perPage, int $page, string $route, array $extra = []): string
{
    $pages = (int) ceil($total / max(1, $perPage));
    if ($pages <= 1) {
        return '';
    }

    $html = '<nav class="pagination" aria-label="Paginación">';
    $html .= '<span class="page-info">Página ' . $page . ' de ' . $pages . '</span>';

    $range = [];
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === 1 || $i === $pages || abs($i - $page) <= 2) {
            $range[] = $i;
        }
    }

    $prev = max(1, $page - 1);
    $html .= '<a class="page-link" href="' . e(url($route, $extra + ['page' => $prev])) . '" aria-label="Anterior">‹</a>';
    $last = 0;
    foreach ($range as $i) {
        if ($last && $i - $last > 1) {
            $html .= '<span class="page-dots">…</span>';
        }
        $class = $i === $page ? 'page-link active' : 'page-link';
        $html .= '<a class="' . $class . '" href="' . e(url($route, $extra + ['page' => $i])) . '">' . $i . '</a>';
        $last = $i;
    }
    $next = min($pages, $page + 1);
    $html .= '<a class="page-link" href="' . e(url($route, $extra + ['page' => $next])) . '" aria-label="Siguiente">›</a>';
    $html .= '</nav>';

    return $html;
}

/** Icono de carpeta SVG con el color del módulo. */
function folder_icon(string $color): string
{
    return '<svg class="module-folder" viewBox="0 0 24 24" aria-hidden="true" '
        . 'style="color:' . e($color) . '" fill="currentColor">'
        . '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 '
        . '0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>';
}
