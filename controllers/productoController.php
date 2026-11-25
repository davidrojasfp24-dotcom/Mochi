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
        $producto = new Mochi((int) $categoria_id, $nombre, $descripcion, (float) $precio, $imagen, $activo);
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

    public function api(){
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
        }
        
    }

    
}