<?php
// index.php
require_once "ProductosController.php";

$controller = new ProductosController();
$method = $_SERVER["REQUEST_METHOD"];

switch ($method) {
    case "POST":
        // Crear producto
        $controller->crearProducto();
        break;

    case "GET":
        // Listar productos
        $controller->listarProductos();
        break;

    case "PUT":
        // Actualizar producto por ID (en la URL: ?id=1)
        $controller->actualizarProducto();
        break;

    default:
        http_response_code(405); // Method Not Allowed
        echo json_encode([
            "error" => "Método no permitido. Use POST, GET o PUT."
        ]);
        break;
}
