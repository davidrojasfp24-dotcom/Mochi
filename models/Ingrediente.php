<?php

include_once("models/Producto.php");

class Ingrediente
{
    protected $id;
    protected $nombre;
    protected $precio_extra;
    protected $activo;

    public function __construct($id = null, $nombre = null, $precio_extra = null, $activo = 1)
    {
        $this->id = $id;
        $this->nombre = $nombre;
        $this->precio_extra = $precio_extra;
        $this->activo = $activo;
    }

    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
    }

    public function getNombre()
    {
        return $this->nombre;
    }

    public function setNombre($nombre)
    {
        $this->nombre = $nombre;
    }

    public function getPrecio_extra()
    {
        return $this->precio_extra;
    }

    public function setPrecio_extra($precio_extra)
    {
        $this->precio_extra = $precio_extra;
    }

    public function getActivo()
    {
        return $this->activo;
    }

    public function setActivo($activo)
    {
        $this->activo = $activo;
    }
}