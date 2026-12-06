<?php

include_once("models/MochiDAO.php");
include_once("models/Mochi.php");
include_once("models/IngredienteDAO.php");
include_once("models/Ingrediente.php");
include_once("models/OfertaDAO.php");

class productoController
{
    private const MIN_INGREDIENTES = 1;
    private const MAX_INGREDIENTES = 10;

    private function asegurarSesion(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['pedido']) || !is_array($_SESSION['pedido'])) {
            $_SESSION['pedido'] = [];
        }
    }

    private function obtenerInfoPrecioConOferta(int $productoId, float $precioBase): array
    {
        $ofertasVigentes = OfertaDAO::getVigentesPorProducto($productoId);
        return OfertaDAO::calcularPrecioConOferta($precioBase, $ofertasVigentes);
    }

    public function index(): void
    {
        $productos = MochiDAO::getAll();
        $preciosOferta = [];

        if (is_array($productos)) {
            foreach ($productos as $prod) {
                $prodId = (int) $prod->getId();
                $preciosOferta[$prodId] = $this->obtenerInfoPrecioConOferta(
                    $prodId,
                    (float) $prod->getPrecio()
                );
            }
        }

        $view = "views/productos/listado.php";
        include_once 'views/main.php';
    }

    public function create(): void
    {
        $view = "views/productos/create.php";
        include_once 'views/main.php';
    }

    public function store(): void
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

    public function destroy(): void
    {
        if (!isset($_GET['id']) || !ctype_digit((string) $_GET['id'])) {
            header('Location:?controller=producto');
            exit;
        }

        MochiDAO::destroy((int) $_GET['id']);
        header('Location:?controller=producto');
        exit;
    }

    public function show(): void
    {
        $this->asegurarSesion();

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
        $infoPrecio = $this->obtenerInfoPrecioConOferta($id, (float) $producto->getPrecio());

        $errorPedido = $_SESSION['pedido_error'] ?? null;
        $mensajePedido = $_SESSION['pedido_mensaje'] ?? null;
        unset($_SESSION['pedido_error'], $_SESSION['pedido_mensaje']);

        $view = "views/productos/show.php";
        include_once 'views/main.php';
    }

    public function addItem(): void
    {
        $this->asegurarSesion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=producto');
            exit;
        }

        $productoId = isset($_POST['producto_id']) && ctype_digit((string) $_POST['producto_id'])
            ? (int) $_POST['producto_id']
            : 0;

        if ($productoId <= 0) {
            $_SESSION['pedido_error'] = 'Producto no válido.';
            header('Location: index.php?controller=producto');
            exit;
        }

        $producto = MochiDAO::getById($productoId);
        if ($producto === null) {
            $_SESSION['pedido_error'] = 'El producto seleccionado no existe.';
            header('Location: index.php?controller=producto');
            exit;
        }

        $ingredientesRaw = isset($_POST['ingredientes']) && is_array($_POST['ingredientes'])
            ? $_POST['ingredientes']
            : [];

        $ingredientesIds = [];
        foreach ($ingredientesRaw as $ingId) {
            if (is_scalar($ingId) && ctype_digit((string) $ingId)) {
                $idInt = (int) $ingId;
                if ($idInt > 0 && !in_array($idInt, $ingredientesIds, true)) {
                    $ingredientesIds[] = $idInt;
                }
            }
        }

        $numIngredientes = count($ingredientesIds);
        if ($numIngredientes < self::MIN_INGREDIENTES || $numIngredientes > self::MAX_INGREDIENTES) {
            $_SESSION['pedido_error'] = 'Debes seleccionar entre ' . self::MIN_INGREDIENTES . ' y ' . self::MAX_INGREDIENTES . ' ingredientes.';
            header('Location: index.php?controller=producto&action=show&id=' . $productoId);
            exit;
        }

        $todosIngredientes = IngredienteDAO::getAll();
        $ingredientesPorId = [];
        if (is_array($todosIngredientes)) {
            foreach ($todosIngredientes as $ing) {
                $ingredientesPorId[(int) $ing->getId()] = $ing;
            }
        }

        $ingredientesSeleccionados = [];
        $precioExtras = 0.0;

        foreach ($ingredientesIds as $idBuscado) {
            if (!isset($ingredientesPorId[$idBuscado])) {
                $_SESSION['pedido_error'] = 'Uno de los ingredientes seleccionados no es válido.';
                header('Location: index.php?controller=producto&action=show&id=' . $productoId);
                exit;
            }

            $ingObj = $ingredientesPorId[$idBuscado];
            $extra = (float) $ingObj->getPrecio_extra();
            $precioExtras += $extra;

            $ingredientesSeleccionados[] = [
                'id' => (int) $ingObj->getId(),
                'nombre' => $ingObj->getNombre(),
                'precio_extra' => $extra,
            ];
        }

        $infoPrecio = $this->obtenerInfoPrecioConOferta($productoId, (float) $producto->getPrecio());
        $precioBase = $infoPrecio['precio_final'];
        $precioUnitario = $precioBase + $precioExtras;

        $_SESSION['pedido'][] = [
            'producto_id' => (int) $producto->getId(),
            'nombre' => $producto->getNombre(),
            'precio_base' => $precioBase,
            'precio_original' => $infoPrecio['precio_original'],
            'oferta' => $infoPrecio['oferta'],
            'precio_extras' => $precioExtras,
            'precio_unitario' => $precioUnitario,
            'ingredientes' => $ingredientesSeleccionados,
        ];

        $_SESSION['pedido_mensaje'] = 'Producto añadido al pedido (mín. 1, máx. 10 ingredientes).';
        header('Location: index.php?controller=producto&action=show&id=' . $productoId);
        exit;
    }

    public function api(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $metodo = $_SERVER['REQUEST_METHOD'];

        if ($metodo === "GET") {
            $productos = MochiDAO::getAllJson();

            if (is_array($productos)) {
                foreach ($productos as &$prod) {
                    if (isset($prod['id']) && is_numeric($prod['id'])) {
                        $prodId = (int) $prod['id'];
                        $precioBase = isset($prod['precio']) ? (float) $prod['precio'] : 0.0;
                        $infoPrecio = $this->obtenerInfoPrecioConOferta($prodId, $precioBase);

                        $prod['precio_original'] = $infoPrecio['precio_original'];
                        $prod['precio_final'] = $infoPrecio['precio_final'];
                        $prod['precio'] = $infoPrecio['precio_final'];
                        $prod['oferta'] = $infoPrecio['oferta'];
                    }
                }
                unset($prod);
            }

            echo json_encode($productos);
        } elseif ($metodo === "DELETE") {
            $datos = json_decode(file_get_contents('php://input'), true);
            if (!isset($datos['id']) || !ctype_digit((string) $datos['id'])) {
                http_response_code(400);
                echo json_encode(["error" => "ID no válido"]);
                return;
            }
            MochiDAO::destroy((int) $datos['id']);
            http_response_code(200);
            echo json_encode(["mensaje" => "Eliminado"]);
        } elseif ($metodo === "POST") {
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
        } elseif ($metodo === "PUT") {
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