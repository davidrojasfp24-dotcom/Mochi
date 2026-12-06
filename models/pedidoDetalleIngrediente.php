<?php

class PedidoDetalleIngrediente
{
    private ?int $id;
    private int $pedido_detalle_id;
    private int $ingrediente_id;
    private string $nombre_ingrediente;
    private float $precio_extra;
    private string $accion;

    public function __construct(
        ?int $id = null,
        int $pedido_detalle_id = 0,
        int $ingrediente_id = 0,
        string $nombre_ingrediente = '',
        float $precio_extra = 0.0,
        string $accion = 'anadir'
    ) {
        $this->id = $id;
        $this->pedido_detalle_id = $pedido_detalle_id;
        $this->ingrediente_id = $ingrediente_id;
        $this->nombre_ingrediente = $nombre_ingrediente;
        $this->precio_extra = $precio_extra;
        $this->accion = $accion;
    }

    public function getId(): ?int { return $this->id; }
    public function getPedido_detalle_id(): int { return $this->pedido_detalle_id; }
    public function getPedidoDetalleId(): int { return $this->pedido_detalle_id; }
    public function getIngrediente_id(): int { return $this->ingrediente_id; }
    public function getIngredienteId(): int { return $this->ingrediente_id; }
    public function getNombre_ingrediente(): string { return $this->nombre_ingrediente; }
    public function getNombreIngrediente(): string { return $this->nombre_ingrediente; }
    public function getPrecio_extra(): float { return $this->precio_extra; }
    public function getPrecioExtra(): float { return $this->precio_extra; }
    public function getAccion(): string { return $this->accion; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setPedido_detalle_id(int $pedido_detalle_id): void { $this->pedido_detalle_id = $pedido_detalle_id; }
    public function setPedidoDetalleId(int $pedido_detalle_id): void { $this->pedido_detalle_id = $pedido_detalle_id; }
    public function setIngrediente_id(int $ingrediente_id): void { $this->ingrediente_id = $ingrediente_id; }
    public function setIngredienteId(int $ingrediente_id): void { $this->ingrediente_id = $ingrediente_id; }
    public function setNombre_ingrediente(string $nombre_ingrediente): void { $this->nombre_ingrediente = $nombre_ingrediente; }
    public function setNombreIngrediente(string $nombre_ingrediente): void { $this->nombre_ingrediente = $nombre_ingrediente; }
    public function setPrecio_extra(float $precio_extra): void { $this->precio_extra = $precio_extra; }
    public function setPrecioExtra(float $precio_extra): void { $this->precio_extra = $precio_extra; }
    public function setAccion(string $accion): void { $this->accion = $accion; }
}