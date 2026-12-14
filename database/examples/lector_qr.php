<?php

declare(strict_types=1);

/**
 * Ejemplo mínimo de lector QR externo.
 * Uso:
 *   php database/examples/lector_qr.php AL-XXXXXXXXXX <api_token> <url>
 * O con variables de entorno:
 *   API_TOKEN=... API_URL=... php database/examples/lector_qr.php AL-XXXXXXXXXX
 */

$codigo = $argv[1] ?? '';
$token = $argv[2] ?? (string) getenv('API_TOKEN');
$url = $argv[3] ?? (string) (getenv('API_URL') ?: 'http://localhost/COLEGIOS-SISTEMA/core-php/public/index.php?r=api/asistencia/registrar');

if ($codigo === '' || $token === '') {
    fwrite(STDERR, "Uso: php lector_qr.php <codigo> [api_token] [url]\n");
    exit(1);
}

$body = json_encode(['codigo' => strtoupper(trim($codigo))], JSON_UNESCAPED_SLASHES);
$timestamp = (string) time();
$firma = hash_hmac('sha256', $timestamp . '.' . $body, $token);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-Api-Token: ' . $token,
        'X-Timestamp: ' . $timestamp,
        'X-Signature: ' . $firma,
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 5,
]);
$response = curl_exec($ch);
$status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "HTTP {$status}\n" . ($response !== false ? $response : 'Error cURL: ' . $error) . PHP_EOL;
exit($status >= 200 && $status < 300 ? 0 : 1);
