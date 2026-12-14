<?php

declare(strict_types=1);

namespace App\Core;

/** Validador minimalista con mensajes en español. */
final class Validator
{
    /**
     * Reglas separadas por | : required, email, date, integer, min:N, in:a,b,c
     * Devuelve [campo => mensaje].
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? '';
            $value = is_scalar($value) ? trim((string) $value) : '';

            foreach (explode('|', $ruleString) as $rule) {
                if ($rule === 'required' && $value === '') {
                    $errors[$field] = 'Este campo es obligatorio.';
                    continue;
                }
                if ($value === '') {
                    continue;
                }
                if ($rule === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = 'Ingresa un correo válido.';
                }
                if ($rule === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                    $errors[$field] = 'Ingresa una fecha válida.';
                }
                if ($rule === 'integer' && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $errors[$field] = 'Debe ser un número entero.';
                }
                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (mb_strlen($value) < $min) {
                        $errors[$field] = "Debe tener al menos {$min} caracteres.";
                    }
                }
                if (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));
                    if (!in_array($value, $allowed, true)) {
                        $errors[$field] = 'Valor no permitido.';
                    }
                }
            }
        }

        return $errors;
    }
}
