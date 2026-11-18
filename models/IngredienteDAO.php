<?php
include_once("config/dataBase.php");
include_once("models/Ingrediente.php");

class IngredienteDAO
{
    public static function getAll()
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("SELECT * FROM ingredientes");
        $stmt->execute();
        $result = $stmt->get_result();

        $ingredientes = [];
        while ($row = $result->fetch_assoc()) {
            // Creamos el objeto manualmente para que asigne bien las propiedades protegidas
            $ingrediente = new Ingrediente(
                $row['id'], 
                $row['nombre'], 
                $row['precio_extra'], 
                $row['activo']
            );
            $ingredientes[] = $ingrediente;
        }

        $stmt->close();
        $con->close();

        return $ingredientes;
    }

    public static function getById($id)
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("SELECT * FROM ingredientes WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        $ingrediente = $result->fetch_object("Ingrediente");

        $stmt->close();
        $con->close();

        return $ingrediente ?: null;
    }

    public static function store($ingrediente)
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("INSERT INTO ingredientes (nombre, precio_extra, activo) VALUES (?, ?, ?)");

        $nombre = $ingrediente->getNombre();
        $precio_extra = $ingrediente->getPrecio_extra();
        $activo = $ingrediente->getActivo() !== null ? $ingrediente->getActivo() : 1;

        // Tipos: s (string), d (double), i (int) -> "sdi"
        $stmt->bind_param("sdi", $nombre, $precio_extra, $activo);
        $stmt->execute();
        
        $stmt->close();
        $con->close();
    }

    public static function update($ingrediente)
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("UPDATE ingredientes SET nombre = ?, precio_extra = ?, activo = ? WHERE id = ?");

        $nombre = $ingrediente->getNombre();
        $precio_extra = $ingrediente->getPrecio_extra();
        $activo = $ingrediente->getActivo();
        $id = $ingrediente->getId();

        // Tipos: s (string), d (double), i (int), i (int) -> "sdii"
        $stmt->bind_param("sdii", $nombre, $precio_extra, $activo, $id);
        $stmt->execute();

        $stmt->close();
        $con->close();
    }

    public static function destroy($id)
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("DELETE FROM ingredientes WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        $stmt->close();
        $con->close();
    }
}