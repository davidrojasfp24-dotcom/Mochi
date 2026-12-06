<?php

include_once("models/IngredienteDAO.php");
include_once("models/Ingrediente.php");

class ingredienteController
{
    // Muestra el listado de todos los ingredientes
    public function index()
    {
        $ingredientes = IngredienteDAO::getAll();
        $view = "views/productos/ingrediente.php";
        include_once 'views/main.php';
    }

    // Muestra el formulario para crear un nuevo ingrediente
    public function create()
    {
        $view = "views/productos/create.php";
        include_once 'views/main.php';
    }

    // Procesa los datos del formulario POST y guarda el ingrediente
    public function store()
    {
        $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
        $precio_extra = isset($_POST['precio_extra']) ? $_POST['precio_extra'] : '';
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($nombre === '' || !is_numeric($precio_extra) || $precio_extra < 0) {
            header('Location:?controller=ingrediente&action=create');
            exit;
        }

        $ingrediente = new Ingrediente(null, $nombre, (float) $precio_extra, $activo);
        IngredienteDAO::store($ingrediente);

        header('Location:?controller=ingrediente');
        exit;
    }

    // Elimina un ingrediente por su ID
    public function destroy()
    {
        if (!isset($_GET['id']) || !ctype_digit((string) $_GET['id'])) {
            header('Location:?controller=ingrediente');
            exit;
        }

        IngredienteDAO::destroy((int) $_GET['id']);
        header('Location:?controller=ingrediente');
        exit;
    }

    public function show()
    {
        if (!isset($_GET['id']) || !ctype_digit((string) $_GET['id'])) {
            header('Location:?controller=ingrediente');
            exit;
        }

        $ingrediente = IngredienteDAO::getById((int) $_GET['id']);
        if ($ingrediente === null) {
            header('Location:?controller=ingrediente');
            exit;
        }

        $view = "views/ingredientes/show.php";
        include_once 'views/main.php';
    }

    public function api(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $metodo = $_SERVER['REQUEST_METHOD'];

        $con = DataBase::connect();
        if (!($con instanceof mysqli)) {
            http_response_code(500);
            echo json_encode(["error" => "Error de conexión a la base de datos"]);
            return;
        }

        try {
            if ($metodo === "GET") {
                if (isset($_GET['id'])) {
                    if (!ctype_digit((string) $_GET['id'])) {
                        http_response_code(400);
                        echo json_encode(["error" => "ID no válido"]);
                        return;
                    }

                    $id = (int) $_GET['id'];
                    $stmt = $con->prepare("SELECT * FROM ingredientes WHERE id = ? LIMIT 1");
                    if (!$stmt) {
                        http_response_code(500);
                        echo json_encode(["error" => "Error al preparar la consulta"]);
                        return;
                    }

                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $row = $res ? $res->fetch_assoc() : null;
                    $stmt->close();

                    if (!$row) {
                        http_response_code(404);
                        echo json_encode(["error" => "Ingrediente no encontrado"]);
                        return;
                    }

                    if (isset($row['id'])) {
                        $row['id'] = (int) $row['id'];
                    }
                    if (isset($row['precio'])) {
                        $row['precio'] = (float) $row['precio'];
                    }
                    if (isset($row['activo'])) {
                        $row['activo'] = (int) (bool) $row['activo'];
                    }

                    echo json_encode($row);
                    return;
                }

                $res = $con->query("SELECT * FROM ingredientes ORDER BY id ASC");
                if (!$res) {
                    http_response_code(500);
                    echo json_encode(["error" => "Error al consultar ingredientes"]);
                    return;
                }

                $ingredientes = [];
                while ($row = $res->fetch_assoc()) {
                    if (isset($row['id'])) {
                        $row['id'] = (int) $row['id'];
                    }
                    if (isset($row['precio'])) {
                        $row['precio'] = (float) $row['precio'];
                    }
                    if (isset($row['activo'])) {
                        $row['activo'] = (int) (bool) $row['activo'];
                    }
                    $ingredientes[] = $row;
                }
                $res->free();

                echo json_encode($ingredientes);
            } elseif ($metodo === "DELETE") {
                $datos = json_decode(file_get_contents('php://input'), true);
                if (!is_array($datos) || !isset($datos['id']) || !ctype_digit((string) $datos['id'])) {
                    http_response_code(400);
                    echo json_encode(["error" => "ID no válido"]);
                    return;
                }

                $id = (int) $datos['id'];
                $stmt = $con->prepare("DELETE FROM ingredientes WHERE id = ?");
                if (!$stmt) {
                    http_response_code(500);
                    echo json_encode(["error" => "Error al preparar la eliminación"]);
                    return;
                }

                $stmt->bind_param("i", $id);
                $stmt->execute();
                $afectadas = $stmt->affected_rows;
                $stmt->close();

                if ($afectadas === 0) {
                    http_response_code(404);
                    echo json_encode(["error" => "Ingrediente no encontrado"]);
                    return;
                }

                http_response_code(200);
                echo json_encode(["mensaje" => "Eliminado"]);
            } elseif ($metodo === "POST") {
                $datos = json_decode(file_get_contents('php://input'), true);

                if (!is_array($datos)) {
                    http_response_code(400);
                    echo json_encode(["error" => "JSON no válido"]);
                    return;
                }

                $nombre = isset($datos['nombre']) ? trim((string) $datos['nombre']) : '';
                $descripcion = isset($datos['descripcion']) ? trim((string) $datos['descripcion']) : '';
                $precio = $datos['precio'] ?? 0;
                $activo = isset($datos['activo']) ? (int) (bool) $datos['activo'] : 1;

                if ($nombre === '' || !is_numeric($precio) || (float) $precio < 0) {
                    http_response_code(400);
                    echo json_encode(["error" => "Datos no válidos"]);
                    return;
                }

                $precioFloat = (float) $precio;
                $stmt = $con->prepare(
                    "INSERT INTO ingredientes (nombre, descripcion, precio, activo) VALUES (?, ?, ?, ?)"
                );
                if (!$stmt) {
                    http_response_code(500);
                    echo json_encode(["error" => "Error al preparar la inserción"]);
                    return;
                }

                $stmt->bind_param("ssdi", $nombre, $descripcion, $precioFloat, $activo);
                $stmt->execute();
                $nuevoId = (int) $con->insert_id;
                $stmt->close();

                http_response_code(201);
                echo json_encode(["mensaje" => "Creado", "id" => $nuevoId]);
            } elseif ($metodo === "PUT") {
                error_log("PUT ingrediente recibido");
                $raw = file_get_contents('php://input');
                error_log("PUT ingrediente raw: " . $raw);
                $datos = json_decode($raw, true);

                if (!is_array($datos)) {
                    http_response_code(400);
                    echo json_encode(["error" => "JSON no válido"]);
                    return;
                }

                $id = isset($datos['id']) ? trim((string) $datos['id']) : '';
                $nombre = isset($datos['nombre']) ? trim((string) $datos['nombre']) : '';
                $descripcion = isset($datos['descripcion']) ? trim((string) $datos['descripcion']) : '';
                $precio = $datos['precio'] ?? 0;
                $activo = isset($datos['activo']) ? (int) (bool) $datos['activo'] : 1;

                if (
                    $id === '' || !ctype_digit($id) ||
                    $nombre === '' ||
                    !is_numeric($precio) || (float) $precio < 0
                ) {
                    http_response_code(400);
                    echo json_encode(["error" => "Datos no válidos"]);
                    return;
                }

                $idInt = (int) $id;
                $precioFloat = (float) $precio;

                $stmt = $con->prepare(
                    "UPDATE ingredientes SET nombre = ?, descripcion = ?, precio = ?, activo = ? WHERE id = ?"
                );
                if (!$stmt) {
                    http_response_code(500);
                    echo json_encode(["error" => "Error al preparar la actualización"]);
                    return;
                }

                $stmt->bind_param("ssdii", $nombre, $descripcion, $precioFloat, $activo, $idInt);
                $stmt->execute();
                $stmt->close();

                error_log("PUT ingrediente actualizado ID " . $id);
                http_response_code(200);
                echo json_encode(["mensaje" => "Actualizado"]);
            } else {
                http_response_code(405);
                echo json_encode(["error" => "Método no permitido"]);
            }
        } catch (Throwable $e) {
            error_log("Error en ingredienteController::api(): " . $e->getMessage());
            http_response_code(500);
            echo json_encode(["error" => "Error interno del servidor"]);
        } finally {
            $con->close();
        }
    }
}
