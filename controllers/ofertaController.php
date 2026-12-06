<?php

include_once("models/OfertaDAO.php");
include_once("models/Oferta.php");

class ofertaController
{
    private function extraerProductosIds(array $datos): array
    {
        if (isset($datos['productos_ids']) && is_array($datos['productos_ids'])) {
            return $datos['productos_ids'];
        }
        if (isset($datos['producto_id']) && $datos['producto_id'] !== '' && ctype_digit((string) $datos['producto_id'])) {
            return [(int) $datos['producto_id']];
        }
        return [];
    }

    private function normalizarFecha(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        $trim = trim($valor);
        if ($trim === '') {
            return null;
        }
        if (strlen($trim) === 10) {
            return $trim . ' 00:00:00';
        }
        return $trim;
    }

    public function api(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $metodo = $_SERVER['REQUEST_METHOD'];

        if ($metodo === "GET") {
            echo json_encode(OfertaDAO::getAllJson());
            return;
        }

        if ($metodo === "DELETE") {
            $datos = json_decode(file_get_contents('php://input'), true);
            if (!isset($datos['id']) || !ctype_digit((string) $datos['id'])) {
                http_response_code(400);
                echo json_encode(["error" => "ID no válido"]);
                return;
            }
            OfertaDAO::destroy((int) $datos['id']);
            http_response_code(200);
            echo json_encode(["mensaje" => "Eliminado"]);
            return;
        }

        if ($metodo === "POST") {
            $datos = json_decode(file_get_contents('php://input'), true);
            if (!is_array($datos)) {
                http_response_code(400);
                echo json_encode(["error" => "JSON no válido"]);
                return;
            }

            $nombre      = isset($datos['nombre']) ? trim((string) $datos['nombre']) : '';
            $descripcion = isset($datos['descripcion']) ? trim((string) $datos['descripcion']) : '';
            $tipo        = isset($datos['tipo']) ? trim((string) $datos['tipo']) : 'porcentaje';
            $valor       = $datos['valor'] ?? '';
            $codigo      = isset($datos['codigo']) ? trim((string) $datos['codigo']) : '';
            $fechaInicio = $this->normalizarFecha(isset($datos['fecha_inicio']) ? (string) $datos['fecha_inicio'] : null);
            $fechaFin    = $this->normalizarFecha(isset($datos['fecha_fin']) ? (string) $datos['fecha_fin'] : null);
            $activa      = isset($datos['activa']) ? (int) (bool) $datos['activa'] : 1;
            $prodIds     = $this->extraerProductosIds($datos);

            if ($nombre === '' || $tipo === '' || !is_numeric($valor) || (float) $valor < 0) {
                http_response_code(400);
                echo json_encode(["error" => "Datos no válidos"]);
                return;
            }

            $oferta = new Oferta(
                null,
                $nombre,
                $descripcion,
                $tipo,
                (float) $valor,
                $codigo,
                $fechaInicio,
                $fechaFin,
                $activa,
                $prodIds
            );

            $id = OfertaDAO::store($oferta);
            http_response_code(201);
            echo json_encode(["mensaje" => "Creado", "id" => $id]);
            return;
        }

        if ($metodo === "PUT") {
            $datos = json_decode(file_get_contents('php://input'), true);
            if (!is_array($datos)) {
                http_response_code(400);
                echo json_encode(["error" => "JSON no válido"]);
                return;
            }

            $id          = isset($datos['id']) ? trim((string) $datos['id']) : '';
            $nombre      = isset($datos['nombre']) ? trim((string) $datos['nombre']) : '';
            $descripcion = isset($datos['descripcion']) ? trim((string) $datos['descripcion']) : '';
            $tipo        = isset($datos['tipo']) ? trim((string) $datos['tipo']) : 'porcentaje';
            $valor       = $datos['valor'] ?? '';
            $codigo      = isset($datos['codigo']) ? trim((string) $datos['codigo']) : '';
            $fechaInicio = $this->normalizarFecha(isset($datos['fecha_inicio']) ? (string) $datos['fecha_inicio'] : null);
            $fechaFin    = $this->normalizarFecha(isset($datos['fecha_fin']) ? (string) $datos['fecha_fin'] : null);
            $activa      = isset($datos['activa']) ? (int) (bool) $datos['activa'] : 1;
            $prodIds     = $this->extraerProductosIds($datos);

            if (
                $id === '' || !ctype_digit($id) ||
                $nombre === '' || $tipo === '' ||
                !is_numeric($valor) || (float) $valor < 0
            ) {
                http_response_code(400);
                echo json_encode(["error" => "Datos no válidos"]);
                return;
            }

            $oferta = new Oferta(
                (int) $id,
                $nombre,
                $descripcion,
                $tipo,
                (float) $valor,
                $codigo,
                $fechaInicio,
                $fechaFin,
                $activa,
                $prodIds
            );

            OfertaDAO::update($oferta);
            http_response_code(200);
            echo json_encode(["mensaje" => "Actualizado"]);
            return;
        }

        http_response_code(405);
        echo json_encode(["error" => "Método no permitido"]);
    }
}