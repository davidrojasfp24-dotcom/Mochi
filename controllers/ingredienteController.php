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
}