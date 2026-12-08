<?php
/** Cierra la sesión activa y elimina su cookie del navegador. */
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';

// Solo se acepta POST para que un enlace externo no fuerce el cierre de sesión.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}
exigir_csrf();

// Vacía datos, destruye sesión y expira la cookie con los mismos atributos.
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $parametros = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $parametros['path'],
        'domain' => $parametros['domain'],
        'secure' => $parametros['secure'],
        'httponly' => $parametros['httponly'],
        'samesite' => $parametros['samesite'] ?? 'Lax',
    ]);
}
session_destroy();
header('Location: ../../HTML/index.html', true, 303);
exit;
