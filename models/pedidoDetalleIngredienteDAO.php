<?php

include_once("config/dataBase.php");
include_once("models/PedidoDetalleIngrediente.php");

class PedidoDetalleIngredienteDAO
{
    public static function getAll(): array
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "SELECT id, pedido_detalle_id, ingrediente_id, nombre_ingrediente, precio_extra, accion
             FROM pedido_detalle_ingrediente
             ORDER BY id ASC"
        );
        $stmt->execute();
        $result = $stmt->get_result();

        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = new PedidoDetalleIngrediente(
                isset($row['id']) ? (int) $row['id'] : null,
                (int) $row['pedido_detalle_id'],
                (int) $row['ingrediente_id'],
                (string) $row['nombre_ingrediente'],
                (float) $row['precio_extra'],
                (string) $row['accion']
            );
        }

        $stmt->close();
        $con->close();

        return $items;
    }

    public static function getById(int $id): ?PedidoDetalleIngrediente
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "SELECT id, pedido_detalle_id, ingrediente_id, nombre_ingrediente, precio_extra, accion
             FROM pedido_detalle_ingrediente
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

        return new PedidoDetalleIngrediente(
            isset($row['id']) ? (int) $row['id'] : null,
            (int) $row['pedido_detalle_id'],
            (int) $row['ingrediente_id'],
            (string) $row['nombre_ingrediente'],
            (float) $row['precio_extra'],
            (string) $row['accion']
        );
    }

    /** @return PedidoDetalleIngrediente[] */
    public static function getByPedidoDetalleId(int $pedidoDetalleId): array
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "SELECT id, pedido_detalle_id, ingrediente_id, nombre_ingrediente, precio_extra, accion
             FROM pedido_detalle_ingrediente
             WHERE pedido_detalle_id = ?
             ORDER BY id ASC"
        );
        $stmt->bind_param("i", $pedidoDetalleId);
        $stmt->execute();
        $result = $stmt->get_result();

        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = new PedidoDetalleIngrediente(
                isset($row['id']) ? (int) $row['id'] : null,
                (int) $row['pedido_detalle_id'],
                (int) $row['ingrediente_id'],
                (string) $row['nombre_ingrediente'],
                (float) $row['precio_extra'],
                (string) $row['accion']
            );
        }

        $stmt->close();
        $con->close();

        return $items;
    }

    public static function store(PedidoDetalleIngrediente $item): int
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "INSERT INTO pedido_detalle_ingrediente
                (pedido_detalle_id, ingrediente_id, nombre_ingrediente, precio_extra, accion)
             VALUES (?, ?, ?, ?, ?)"
        );

        $pedidoDetalleId = $item->getPedido_detalle_id();
        $ingredienteId = $item->getIngrediente_id();
        $nombreIngrediente = $item->getNombre_ingrediente();
        $precioExtra = $item->getPrecio_extra();
        $accion = $item->getAccion();

        $stmt->bind_param(
            "iisds",
            $pedidoDetalleId,
            $ingredienteId,
            $nombreIngrediente,
            $precioExtra,
            $accion
        );
        $stmt->execute();
        $nuevoId = (int) $con->insert_id;

        $stmt->close();
        $con->close();

        $item->setId($nuevoId);
        return $nuevoId;
    }

    public static function update(PedidoDetalleIngrediente $item): bool
    {
        if ($item->getId() === null) {
            return false;
        }

        $con = DataBase::connect();
        $stmt = $con->prepare(
            "UPDATE pedido_detalle_ingrediente
             SET pedido_detalle_id = ?, ingrediente_id = ?, nombre_ingrediente = ?, precio_extra = ?, accion = ?
             WHERE id = ?"
        );

        $pedidoDetalleId = $item->getPedido_detalle_id();
        $ingredienteId = $item->getIngrediente_id();
        $nombreIngrediente = $item->getNombre_ingrediente();
        $precioExtra = $item->getPrecio_extra();
        $accion = $item->getAccion();
        $id = $item->getId();

        $stmt->bind_param(
            "iisdsi",
            $pedidoDetalleId,
            $ingredienteId,
            $nombreIngrediente,
            $precioExtra,
            $accion,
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
        $stmt = $con->prepare("DELETE FROM pedido_detalle_ingrediente WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $afectadas = $stmt->affected_rows;

        $stmt->close();
        $con->close();

        return $afectadas > 0;
    }
}