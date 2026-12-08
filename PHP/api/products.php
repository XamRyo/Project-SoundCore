<?php
/** API REST básica de productos: listar, consultar, crear, editar y borrar. */
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Devuelve respuestas JSON consistentes y termina la petición.
function respuesta_json(int $codigo, array $datos = []): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

// Obtiene productos activos públicamente; las operaciones de escritura son solo para administradores.
$metodo = $_SERVER['REQUEST_METHOD'];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;
try {
    $pdo = db();
    if ($metodo === 'GET') {
        if ($id) {
            $consulta = $pdo->prepare('SELECT id, name, description, price, image_path FROM products WHERE id = :id AND active = 1');
            $consulta->execute(['id' => $id]);
            $producto = $consulta->fetch();
            if ($producto) respuesta_json(200, $producto);
            respuesta_json(404, ['error' => 'Producto no encontrado.']);
        }
        $productos = $pdo->query('SELECT id, name, description, price, image_path FROM products WHERE active = 1 ORDER BY id')->fetchAll();
        respuesta_json(200, $productos);
    }

    // Rechaza cambios si no hay sesión de administrador.
    if (empty($_SESSION['usuario']['id']) || ($_SESSION['usuario']['role'] ?? '') !== 'admin') {
        respuesta_json(403, ['error' => 'Se requiere una cuenta de administrador.']);
    }
    exigir_csrf();

    // Acepta JSON para POST/PUT y datos de formulario para DELETE.
    $entrada = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($entrada)) $entrada = $_POST;

    if ($metodo === 'POST' || $metodo === 'PUT') {
        $nombre = trim((string) ($entrada['name'] ?? ''));
        $descripcion = trim((string) ($entrada['description'] ?? ''));
        $precio = filter_var($entrada['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $imagen = trim((string) ($entrada['image_path'] ?? '../ImagesWeb/producto1.png'));
        $imagenValida = preg_match('/^\.\.\/ImagesWeb\/[A-Za-z0-9._-]+\.(png|jpe?g|webp)$/i', $imagen) === 1;
        if ($nombre === '' || mb_strlen($nombre) > 120 || $descripcion === '' || $precio === false || $precio < 0 || !$imagenValida) {
            respuesta_json(422, ['error' => 'Datos del producto no válidos.']);
        }
        if ($metodo === 'POST') {
            $consulta = $pdo->prepare('INSERT INTO products (name, description, price, image_path) VALUES (?, ?, ?, ?)');
            $consulta->execute([$nombre, $descripcion, $precio, $imagen]);
            respuesta_json(201, ['id' => (int) $pdo->lastInsertId()]);
        }
        if (!$id) respuesta_json(400, ['error' => 'Falta el identificador del producto.']);
        $existe = $pdo->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
        $existe->execute([$id]);
        if (!$existe->fetch()) respuesta_json(404, ['error' => 'Producto no encontrado.']);
        $consulta = $pdo->prepare('UPDATE products SET name = ?, description = ?, price = ?, image_path = ? WHERE id = ?');
        $consulta->execute([$nombre, $descripcion, $precio, $imagen, $id]);
        respuesta_json(200, ['updated' => true]);
    }

    if ($metodo === 'DELETE') {
        if (!$id) respuesta_json(400, ['error' => 'Falta el identificador del producto.']);
        $existe = $pdo->prepare('SELECT id FROM products WHERE id = ? AND active = 1 LIMIT 1');
        $existe->execute([$id]);
        if (!$existe->fetch()) respuesta_json(404, ['error' => 'Producto no encontrado.']);
        $consulta = $pdo->prepare('UPDATE products SET active = 0 WHERE id = ?');
        $consulta->execute([$id]);
        respuesta_json(200, ['deleted' => true]);
    }
    header('Allow: GET, POST, PUT, DELETE');
    respuesta_json(405, ['error' => 'Método no permitido.']);
} catch (Throwable $error) {
    error_log($error->getMessage());
    respuesta_json(500, ['error' => 'Error interno del servidor.']);
}
