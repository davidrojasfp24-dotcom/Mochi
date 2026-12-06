<?php

include_once("config/dataBase.php");
include_once("models/Pedido.php");
include_once("models/PedidoDetalleDAO.php");

class PedidoDAO
{
    /** @return Pedido[] */
    public static function getAll(bool $conDetalles = false): array
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "SELECT id, usuario_id, estado, fecha_pedido, subtotal, descuento, total, metodo_pago, estado_pago
             FROM pedidos
             ORDER BY id DESC"
        );
        $stmt->execute();
        $result = $stmt->get_result();

        $pedidos = [];
        while ($row = $result->fetch_assoc()) {
            $pedidoId = isset($row['id']) ? (int) $row['id'] : null;
            $detalles = ($conDetalles && $pedidoId !== null)
                ? PedidoDetalleDAO::getByPedidoId($pedidoId, true)
                : [];

            $pedidos[] = new Pedido(
                $pedidoId,
                (int) $row['usuario_id'],
                (string) $row['estado'],
                $row['fecha_pedido'] !== null ? (string) $row['fecha_pedido'] : null,
                (float) $row['subtotal'],
                (float) $row['descuento'],
                (float) $row['total'],
                (string) $row['metodo_pago'],
                (string) $row['estado_pago'],
                $detalles
            );
        }

        $stmt->close();
        $con->close();

        return $pedidos;
    }

    public static function getById(int $id, bool $conDetalles = true): ?Pedido
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "SELECT id, usuario_id, estado, fecha_pedido, subtotal, descuento, total, metodo_pago, estado_pago
             FROM pedidos
             WHERE id = ?
             LIMIT 1"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        $stmt->close();
        $con->close();

        if (!$row) {
            return null;
        }

        $pedidoId = (int) $row['id'];
        $detalles = $conDetalles
            ? PedidoDetalleDAO::getByPedidoId($pedidoId, true)
            : [];

        return new Pedido(
            $pedidoId,
            (int) $row['usuario_id'],
            (string) $row['estado'],
            $row['fecha_pedido'] !== null ? (string) $row['fecha_pedido'] : null,
            (float) $row['subtotal'],
            (float) $row['descuento'],
            (float) $row['total'],
            (string) $row['metodo_pago'],
            (string) $row['estado_pago'],
            $detalles
        );
    }

    /** @return Pedido[] */
    public static function getByUsuarioId(int $usuarioId, bool $conDetalles = false): array
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "SELECT id, usuario_id, estado, fecha_pedido, subtotal, descuento, total, metodo_pago, estado_pago
             FROM pedidos
             WHERE usuario_id = ?
             ORDER BY id DESC"
        );
        $stmt->bind_param("i", $usuarioId);
        $stmt->execute();
        $result = $stmt->get_result();

        $pedidos = [];
        while ($row = $result->fetch_assoc()) {
            $pedidoId = isset($row['id']) ? (int) $row['id'] : null;
            $detalles = ($conDetalles && $pedidoId !== null)
                ? PedidoDetalleDAO::getByPedidoId($pedidoId, true)
                : [];

            $pedidos[] = new Pedido(
                $pedidoId,
                (int) $row['usuario_id'],
                (string) $row['estado'],
                $row['fecha_pedido'] !== null ? (string) $row['fecha_pedido'] : null,
                (float) $row['subtotal'],
                (float) $row['descuento'],
                (float) $row['total'],
                (string) $row['metodo_pago'],
                (string) $row['estado_pago'],
                $detalles
            );
        }

        $stmt->close();
        $con->close();

        return $pedidos;
    }

    public static function store(Pedido $pedido): int
    {
        $con = DataBase::connect();

        if ($pedido->getFecha_pedido() !== null && $pedido->getFecha_pedido() !== '') {
            $stmt = $con->prepare(
                "INSERT INTO pedidos
                    (usuario_id, estado, fecha_pedido, subtotal, descuento, total, metodo_pago, estado_pago)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $usuarioId = $pedido->getUsuario_id();
            $estado = $pedido->getEstado();
            $fechaPedido = $pedido->getFecha_pedido();
            $subtotal = $pedido->getSubtotal();
            $descuento = $pedido->getDescuento();
            $total = $pedido->getTotal();
            $metodoPago = $pedido->getMetodo_pago();
            $estadoPago = $pedido->getEstado_pago();

            $stmt->bind_param(
                "issdddss",
                $usuarioId,
                $estado,
                $fechaPedido,
                $subtotal,
                $descuento,
                $total,
                $metodoPago,
                $estadoPago
            );
        } else {
            $stmt = $con->prepare(
                "INSERT INTO pedidos
                    (usuario_id, estado, subtotal, descuento, total, metodo_pago, estado_pago)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $usuarioId = $pedido->getUsuario_id();
            $estado = $pedido->getEstado();
            $subtotal = $pedido->getSubtotal();
            $descuento = $pedido->getDescuento();
            $total = $pedido->getTotal();
            $metodoPago = $pedido->getMetodo_pago();
            $estadoPago = $pedido->getEstado_pago();

            $stmt->bind_param(
                "isdddss",
                $usuarioId,
                $estado,
                $subtotal,
                $descuento,
                $total,
                $metodoPago,
                $estadoPago
            );
        }

        $stmt->execute();
        $nuevoId = (int) $con->insert_id;

        $stmt->close();
        $con->close();

        $pedido->setId($nuevoId);

        foreach ($pedido->getDetalles() as $detalle) {
            $detalle->setPedido_id($nuevoId);
            PedidoDetalleDAO::store($detalle);
        }

        return $nuevoId;
    }

    public static function update(Pedido $pedido): bool
    {
        if ($pedido->getId() === null) {
            return false;
        }

        $con = DataBase::connect();
        $stmt = $con->prepare(
            "UPDATE pedidos
             SET usuario_id = ?, estado = ?, subtotal = ?, descuento = ?, total = ?, metodo_pago = ?, estado_pago = ?
             WHERE id = ?"
        );

        $usuarioId = $pedido->getUsuario_id();
        $estado = $pedido->getEstado();
        $subtotal = $pedido->getSubtotal();
        $descuento = $pedido->getDescuento();
        $total = $pedido->getTotal();
        $metodoPago = $pedido->getMetodo_pago();
        $estadoPago = $pedido->getEstado_pago();
        $id = $pedido->getId();

        $stmt->bind_param(
            "isdddssi",
            $usuarioId,
            $estado,
            $subtotal,
            $descuento,
            $total,
            $metodoPago,
            $estadoPago,
            $id
        );
        $stmt->execute();
        $ok = $stmt->errno === 0;

        $stmt->close();
        $con->close();

        return $ok;
    }

    public static function updateEstado(int $id, string $estado, ?string $estadoPago = null): bool
    {
        $con = DataBase::connect();

        if ($estadoPago !== null) {
            $stmt = $con->prepare("UPDATE pedidos SET estado = ?, estado_pago = ? WHERE id = ?");
            $stmt->bind_param("ssi", $estado, $estadoPago, $id);
        } else {
            $stmt = $con->prepare("UPDATE pedidos SET estado = ? WHERE id = ?");
            $stmt->bind_param("si", $estado, $id);
        }

        $stmt->execute();
        $ok = $stmt->errno === 0;

        $stmt->close();
        $con->close();

        return $ok;
    }

    public static function destroy(int $id): bool
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("DELETE FROM pedidos WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;

        $stmt->close();
        $con->close();

        return $afectadas > 0;
    }
}