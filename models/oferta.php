<?php

class Oferta
{
    public ?int $id;
    public string $nombre;
    public string $descripcion;
    public string $tipo;
    public float $valor;
    public string $codigo;
    public ?string $fecha_inicio;
    public ?string $fecha_fin;
    public int $activa;
    public array $productos_ids;

    public function __construct(
        ?int $id,
        string $nombre,
        string $descripcion,
        string $tipo,
        float $valor,
        string $codigo,
        ?string $fecha_inicio,
        ?string $fecha_fin,
        int $activa = 1,
        array $productos_ids = []
    ) {
        $this->id = $id;
        $this->nombre = $nombre;
        $this->descripcion = $descripcion;
        $this->tipo = $tipo;
        $this->valor = $valor;
        $this->codigo = $codigo;
        $this->fecha_inicio = $fecha_inicio;
        $this->fecha_fin = $fecha_fin;
        $this->activa = $activa;
        $this->productos_ids = $productos_ids;
    }

    public function getId(): ?int { return $this->id; }
    public function getNombre(): string { return $this->nombre; }
    public function getDescripcion(): string { return $this->descripcion; }
    public function getTipo(): string { return $this->tipo; }
    public function getValor(): float { return $this->valor; }
    public function getCodigo(): string { return $this->codigo; }
    public function getFecha_inicio(): ?string { return $this->fecha_inicio; }
    public function getFecha_fin(): ?string { return $this->fecha_fin; }
    public function getActiva(): int { return $this->activa; }
    public function getProductos_ids(): array { return $this->productos_ids; }
}