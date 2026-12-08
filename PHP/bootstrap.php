<?php
/** Configura la sesión y funciones comunes de seguridad para la aplicación. */
declare(strict_types=1);

// Evita mostrar errores y detalles internos en las respuestas del servidor.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

// Activa cookies de sesión protegidas y únicamente accesibles desde HTTP.
// En proxy inverso, APP_HTTPS=1 activa Secure solo si TLS termina en ese proxy de confianza.
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || getenv('APP_HTTPS') === '1';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Añade cabeceras para reducir riesgos de contenido mixto y detección incorrecta.
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');

/** Devuelve una conexión PDO usando las variables de entorno del servidor. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $name = getenv('DB_NAME') ?: 'coresound';
    $user = getenv('DB_USER') ?: 'coresound_app';
    $password = getenv('DB_PASS');
    if ($password === false || $password === '') {
        throw new RuntimeException('Falta configurar la variable DB_PASS.');
    }

    $pdo = new PDO(
        "mysql:host={$host};dbname={$name};charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $pdo;
}

/** Crea y devuelve el token CSRF asociado a la sesión actual. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Comprueba el token CSRF recibido antes de aceptar una operación de escritura. */
function validar_csrf(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Escapa texto dinámico antes de insertarlo en una página HTML. */
function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Envía una notificación temporal y vuelve a una página interna permitida. */
function redirigir_con_aviso(string $pagina, string $mensaje, string $tipo = 'info'): void
{
    $_SESSION['aviso'] = ['mensaje' => $mensaje, 'tipo' => $tipo];
    $script = str_replace('\\\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $raizApp = preg_replace('~/(?:PHP|HTML)(?:/.*)?$~', '', $script) ?? '';
    if ($pagina === 'account.php' || $pagina === 'user.html') {
        $destino = $raizApp . '/PHP/account.php?estado=1';
    } else {
        $destino = $raizApp . '/HTML/' . rawurlencode($pagina) . '?estado=1';
    }
    header('Location: ' . $destino, true, 303);
    exit;
}

/** Obliga a iniciar sesión antes de mostrar la zona privada. */
function exigir_usuario(): void
{
    if (empty($_SESSION['usuario']['id'])) {
        redirigir_con_aviso('login.html', 'Inicia sesión para acceder a tu cuenta.', 'error');
    }
}

/** Comprueba que una petición incluya un token CSRF válido. */
function exigir_csrf(): void
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!validar_csrf(is_string($token) ? $token : null)) {
        http_response_code(403);
        exit('Solicitud rechazada: token de seguridad no válido.');
    }
}
