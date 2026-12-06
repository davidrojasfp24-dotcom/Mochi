<?php

include_once("config/dataBase.php");
include_once("models/PedidoDetalle.php");
include_once("models/PedidoDetalleIngredienteDAO.php");

class PedidoDetalleDAO
{
    public static function getAll(bool $conIngredientes = false): array
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "SELECT id, pedido_id, producto_id, nombre_producto, precio_unitario, cantidad, subtotal
             FROM pedido_detalle
             ORDER BY id ASC"
        );
        $stmt->execute();
        $result = $stmt->get_result();

        $detalles = [];
        while ($row = $result->fetch_assoc()) {
            $detalleId = isset($row['id']) ? (int) $row['id'] : null;
            $ingredientes = ($conIngredientes && $detalleId !== null)
                ? PedidoDetalleIngredienteDAO::getByPedidoDetalleId($detalleId)
                : [];

            $detalles[] = new PedidoDetalle(
                $detalleId,
                (int) $row['pedido_id'],
                (int) $row['producto_id'],
                (string) $row['nombre_producto'],
                (float) $row['precio_unitario'],
                (int) $row['cantidad'],
                (float) $row['subtotal'],
                $ingredientes
            );
        }

        $stmt->close();
        $con->close();

        return $detalles;
    }

    public static function getById(int $id, bool $conIngredientes = true): ?PedidoDetalle
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "SELECT id, pedido_id, producto_id, nombre_producto, precio_unitario, cantidad, subtotal
             FROM pedido_detalle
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

        $detalleId = (int) $row['id'];
        $ingredientes = $conIngredientes
            ? PedidoDetalleIngredienteDAO::getByPedidoDetalleId($detalleId)
            : [];

        return new PedidoDetalle(
            $detalleId,
            (int) $row['pedido_id'],
            (int) $row['producto_id'],
            (string) $row['nombre_producto'],
            (float) $row['precio_unitario'],
            (int) $row['cantidad'],
            (float) $row['subtotal'],
            $ingredientes
        );
    }

    /** @return PedidoDetalle[] */
    public static function getByPedidoId(int $pedidoId, bool $conIngredientes = true): array
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "SELECT id, pedido_id, producto_id, nombre_producto, precio_unitario, cantidad, subtotal
             FROM pedido_detalle
             WHERE pedido_id = ?
             ORDER BY id ASC"
        );
        $stmt->bind_param("i", $pedidoId);
        $stmt->execute();
        $result = $stmt->get_result();

        $detalles = [];
        while ($row = $result->fetch_assoc()) {
            $detalleId = isset($row['id']) ? (int) $row['id'] : null;
            $ingredientes = ($conIngredientes && $detalleId !== null)
                ? PedidoDetalleIngredienteDAO::getByPedidoDetalleId($detalleId)
                : [];

            $detalles[] = new PedidoDetalle(
                $detalleId,
                (int) $row['pedido_id'],
                (int) $row['producto_id'],
                (string) $row['nombre_producto'],
                (float) $row['precio_unitario'],
                (int) $row['cantidad'],
                (float) $row['subtotal'],
                $ingredientes
            );
        }

        $stmt->close();
        $con->close();

        return $detalles;
    }

    public static function store(PedidoDetalle $detalle): int
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "INSERT INTO pedido_detalle
                (pedido_id, producto_id, nombre_producto, precio_unitario, cantidad, subtotal)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        $pedidoId = $detalle->getPedido_id();
        $productoId = $detalle->getProducto_id();
        $nombreProducto = $detalle->getNombre_producto();
        $precioUnitario = $detalle->getPrecio_unitario();
        $cantidad = $detalle->getCantidad();
        $subtotal = $detalle->getSubtotal();

        $stmt->bind_param(
            "iisdid",
            $pedidoId,
            $productoId,
            $nombreProducto,
            $precioUnitario,
            $cantidad,
            $subtotal
        );
        $stmt->execute();
        $nuevoId = (int) $con->insert_id;

        $stmt->close();
        $con->close();

        $detalle->setId($nuevoId);

        foreach ($detalle->getIngredientes() as $ing) {
            $ing->setPedido_detalle_id($nuevoId);
            PedidoDetalleIngredienteDAO::store($ing);
        }

        return $nuevoId;
    }

    public static function update(PedidoDetalle $detalle): bool
    {
        if ($detalle->getId() === null) {
            return false;
        }

        $con = DataBase::connect();
        $stmt = $con->prepare(
            "UPDATE pedido_detalle
             SET pedido_id = ?, producto_id = ?, nombre_producto = ?, precio_unitario = ?, cantidad = ?, subtotal = ?
             WHERE id = ?"
        );

        $pedidoId = $detalle->getPedido_id();
        $productoId = $detalle->getProducto_id();
        $nombreProducto = $detalle->getNombre_producto();
        $precioUnitario = $detalle->getPrecio_unitario();
        $cantidad = $detalle->getCantidad();
        $subtotal = $detalle->getSubtotal();
        $id = $detalle->getId();

        $stmt->bind_param(
            "iisdidi",
            $pedidoId,
            $productoId,
            $nombreProducto,
            $precioUnitario,
            $cantidad,
            $subtotal,
            $id
        );
        $stmt->execute();
        $ok = $stmt->errno === 0;

        $stmt->close();
        $con->close();

        return $ok;
    }

    public static function destroy(int $id): bool
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("DELETE FROM pedido_detalle WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;

        $stmt->close();
        $con->close();

        return $afectadas > 0;
    }
}