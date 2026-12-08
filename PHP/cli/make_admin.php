<?php
/** Promueve una cuenta existente a administrador desde la consola del servidor. */
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';

// Evita que el script se ejecute desde una petición web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Uso: php make_admin.php correo@ejemplo.es\n");
    exit(2);
}

// Cambia el rol solo si ya existe un usuario registrado.
$consulta = db()->prepare("UPDATE users SET role = 'admin' WHERE email = :email");
$consulta->execute(['email' => $email]);
if ($consulta->rowCount() !== 1) {
    fwrite(STDERR, "No se encontró la cuenta indicada.\n");
    exit(1);
}
echo "La cuenta {$email} ahora tiene rol de administrador.\n";
