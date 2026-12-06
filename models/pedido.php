<?php

class Pedido
{
    private ?int $id;
    private int $usuario_id;
    private string $estado;
    private ?string $fecha_pedido;
    private float $subtotal;
    private float $descuento;
    private float $total;
    private string $metodo_pago;
    private string $estado_pago;

    /** @var PedidoDetalle[] */
    private array $detalles;

    public function __construct(
        ?int $id = null,
        int $usuario_id = 0,
        string $estado = 'pendiente',
        ?string $fecha_pedido = null,
        float $subtotal = 0.0,
        float $descuento = 0.0,
        float $total = 0.0,
        string $metodo_pago = 'efectivo',
        string $estado_pago = 'pendiente',
        array $detalles = []
    ) {
        $this->id = $id;
        $this->usuario_id = $usuario_id;
        $this->estado = $estado;
        $this->fecha_pedido = $fecha_pedido;
        $this->subtotal = $subtotal;
        $this->descuento = $descuento;
        $this->total = $total;
        $this->metodo_pago = $metodo_pago;
        $this->estado_pago = $estado_pago;
        $this->detalles = $detalles;
    }

    public function getId(): ?int { return $this->id; }
    public function getUsuario_id(): int { return $this->usuario_id; }
    public function getUsuarioId(): int { return $this->usuario_id; }
    public function getEstado(): string { return $this->estado; }
    public function getFecha_pedido(): ?string { return $this->fecha_pedido; }
    public function getFechaPedido(): ?string { return $this->fecha_pedido; }
    public function getSubtotal(): float { return $this->subtotal; }
    public function getDescuento(): float { return $this->descuento; }
    public function getTotal(): float { return $this->total; }
    public function getMetodo_pago(): string { return $this->metodo_pago; }
    public function getMetodoPago(): string { return $this->metodo_pago; }
    public function getEstado_pago(): string { return $this->estado_pago; }
    public function getEstadoPago(): string { return $this->estado_pago; }

    /** @return PedidoDetalle[] */
    public function getDetalles(): array { return $this->detalles; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setUsuario_id(int $usuario_id): void { $this->usuario_id = $usuario_id; }
    public function setUsuarioId(int $usuario_id): void { $this->usuario_id = $usuario_id; }
    public function setEstado(string $estado): void { $this->estado = $estado; }
    public function setFecha_pedido(?string $fecha_pedido): void { $this->fecha_pedido = $fecha_pedido; }
    public function setFechaPedido(?string $fecha_pedido): void { $this->fecha_pedido = $fecha_pedido; }
    public function setSubtotal(float $subtotal): void { $this->subtotal = $subtotal; }
    public function setDescuento(float $descuento): void { $this->descuento = $descuento; }
    public function setTotal(float $total): void { $this->total = $total; }
    public function setMetodo_pago(string $metodo_pago): void { $this->metodo_pago = $metodo_pago; }
    public function setMetodoPago(string $metodo_pago): void { $this->metodo_pago = $metodo_pago; }
    public function setEstado_pago(string $estado_pago): void { $this->estado_pago = $estado_pago; }
    public function setEstadoPago(string $estado_pago): void { $this->estado_pago = $estado_pago; }

    /** @param PedidoDetalle[] $detalles */
    public function setDetalles(array $detalles): void { $this->detalles = $detalles; }
}