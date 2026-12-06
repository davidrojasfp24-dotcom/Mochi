<?php

class PedidoDetalle
{
    private ?int $id;
    private int $pedido_id;
    private int $producto_id;
    private string $nombre_producto;
    private float $precio_unitario;
    private int $cantidad;
    private float $subtotal;

    /** @var PedidoDetalleIngrediente[] */
    private array $ingredientes;

    public function __construct(
        ?int $id = null,
        int $pedido_id = 0,
        int $producto_id = 0,
        string $nombre_producto = '',
        float $precio_unitario = 0.0,
        int $cantidad = 1,
        float $subtotal = 0.0,
        array $ingredientes = []
    ) {
        $this->id = $id;
        $this->pedido_id = $pedido_id;
        $this->producto_id = $producto_id;
        $this->nombre_producto = $nombre_producto;
        $this->precio_unitario = $precio_unitario;
        $this->cantidad = $cantidad;
        $this->subtotal = $subtotal;
        $this->ingredientes = $ingredientes;
    }

    public function getId(): ?int { return $this->id; }
    public function getPedido_id(): int { return $this->pedido_id; }
    public function getPedidoId(): int { return $this->pedido_id; }
    public function getProducto_id(): int { return $this->producto_id; }
    public function getProductoId(): int { return $this->producto_id; }
    public function getNombre_producto(): string { return $this->nombre_producto; }
    public function getNombreProducto(): string { return $this->nombre_producto; }
    public function getPrecio_unitario(): float { return $this->precio_unitario; }
    public function getPrecioUnitario(): float { return $this->precio_unitario; }
    public function getCantidad(): int { return $this->cantidad; }
    public function getSubtotal(): float { return $this->subtotal; }

    /** @return PedidoDetalleIngrediente[] */
    public function getIngredientes(): array { return $this->ingredientes; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setPedido_id(int $pedido_id): void { $this->pedido_id = $pedido_id; }
    public function setPedidoId(int $pedido_id): void { $this->pedido_id = $pedido_id; }
    public function setProducto_id(int $producto_id): void { $this->producto_id = $producto_id; }
    public function setProductoId(int $producto_id): void { $this->producto_id = $producto_id; }
    public function setNombre_producto(string $nombre_producto): void { $this->nombre_producto = $nombre_producto; }
    public function setNombreProducto(string $nombre_producto): void { $this->nombre_producto = $nombre_producto; }
    public function setPrecio_unitario(float $precio_unitario): void { $this->precio_unitario = $precio_unitario; }
    public function setPrecioUnitario(float $precio_unitario): void { $this->precio_unitario = $precio_unitario; }
    public function setCantidad(int $cantidad): void { $this->cantidad = $cantidad; }
    public function setSubtotal(float $subtotal): void { $this->subtotal = $subtotal; }

    /** @param PedidoDetalleIngrediente[] $ingredientes */
    public function setIngredientes(array $ingredientes): void { $this->ingredientes = $ingredientes; }
}