<?php
/** Valida y guarda mensajes enviados desde el formulario de soporte. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

// Solo se aceptan envíos POST con token CSRF válido.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}
exigir_csrf();

// Limpia y valida el correo y el texto del mensaje.
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$mensaje = trim((string) ($_POST['message'] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($mensaje) < 10 || mb_strlen($mensaje) > 2000) {
    redirigir_con_aviso('account.php', 'Escribe un correo válido y un mensaje entre 10 y 2000 caracteres.', 'error');
}

// Guarda el mensaje con sentencia preparada y asocia cuenta si inició sesión.
try {
    $consulta = db()->prepare('INSERT INTO contact_messages (user_id, sender_email, message) VALUES (:user_id, :email, :message)');
    $consulta->execute([
        'user_id' => $_SESSION['usuario']['id'] ?? null,
        'email' => $email,
        'message' => $mensaje,
    ]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    redirigir_con_aviso('account.php', 'No se pudo enviar el mensaje. Inténtalo más tarde.', 'error');
}
redirigir_con_aviso('account.php', 'Mensaje enviado correctamente.', 'success');
