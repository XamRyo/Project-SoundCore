<?php
/** Lee una notificación de sesión y la entrega una sola vez al navegador. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit;
}
$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);
echo json_encode($aviso ?? [], JSON_THROW_ON_ERROR);
