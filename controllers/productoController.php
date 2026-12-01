<?php

include_once("models/MochiDAO.php");
include_once("models/Mochi.php");
include_once("models/IngredienteDAO.php");
include_once("models/Ingrediente.php");

class productoController
{

    public function index()
    {
        $productos = MochiDAO::getAll();
        $view = "views/productos/listado.php";
        include_once 'views/main.php';
    }

    public function create()
    {
        $view = "views/productos/create.php";
        include_once 'views/main.php';
    }

    public function store()
    {
        $categoria_id = isset($_POST['categoria_id']) ? trim($_POST['categoria_id']) : '';
        $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
        $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
        $precio = isset($_POST['precio']) ? $_POST['precio'] : '';
        $imagen = isset($_POST['imagen']) ? trim($_POST['imagen']) : '';
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($categoria_id === '' || !ctype_digit((string) $categoria_id) || $nombre === '' || !is_numeric($precio) || $precio < 0) {
            header('Location:?controller=producto&action=create');
            exit;
        }

        $producto = new Mochi(
            null,
            (int) $categoria_id,
            $nombre,
            $descripcion,
            (float) $precio,
            $imagen,
            $activo
        );

        MochiDAO::store($producto);

        header('Location:?controller=producto');
        exit;
    }

    public function destroy()
    {
        if (!isset($_GET['id']) || !ctype_digit((string) $_GET['id'])) {
            header('Location:?controller=producto');
            exit;
        }

        MochiDAO::destroy((int) $_GET['id']);
        header('Location:?controller=producto');
        exit;
    }

    public function show()
    {
        if (!isset($_GET['id']) || !ctype_digit((string) $_GET['id'])) {
            header('Location:?controller=producto');
            exit;
        }

        $id = (int) $_GET['id'];
        $producto = MochiDAO::getById($id);

        if ($producto === null) {
            header('Location:?controller=producto');
            exit;
        }

        $ingredientesDisponibles = IngredienteDAO::getAll();
        $ingredientesAsociados = MochiDAO::getIngredientesIdsByProductoId($id);

        $view = "views/productos/show.php";
        include_once 'views/main.php';
    }

    public function api()
    {

        header('Content-Type: application/json; charset=utf-8');
        $metodo = $_SERVER['REQUEST_METHOD'];
        if ($metodo == "GET") {
            $productos = MochiDAO::getAllJson();
            echo json_encode($productos);
        } else if ($metodo == "DELETE") {
            $datos = json_decode(file_get_contents('php://input'), true);
            if (!isset($datos['id']) || !ctype_digit((string) $datos['id'])) {
                http_response_code(400);
                echo json_encode(["error" => "ID no válido"]);
                return;
            }
            MochiDAO::destroy((int) $datos['id']);
            http_response_code(200);
            echo json_encode(["mensaje" => "Eliminado"]);
        } else if ($metodo == "POST") {
            $datos = json_decode(file_get_contents('php://input'), true);

            if (!is_array($datos)) {
                http_response_code(400);
                echo json_encode(["error" => "JSON no válido"]);
                return;
            }

            $categoria_id = isset($datos['categoria_id']) ? trim((string) $datos['categoria_id']) : '';
            $nombre       = isset($datos['nombre']) ? trim((string) $datos['nombre']) : '';
            $descripcion  = isset($datos['descripcion']) ? trim((string) $datos['descripcion']) : '';
            $precio       = $datos['precio'] ?? '';
            $imagen       = isset($datos['imagen']) ? trim((string) $datos['imagen']) : '';
            $activo       = isset($datos['activo']) ? (int) (bool) $datos['activo'] : 1;

            if ($categoria_id === '' || !ctype_digit($categoria_id) || $nombre === '' || !is_numeric($precio) || (float) $precio < 0) {
                http_response_code(400);
                echo json_encode(["error" => "Datos no válidos"]);
                return;
            }

            $producto = new Mochi(
                null,
                (int) $categoria_id,
                $nombre,
                $descripcion,
                (float) $precio,
                $imagen,
                $activo
            );

            MochiDAO::store($producto);
            http_response_code(201);
            echo json_encode(["mensaje" => "Creado"]);
        } else if ($metodo == "PUT") {
            error_log("PUT recibido");
            $raw = file_get_contents('php://input');
            error_log("PUT raw: " . $raw);
            $datos = json_decode($raw, true);

            if (!is_array($datos)) {
                http_response_code(400);
                echo json_encode(["error" => "JSON no válido"]);
                return;
            }

            $id           = isset($datos['id']) ? trim((string) $datos['id']) : '';
            $categoria_id = isset($datos['categoria_id']) ? trim((string) $datos['categoria_id']) : '';
            $nombre       = isset($datos['nombre']) ? trim((string) $datos['nombre']) : '';
            $descripcion  = isset($datos['descripcion']) ? trim((string) $datos['descripcion']) : '';
            $precio       = $datos['precio'] ?? '';
            $imagen       = isset($datos['imagen']) ? trim((string) $datos['imagen']) : '';
            $activo       = isset($datos['activo']) ? (int) (bool) $datos['activo'] : 1;

            if (
                $id === '' || !ctype_digit($id) ||
                $categoria_id === '' || !ctype_digit($categoria_id) ||
                $nombre === '' ||
                !is_numeric($precio) || (float) $precio < 0
            ) {
                http_response_code(400);
                echo json_encode(["error" => "Datos no válidos"]);
                return;
            }

            $producto = new Mochi(
                (int) $id,
                (int) $categoria_id,
                $nombre,
                $descripcion,
                (float) $precio,
                $imagen,
                $activo
            );

            MochiDAO::update($producto);
            error_log("PUT actualizado ID " . $id);
            http_response_code(200);
            echo json_encode(["mensaje" => "Actualizado"]);
        } else {
            http_response_code(405);
            echo json_encode(["error" => "Método no permitido"]);
        }
    }
}
