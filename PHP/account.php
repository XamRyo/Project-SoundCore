<?php
/** Controlador privado del área de usuario. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
exigir_usuario();

// Inserta datos de sesión escapados en la plantilla HTML ya existente.
$html = file_get_contents(__DIR__ . '/../HTML/user.html');
if ($html === false) {
    http_response_code(500);
    exit('No se pudo cargar la página de usuario.');
}
$html = str_replace("\r\n", "\n", $html);
$html = str_replace(
    ['data-profile-name>[Name]', 'data-profile-email>[Email]'],
    ['data-profile-name>' . escapar((string) $_SESSION['usuario']['name']), 'data-profile-email>' . escapar((string) $_SESSION['usuario']['email'])],
    $html
);

// Corrige enlaces relativos porque esta plantilla se sirve desde /PHP/.
$html = str_replace(
    ['href="index.html"', 'href="products.html"', 'href="gallery.html"', 'href="cart.html"', 'href="login.html"', 'href="../PHP/account.php"'],
    ['href="../HTML/index.html"', 'href="../HTML/products.html"', 'href="../HTML/gallery.html"', 'href="../HTML/cart.html"', 'href="../HTML/login.html"', 'href="account.php"'],
    $html
);

// Inserta el cierre de sesión en el contenedor de navegación.
$marcaNavegacion = "        </ul>\n    </div>\n</nav>";
$formularioSalida = "        <form action=\"auth/logout.php\" method=\"post\" data-csrf>\n            <input type=\"hidden\" name=\"csrf_token\" value=\"\">\n            <button class=\"store-button\" type=\"submit\">Cerrar sesión</button>\n        </form>";
$html = str_replace($marcaNavegacion, "        </ul>\n" . $formularioSalida . "\n    </div>\n</nav>", $html);
header('Content-Type: text/html; charset=utf-8');
echo $html;
