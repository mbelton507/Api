<?php
// ProductosController.php
require_once "db.php";

class ProductosController {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        header("Content-Type: application/json; charset=UTF-8");
    }

    // ============== MÉTODO POST: Crear producto ==============
    public function crearProducto() {
        $data = json_decode(file_get_contents("php://input"), true);

        if (
            !isset($data["codigo"]) ||
            !isset($data["producto"]) ||
            !isset($data["precio"]) ||
            !isset($data["cantidad"])
        ) {
            http_response_code(400);
            echo json_encode(["error" => "Faltan campos obligatorios"]);
            return;
        }

        try {
            $sql = "INSERT INTO productos (codigo, producto, precio, cantidad)
                    VALUES (:codigo, :producto, :precio, :cantidad)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(":codigo", $data["codigo"]);
            $stmt->bindParam(":producto", $data["producto"]);
            $stmt->bindParam(":precio", $data["precio"]);
            $stmt->bindParam(":cantidad", $data["cantidad"], PDO::PARAM_INT);

            if ($stmt->execute()) {
                http_response_code(201); // creado
                echo json_encode([
                    "mensaje" => "Producto creado correctamente",
                    "producto" => $data
                ]);
            } else {
                http_response_code(500);
                echo json_encode(["error" => "No se pudo crear el producto"]);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "error" => "Error al crear el producto",
                "detalle" => $e->getMessage()
            ]);
        }
    }

    // ============== MÉTODO GET: Listar productos ==============
    public function listarProductos() {
        try {
            $sql = "SELECT id, codigo, producto, precio, cantidad FROM productos";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            http_response_code(200);
            echo json_encode($productos);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "error" => "Error al obtener los productos",
                "detalle" => $e->getMessage()
            ]);
        }
    }

    // ============== MÉTODO PUT: Actualizar producto por ID ==============
    public function actualizarProducto() {
        // ID recibido por query string: index.php?id=1
        if (!isset($_GET["id"])) {
            http_response_code(400);
            echo json_encode(["error" => "Falta el parámetro id en la URL"]);
            return;
        }

        $id = intval($_GET["id"]);
        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data) {
            http_response_code(400);
            echo json_encode(["error" => "No se recibió JSON válido"]);
            return;
        }

        // Permitimos actualizar uno o varios campos
        $campos = [];
        $params = [];

        if (isset($data["codigo"])) {
            $campos[] = "codigo = :codigo";
            $params[":codigo"] = $data["codigo"];
        }
        if (isset($data["producto"])) {
            $campos[] = "producto = :producto";
            $params[":producto"] = $data["producto"];
        }
        if (isset($data["precio"])) {
            $campos[] = "precio = :precio";
            $params[":precio"] = $data["precio"];
        }
        if (isset($data["cantidad"])) {
            $campos[] = "cantidad = :cantidad";
            $params[":cantidad"] = $data["cantidad"];
        }

        if (empty($campos)) {
            http_response_code(400);
            echo json_encode(["error" => "No se envió ningún campo para actualizar"]);
            return;
        }

        try {
            $sql = "UPDATE productos SET " . implode(", ", $campos) . " WHERE id = :id";
            $stmt = $this->conn->prepare($sql);

            foreach ($params as $key => $value) {
                if ($key === ":cantidad") {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            $stmt->bindValue(":id", $id, PDO::PARAM_INT);

            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                http_response_code(200);
                echo json_encode([
                    "mensaje" => "Producto actualizado correctamente",
                    "id" => $id,
                    "datos_actualizados" => $data
                ]);
            } else {
                http_response_code(404);
                echo json_encode([
                    "error" => "No se encontró el producto con ese id o no hubo cambios"
                ]);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "error" => "Error al actualizar el producto",
                "detalle" => $e->getMessage()
            ]);
        }
    }
}
