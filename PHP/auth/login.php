<?php
/** Comprueba credenciales y abre una sesión de usuario. */
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';

// Acepta exclusivamente formularios POST protegidos contra CSRF.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}
exigir_csrf();

// Normaliza el correo y limita la contraseña para rechazar entradas enormes.
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$clave = (string) ($_POST['password'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($clave) < 1 || strlen($clave) > 200) {
    redirigir_con_aviso('login.html', 'Correo o contraseña incorrectos.', 'error');
}

// Bloquea durante un minuto tras cinco intentos fallidos de esta sesión.
$bloqueoHasta = (int) ($_SESSION['bloqueo_login_hasta'] ?? 0);
if ($bloqueoHasta > time()) {
    redirigir_con_aviso('login.html', 'Demasiados intentos. Espera un minuto y vuelve a probar.', 'error');
}
if ($bloqueoHasta !== 0) {
    unset($_SESSION['bloqueo_login_hasta'], $_SESSION['fallos_login']);
}
$_SESSION['fallos_login'] = (int) ($_SESSION['fallos_login'] ?? 0);

// Busca la cuenta y compara el hash con la función segura de PHP.
try {
    $consulta = db()->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
    $consulta->execute(['email' => $email]);
    $usuario = $consulta->fetch();
} catch (Throwable $error) {
    error_log($error->getMessage());
    redirigir_con_aviso('login.html', 'No se pudo conectar con el servicio de cuentas.', 'error');
}

if (!$usuario || !password_verify($clave, $usuario['password_hash'])) {
    $_SESSION['fallos_login']++;
    if ($_SESSION['fallos_login'] >= 5) {
        $_SESSION['bloqueo_login_hasta'] = time() + 60;
    }
    usleep(300000);
    redirigir_con_aviso('login.html', 'Correo o contraseña incorrectos.', 'error');
}

// Renueva la sesión tras autenticar y guarda solo datos de perfil necesarios.
session_regenerate_id(true);
$_SESSION['fallos_login'] = 0;
$_SESSION['usuario'] = [
    'id' => (int) $usuario['id'],
    'name' => $usuario['name'],
    'email' => $usuario['email'],
    'role' => $usuario['role'],
];
redirigir_con_aviso('user.html', 'Sesión iniciada correctamente.', 'success');
