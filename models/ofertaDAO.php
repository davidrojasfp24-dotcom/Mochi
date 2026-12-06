<?php

include_once("config/dataBase.php");
include_once("models/Oferta.php");

class OfertaDAO
{
    public static function getAllJson(): array
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "SELECT o.id, o.nombre, o.descripcion, o.tipo, o.valor, o.codigo,
                    o.fecha_inicio, o.fecha_fin, o.activa,
                    GROUP_CONCAT(op.producto_id ORDER BY op.producto_id) AS productos_ids
             FROM ofertas o
             LEFT JOIN oferta_producto op ON op.oferta_id = o.id
             GROUP BY o.id
             ORDER BY o.id DESC"
        );
        $stmt->execute();
        $result = $stmt->get_result();

        $ofertas = [];
        while ($row = $result->fetch_assoc()) {
            $ids = [];
            if (!empty($row['productos_ids'])) {
                $ids = array_map('intval', explode(',', $row['productos_ids']));
            }
            $row['productos_ids'] = $ids;
            $row['producto_id'] = $ids[0] ?? null;
            $ofertas[] = $row;
        }

        $stmt->close();
        $con->close();

        return $ofertas;
    }

    public static function getVigentesPorProducto(int $productoId): array
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "SELECT o.id, o.nombre, o.descripcion, o.tipo, o.valor, o.codigo,
                    o.fecha_inicio, o.fecha_fin, o.activa
             FROM ofertas o
             INNER JOIN oferta_producto op ON op.oferta_id = o.id
             WHERE op.producto_id = ?
               AND o.activa = 1
               AND (o.fecha_inicio IS NULL OR o.fecha_inicio <= NOW())
               AND (o.fecha_fin IS NULL OR o.fecha_fin >= NOW())
             ORDER BY o.valor DESC, o.id DESC"
        );
        $stmt->bind_param("i", $productoId);
        $stmt->execute();
        $result = $stmt->get_result();

        $ofertas = [];
        while ($row = $result->fetch_assoc()) {
            $ofertas[] = $row;
        }

        $stmt->close();
        $con->close();

        return $ofertas;
    }

    private static function sincronizarProductos(mysqli $con, int $ofertaId, array $productosIds): void
    {
        $stmtDel = $con->prepare("DELETE FROM oferta_producto WHERE oferta_id = ?");
        $stmtDel->bind_param("i", $ofertaId);
        $stmtDel->execute();
        $stmtDel->close();

        $idsLimpias = [];
        foreach ($productosIds as $pid) {
            if (is_scalar($pid) && ctype_digit((string) $pid)) {
                $idInt = (int) $pid;
                if ($idInt > 0 && !in_array($idInt, $idsLimpias, true)) {
                    $idsLimpias[] = $idInt;
                }
            }
        }

        if (empty($idsLimpias)) {
            return;
        }

        $stmtIns = $con->prepare("INSERT INTO oferta_producto (oferta_id, producto_id) VALUES (?, ?)");
        foreach ($idsLimpias as $pid) {
            $stmtIns->bind_param("ii", $ofertaId, $pid);
            $stmtIns->execute();
        }
        $stmtIns->close();
    }

    public static function store(Oferta $oferta): int
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "INSERT INTO ofertas (nombre, descripcion, tipo, valor, codigo, fecha_inicio, fecha_fin, activa)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $nombre       = $oferta->getNombre();
        $descripcion  = $oferta->getDescripcion();
        $tipo         = $oferta->getTipo();
        $valor        = $oferta->getValor();
        $codigo       = $oferta->getCodigo();
        $fecha_inicio = $oferta->getFecha_inicio();
        $fecha_fin    = $oferta->getFecha_fin();
        $activa       = $oferta->getActiva();

        $stmt->bind_param(
            "sssdsssi",
            $nombre,
            $descripcion,
            $tipo,
            $valor,
            $codigo,
            $fecha_inicio,
            $fecha_fin,
            $activa
        );
        $stmt->execute();
        $nuevoId = (int) $con->insert_id;
        $stmt->close();

        self::sincronizarProductos($con, $nuevoId, $oferta->getProductos_ids());

        $con->close();
        return $nuevoId;
    }

    public static function update(Oferta $oferta): void
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "UPDATE ofertas
             SET nombre = ?, descripcion = ?, tipo = ?, valor = ?, codigo = ?,
                 fecha_inicio = ?, fecha_fin = ?, activa = ?
             WHERE id = ?"
        );

        $nombre       = $oferta->getNombre();
        $descripcion  = $oferta->getDescripcion();
        $tipo         = $oferta->getTipo();
        $valor        = $oferta->getValor();
        $codigo       = $oferta->getCodigo();
        $fecha_inicio = $oferta->getFecha_inicio();
        $fecha_fin    = $oferta->getFecha_fin();
        $activa       = $oferta->getActiva();
        $id           = $oferta->getId();

        $stmt->bind_param(
            "sssdsssii",
            $nombre,
            $descripcion,
            $tipo,
            $valor,
            $codigo,
            $fecha_inicio,
            $fecha_fin,
            $activa,
            $id
        );
        $stmt->execute();
        $stmt->close();

        if ($id !== null) {
            self::sincronizarProductos($con, $id, $oferta->getProductos_ids());
        }

        $con->close();
    }

    public static function destroy(int $id): void
    {
        $con = DataBase::connect();

        $stmtRel = $con->prepare("DELETE FROM oferta_producto WHERE oferta_id = ?");
        $stmtRel->bind_param("i", $id);
        $stmtRel->execute();
        $stmtRel->close();

        $stmt = $con->prepare("DELETE FROM ofertas WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $con->close();
    }

    public static function calcularPrecioConOferta(float $precioBase, array $ofertas): array
    {
        $precioFinal = $precioBase;
        $ofertaAplicada = null;

        if (!empty($ofertas)) {
            $oferta = $ofertas[0];
            $valor = (float) $oferta['valor'];
            $tipo = strtolower(trim((string) $oferta['tipo']));

            if ($tipo === 'porcentaje') {
                $precioFinal = $precioBase * (1 - ($valor / 100));
            } elseif ($tipo === 'fijo' || $tipo === 'importe') {
                $precioFinal = $precioBase - $valor;
            }

            if ($precioFinal < 0) {
                $precioFinal = 0.0;
            }
            $precioFinal = round($precioFinal, 2);

            $ofertaAplicada = [
                'id' => (int) $oferta['id'],
                'nombre' => $oferta['nombre'],
                'tipo' => $oferta['tipo'],
                'valor' => $valor,
                'codigo' => $oferta['codigo'],
            ];
        }

        return [
            'precio_original' => round($precioBase, 2),
            'precio_final' => $precioFinal,
            'oferta' => $ofertaAplicada,
        ];
    }
}