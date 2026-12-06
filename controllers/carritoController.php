<?php

include_once("models/MochiDAO.php");
include_once("models/Mochi.php");
include_once("models/IngredienteDAO.php");
include_once("models/Ingrediente.php");

class carritoController
{
    private const MIN_INGREDIENTES = 1;
    private const MAX_INGREDIENTES = 10;

    private function asegurarSesion(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['carrito_items']) || !is_array($_SESSION['carrito_items'])) {
            $_SESSION['carrito_items'] = [];
        }
    }

    public function index(): void
    {
        $this->ver();
    }

    public function ver(): void
    {
        $this->asegurarSesion();

        $items = [];
        $totalUnidades = 0;
        $totalGeneral = 0.0;

        foreach ($_SESSION['carrito_items'] as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }

            $detalle = is_array($item['detalle'] ?? null) ? $item['detalle'] : [];
            $ingredientes = is_array($item['ingredientes'] ?? null) ? $item['ingredientes'] : [];

            $cantidad = max(1, (int) ($detalle['cantidad'] ?? 1));
            $precioUnitario = round((float) ($detalle['precio_unitario'] ?? 0), 2);
            $subtotal = round($precioUnitario * $cantidad, 2);

            $detalle['cantidad'] = $cantidad;
            $detalle['precio_unitario'] = $precioUnitario;
            $detalle['subtotal'] = $subtotal;

            $items[] = [
                'index' => (int) $idx,
                'item_id' => $item['item_id'] ?? ('item_' . $idx),
                'detalle' => $detalle,
                'ingredientes' => $ingredientes,
            ];

            $totalUnidades += $cantidad;
            $totalGeneral = round($totalGeneral + $subtotal, 2);
        }

        $_SESSION['carrito_items'] = array_map(static function ($row) {
            return [
                'item_id' => $row['item_id'],
                'detalle' => $row['detalle'],
                'ingredientes' => $row['ingredientes'],
            ];
        }, $items);

        $view = "views/carrito/carrito.php";
        include_once 'views/main.php';
    }

    public function add(): void
    {
        $this->asegurarSesion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=producto');
            exit;
        }

        $productoId = isset($_POST['producto_id']) && ctype_digit((string) $_POST['producto_id'])
            ? (int) $_POST['producto_id']
            : 0;

        $producto = $productoId > 0 ? MochiDAO::getById($productoId) : null;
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

        $totalIng = count($ingredientesIds);
        if ($totalIng < self::MIN_INGREDIENTES || $totalIng > self::MAX_INGREDIENTES) {
            $_SESSION['pedido_error'] = 'Debes seleccionar entre ' . self::MIN_INGREDIENTES . ' y ' . self::MAX_INGREDIENTES . ' ingredientes.';
            header('Location: index.php?controller=producto&action=show&id=' . $productoId);
            exit;
        }

        $todosIngredientes = IngredienteDAO::getAll();
        $mapaIngredientes = [];
        if (is_array($todosIngredientes)) {
            foreach ($todosIngredientes as $ing) {
                $mapaIngredientes[(int) $ing->getId()] = $ing;
            }
        }

        $idsPredeterminados = array_map(
            'intval',
            MochiDAO::getIngredientesIdsByProductoId($productoId)
        );

        $ingredientesFormateados = [];
        $sumaExtras = 0.0;

        foreach ($ingredientesIds as $idBuscado) {
            if (!isset($mapaIngredientes[$idBuscado])) {
                $_SESSION['pedido_error'] = 'Uno de los ingredientes seleccionados no es válido.';
                header('Location: index.php?controller=producto&action=show&id=' . $productoId);
                exit;
            }

            $ingObj = $mapaIngredientes[$idBuscado];
            $esPredeterminado = in_array($idBuscado, $idsPredeterminados, true);
            $extraReal = $esPredeterminado ? 0.0 : (float) $ingObj->getPrecio_extra();
            $sumaExtras += $extraReal;

            $ingredientesFormateados[] = [
                'pedido_detalle_id' => null,
                'ingrediente_id' => (int) $ingObj->getId(),
                'nombre_ingrediente' => (string) $ingObj->getNombre(),
                'precio_extra' => round($extraReal, 2),
                'accion' => $esPredeterminado ? 'predeterminado' : 'anadir',
            ];
        }

        $cantidad = 1;
        if (isset($_POST['cantidad']) && ctype_digit((string) $_POST['cantidad']) && (int) $_POST['cantidad'] > 0) {
            $cantidad = min(99, (int) $_POST['cantidad']);
        }

        $precioBase = (float) $producto->getPrecio();
        $precioUnitario = round(max($precioBase, $precioBase + $sumaExtras), 2);
        $subtotal = round(max($precioBase * $cantidad, $precioUnitario * $cantidad), 2);

        $itemGuardado = [
            'item_id' => uniqid('item_', true),
            'detalle' => [
                'pedido_id' => null,
                'producto_id' => (int) $producto->getId(),
                'nombre_producto' => (string) $producto->getNombre(),
                'precio_unitario' => $precioUnitario,
                'cantidad' => $cantidad,
                'subtotal' => $subtotal,
            ],
            'ingredientes' => $ingredientesFormateados,
        ];

        $_SESSION['carrito_items'][] = $itemGuardado;
        $_SESSION['ultimo_item_carrito'] = $itemGuardado;

        $view = "views/carrito/guardarCarrito.php";
        include_once 'views/main.php';
    }

    public function cambiarCantidad(): void
    {
        $this->asegurarSesion();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $index = isset($_POST['index']) && ctype_digit((string) $_POST['index']) ? (int) $_POST['index'] : -1;
            $delta = isset($_POST['delta']) ? (int) $_POST['delta'] : 0;

            if ($index >= 0 && isset($_SESSION['carrito_items'][$index])) {
                $actual = max(1, (int) ($_SESSION['carrito_items'][$index]['detalle']['cantidad'] ?? 1));
                $nueva = $actual + $delta;

                if ($nueva <= 0) {
                    unset($_SESSION['carrito_items'][$index]);
                    $_SESSION['carrito_items'] = array_values($_SESSION['carrito_items']);
                } else {
                    $_SESSION['carrito_items'][$index]['detalle']['cantidad'] = min(99, $nueva);
                }
            }
        }

        header('Location: index.php?controller=carrito&action=ver');
        exit;
    }

    public function eliminarItem(): void
    {
        $this->asegurarSesion();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $index = isset($_POST['index']) && ctype_digit((string) $_POST['index']) ? (int) $_POST['index'] : -1;
            if ($index >= 0 && isset($_SESSION['carrito_items'][$index])) {
                unset($_SESSION['carrito_items'][$index]);
                $_SESSION['carrito_items'] = array_values($_SESSION['carrito_items']);
            }
        }

        header('Location: index.php?controller=carrito&action=ver');
        exit;
    }

    public function vaciar(): void
    {
        $this->asegurarSesion();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $_SESSION['carrito_items'] = [];
        }

        header('Location: index.php?controller=carrito&action=ver');
        exit;
    }

    public function tramitar(): void
    {
        $this->asegurarSesion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=carrito&action=ver');
            exit;
        }

        if (empty($_SESSION['carrito_items']) || !is_array($_SESSION['carrito_items'])) {
            $_SESSION['carrito_error'] = 'Tu cesta está vacía.';
            header('Location: index.php?controller=carrito&action=ver');
            exit;
        }

        $usuarioId = $_SESSION['usuario_id'] ?? $_SESSION['id_usuario'] ?? null;
        if ($usuarioId === null || !is_numeric($usuarioId)) {
            $_SESSION['carrito_error'] = 'Debes iniciar sesión para tramitar el pedido.';
            header('Location: index.php?controller=carrito&action=ver');
            exit;
        }

        $lineas = [];
        $subtotalPedido = 0.0;

        foreach ($_SESSION['carrito_items'] as $item) {
            if (!is_array($item) || !is_array($item['detalle'] ?? null)) {
                continue;
            }

            $detalle = $item['detalle'];
            $ingredientes = is_array($item['ingredientes'] ?? null) ? $item['ingredientes'] : [];

            $productoId = (int) ($detalle['producto_id'] ?? 0);
            $nombreProducto = (string) ($detalle['nombre_producto'] ?? '');
            $cantidad = max(1, (int) ($detalle['cantidad'] ?? 1));
            $precioUnitario = round((float) ($detalle['precio_unitario'] ?? 0), 2);
            $subtotalLinea = round($precioUnitario * $cantidad, 2);

            if (
                $productoId <= 0 ||
                $nombreProducto === '' ||
                count($ingredientes) < self::MIN_INGREDIENTES ||
                count($ingredientes) > self::MAX_INGREDIENTES
            ) {
                $_SESSION['carrito_error'] = 'Hay un producto en la cesta con datos o ingredientes no válidos.';
                header('Location: index.php?controller=carrito&action=ver');
                exit;
            }

            $subtotalPedido = round($subtotalPedido + $subtotalLinea, 2);

            $lineas[] = [
                'producto_id' => $productoId,
                'nombre_producto' => $nombreProducto,
                'precio_unitario' => $precioUnitario,
                'cantidad' => $cantidad,
                'subtotal' => $subtotalLinea,
                'ingredientes' => $ingredientes,
            ];
        }

        if (empty($lineas)) {
            $_SESSION['carrito_error'] = 'No hay productos válidos para tramitar.';
            header('Location: index.php?controller=carrito&action=ver');
            exit;
        }

        $uid = (int) $usuarioId;
        $estado = 'pendiente';
        $descuento = 0.00;
        $totalPedido = round(max(0.0, $subtotalPedido - $descuento), 2);
        $metodoPago = isset($_POST['metodo_pago']) && trim((string) $_POST['metodo_pago']) !== ''
            ? trim((string) $_POST['metodo_pago'])
            : 'efectivo';
        $estadoPago = 'pendiente';

        $con = null;

        try {
            $con = DataBase::connect();
            if (!($con instanceof mysqli)) {
                throw new RuntimeException('DataBase::connect() no devolvió una conexión mysqli válida.');
            }

            $con->begin_transaction();

            // 1. Insertar cabecera del pedido
            $stmtPedido = $con->prepare(
                "INSERT INTO pedidos (
                usuario_id,
                estado,
                fecha_pedido,
                subtotal,
                descuento,
                total,
                metodo_pago,
                estado_pago
            ) VALUES (?, ?, NOW(), ?, ?, ?, ?, ?)"
            );
            if (!$stmtPedido) {
                throw new RuntimeException('Error preparando INSERT en pedidos: ' . $con->error);
            }

            $stmtPedido->bind_param(
                'isdddss',
                $uid,
                $estado,
                $subtotalPedido,
                $descuento,
                $totalPedido,
                $metodoPago,
                $estadoPago
            );
            if (!$stmtPedido->execute()) {
                throw new RuntimeException('Error ejecutando INSERT en pedidos: ' . $stmtPedido->error);
            }

            $pedidoId = (int) $con->insert_id;
            $stmtPedido->close();

            // 2. Insertar líneas de pedido_detalle
            $stmtDetalle = $con->prepare(
                "INSERT INTO pedido_detalle (
                pedido_id,
                producto_id,
                nombre_producto,
                precio_unitario,
                cantidad,
                subtotal
            ) VALUES (?, ?, ?, ?, ?, ?)"
            );
            if (!$stmtDetalle) {
                throw new RuntimeException('Error preparando INSERT en pedido_detalle: ' . $con->error);
            }

            // 3. Insertar ingredientes de pedido_detalle_ingrediente
            $stmtIng = $con->prepare(
                "INSERT INTO pedido_detalle_ingrediente (
                pedido_detalle_id,
                ingrediente_id,
                nombre_ingrediente,
                precio_extra,
                accion
            ) VALUES (?, ?, ?, ?, ?)"
            );
            if (!$stmtIng) {
                throw new RuntimeException('Error preparando INSERT en pedido_detalle_ingrediente: ' . $con->error);
            }

            foreach ($lineas as $linea) {
                $prodId = (int) $linea['producto_id'];
                $nomProd = (string) $linea['nombre_producto'];
                $precioUd = (float) $linea['precio_unitario'];
                $cant = (int) $linea['cantidad'];
                $subLinea = (float) $linea['subtotal'];

                $stmtDetalle->bind_param(
                    'iisdid',
                    $pedidoId,
                    $prodId,
                    $nomProd,
                    $precioUd,
                    $cant,
                    $subLinea
                );
                if (!$stmtDetalle->execute()) {
                    throw new RuntimeException('Error ejecutando INSERT en pedido_detalle: ' . $stmtDetalle->error);
                }

                $pedidoDetalleId = (int) $con->insert_id;

                foreach ($linea['ingredientes'] as $ing) {
                    $ingId = (int) ($ing['ingrediente_id'] ?? 0);
                    $nomIng = (string) ($ing['nombre_ingrediente'] ?? '');
                    $precioExtra = round((float) ($ing['precio_extra'] ?? 0), 2);
                    $accion = (string) ($ing['accion'] ?? 'anadir');

                    $stmtIng->bind_param(
                        'iisds',
                        $pedidoDetalleId,
                        $ingId,
                        $nomIng,
                        $precioExtra,
                        $accion
                    );
                    if (!$stmtIng->execute()) {
                        throw new RuntimeException('Error ejecutando INSERT en pedido_detalle_ingrediente: ' . $stmtIng->error);
                    }
                }
            }

            $stmtDetalle->close();
            $stmtIng->close();

            $con->commit();

            $_SESSION['carrito_items'] = [];
            $_SESSION['carrito_exito'] = 'Pedido #' . $pedidoId . ' guardado correctamente.';
        } catch (Throwable $e) {
            if ($con instanceof mysqli) {
                $con->rollback();
            }
            error_log('Error al tramitar pedido: ' . $e->getMessage());
            $_SESSION['carrito_error'] = 'No se pudo guardar el pedido.';
        }

        header('Location: index.php?controller=carrito&action=ver');
        exit;
    }

    private function obtenerConexionPDO(): PDO
    {
        if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
            return $GLOBALS['pdo'];
        }
        throw new RuntimeException('Configura obtenerConexionPDO() con tu conexión PDO.');
    }
}
