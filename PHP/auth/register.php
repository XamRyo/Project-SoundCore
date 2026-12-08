<?php
/** Registra una cuenta cliente con contraseña cifrada. */
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';

// Acepta únicamente peticiones de formulario POST con token de sesión válido.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}
exigir_csrf();

// Normaliza y valida los campos enviados por el navegador.
$nombre = trim((string) ($_POST['name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$clave = (string) ($_POST['password'] ?? '');
$terminos = isset($_POST['terms']);
if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($clave) < 12 || strlen($clave) > 200 || !$terminos) {
    redirigir_con_aviso('register.html', 'Revisa los datos: contraseña mínima de 12 caracteres y aceptación de condiciones.', 'error');
}

// Inserta con consulta preparada para evitar inyección SQL.
try {
    $consulta = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :hash)');
    $consulta->execute(['name' => $nombre, 'email' => $email, 'hash' => password_hash($clave, PASSWORD_DEFAULT)]);
} catch (Throwable $error) {
    if ($error instanceof PDOException && $error->getCode() === '23000') {
        redirigir_con_aviso('register.html', 'Ese correo ya tiene una cuenta.', 'error');
    }
    error_log($error->getMessage());
    redirigir_con_aviso('register.html', 'No se pudo crear la cuenta. Inténtalo más tarde.', 'error');
}

// Inicia sesión y regenera el identificador de sesión tras registrar.
session_regenerate_id(true);
$_SESSION['usuario'] = ['id' => (int) db()->lastInsertId(), 'name' => $nombre, 'email' => $email, 'role' => 'customer'];
redirigir_con_aviso('user.html', 'Cuenta creada correctamente.', 'success');
