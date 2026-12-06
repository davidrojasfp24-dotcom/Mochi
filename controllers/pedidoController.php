<?php

include_once("models/PedidoDAO.php");
include_once("models/PedidoDetalleDAO.php");
include_once("models/PedidoDetalleIngredienteDAO.php");

class pedidoController
{
    /**
     * Serializa un Pedido (con sus detalles e ingredientes) a array listo para JSON.
     *
     * @return array<string, mixed>
     */
    private function serializarPedido(Pedido $pedido): array
    {
        $detallesArr = [];

        foreach ($pedido->getDetalles() as $detalle) {
            $ingredientesArr = [];
            foreach ($detalle->getIngredientes() as $ing) {
                $ingredientesArr[] = [
                    "id" => $ing->getId(),
                    "pedido_detalle_id" => $ing->getPedido_detalle_id(),
                    "ingrediente_id" => $ing->getIngrediente_id(),
                    "nombre_ingrediente" => $ing->getNombre_ingrediente(),
                    "precio_extra" => $ing->getPrecio_extra(),
                    "accion" => $ing->getAccion(),
                ];
            }

            $detallesArr[] = [
                "id" => $detalle->getId(),
                "pedido_id" => $detalle->getPedido_id(),
                "producto_id" => $detalle->getProducto_id(),
                "nombre_producto" => $detalle->getNombre_producto(),
                "precio_unitario" => $detalle->getPrecio_unitario(),
                "cantidad" => $detalle->getCantidad(),
                "subtotal" => $detalle->getSubtotal(),
                "ingredientes" => $ingredientesArr,
            ];
        }

        return [
            "id" => $pedido->getId(),
            "usuario_id" => $pedido->getUsuario_id(),
            "estado" => $pedido->getEstado(),
            "fecha_pedido" => $pedido->getFecha_pedido(),
            "subtotal" => $pedido->getSubtotal(),
            "descuento" => $pedido->getDescuento(),
            "total" => $pedido->getTotal(),
            "metodo_pago" => $pedido->getMetodo_pago(),
            "estado_pago" => $pedido->getEstado_pago(),
            "detalles" => $detallesArr,
        ];
    }

    /**
     * API para el panel de administración:
     * - GET: devuelve pedidos (o uno por ?id=), cada uno con sus detalles (productos) e ingredientes.
     * - PUT: actualiza únicamente el estado del pedido.
     * - POST / DELETE: no permitidos (405).
     */
    public function api(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if ($metodo === "GET") {
            if (isset($_GET['id'])) {
                if (!ctype_digit((string) $_GET['id'])) {
                    http_response_code(400);
                    echo json_encode(["error" => "ID no válido"]);
                    return;
                }

                $pedido = PedidoDAO::getById((int) $_GET['id'], true);
                if ($pedido === null) {
                    http_response_code(404);
                    echo json_encode(["error" => "Pedido no encontrado"]);
                    return;
                }

                echo json_encode($this->serializarPedido($pedido));
                return;
            }

            $pedidos = PedidoDAO::getAll(true);
            $resultado = [];
            foreach ($pedidos as $pedido) {
                $resultado[] = $this->serializarPedido($pedido);
            }

            echo json_encode($resultado);
            return;
        }

        if ($metodo === "PUT") {
            $raw = file_get_contents('php://input');
            $datos = json_decode($raw ?: '', true);

            if (!is_array($datos)) {
                http_response_code(400);
                echo json_encode(["error" => "JSON no válido"]);
                return;
            }

            $idRaw = $datos['id'] ?? ($_GET['id'] ?? '');
            $idStr = trim((string) $idRaw);
            $estado = isset($datos['estado']) ? trim((string) $datos['estado']) : '';

            if ($idStr === '' || !ctype_digit($idStr) || $estado === '') {
                http_response_code(400);
                echo json_encode(["error" => "Debes indicar un ID y un estado válido"]);
                return;
            }

            $id = (int) $idStr;
            $pedidoExistente = PedidoDAO::getById($id, false);
            if ($pedidoExistente === null) {
                http_response_code(404);
                echo json_encode(["error" => "Pedido no encontrado"]);
                return;
            }

            $actualizado = PedidoDAO::updateEstado($id, $estado);
            if (!$actualizado) {
                http_response_code(500);
                echo json_encode(["error" => "No se pudo actualizar el estado del pedido"]);
                return;
            }

            $pedidoActualizado = PedidoDAO::getById($id, true);
            http_response_code(200);
            echo json_encode([
                "mensaje" => "Estado actualizado",
                "pedido" => $pedidoActualizado ? $this->serializarPedido($pedidoActualizado) : null,
            ]);
            return;
        }

        http_response_code(405);
        echo json_encode(["error" => "Método no permitido"]);
    }

    /**
     * Acción PHP para mostrar en el perfil los pedidos del usuario logueado,
     * cada uno con sus productos (detalles) e ingredientes.
     */
    public function misPedidos(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $usuarioId = $_SESSION['usuario_id'] ?? ($_SESSION['id_usuario'] ?? null);
        if ($usuarioId === null || !is_numeric($usuarioId)) {
            header('Location: index.php?controller=usuario&action=login');
            exit;
        }

        $pedidos = PedidoDAO::getByUsuarioId((int) $usuarioId, true);

        $view = "views/perfil/pedidos.php";
        include_once 'views/main.php';
    }

    /**
     * Acción PHP para ver el detalle completo de un pedido concreto del usuario
     * (con sus productos e ingredientes).
     */
    public function verDetalle(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $usuarioId = $_SESSION['usuario_id'] ?? ($_SESSION['id_usuario'] ?? null);
        if ($usuarioId === null || !is_numeric($usuarioId)) {
            header('Location: index.php?controller=usuario&action=login');
            exit;
        }

        $pedidoId = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
        $pedido = $pedidoId > 0 ? PedidoDAO::getById($pedidoId, true) : null;

        if ($pedido === null || $pedido->getUsuario_id() !== (int) $usuarioId) {
            header('Location: index.php?controller=pedido&action=misPedidos');
            exit;
        }

        $view = "views/perfil/detalle_pedido.php";
        include_once 'views/main.php';
    }
}