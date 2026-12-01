<?php

include_once("models/Producto.php");

class Mochi extends Producto
{
    public function __construct($id = null, $categoria_id = null, $nombre = null, $descripcion = null, $precio = null, $imagen = null, $activo = null)
    {
        parent::__construct($id, $categoria_id, $nombre, $descripcion, $precio, $imagen, $activo);

        if ($this->activo === null) {
            $this->activo = 0;
        }
    }
}