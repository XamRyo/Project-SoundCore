<?php
/** Devuelve el token CSRF de la sesión en formato JSON. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit;
}
echo json_encode(['token' => csrf_token()], JSON_THROW_ON_ERROR);
