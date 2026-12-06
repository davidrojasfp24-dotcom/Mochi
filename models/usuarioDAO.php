<?php
include_once("config/dataBase.php");
include_once("models/Usuario.php");

class UsuarioDAO
{
    public static function getAll()
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("SELECT * FROM usuarios");
        $stmt->execute();
        $result = $stmt->get_result();

        $usuarios = [];
        while ($row = $result->fetch_assoc()) {
            $usuario = new Usuario(
                $row['id'],
                $row['nombre'],
                $row['email'],
                $row['password'],
                $row['telefono'],
                $row['direccion'],
                $row['fecha_nacimiento'],
                $row['rol'],
                $row['fecha_registro']
            );
            $usuarios[] = $usuario;
        }

        $stmt->close();
        $con->close();

        return $usuarios;
    }

    public static function getById($id)
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        $row = $result->fetch_assoc();
        $usuario = null;
        if ($row) {
            $usuario = new Usuario(
                $row['id'],
                $row['nombre'],
                $row['email'],
                $row['password'],
                $row['telefono'],
                $row['direccion'],
                $row['fecha_nacimiento'],
                $row['rol'],
                $row['fecha_registro']
            );
        }

        $stmt->close();
        $con->close();

        return $usuario;
    }

    public static function getByEmail($email)
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        $row = $result->fetch_assoc();
        $usuario = null;
        if ($row) {
            $usuario = new Usuario(
                $row['id'],
                $row['nombre'],
                $row['email'],
                $row['password'],
                $row['telefono'],
                $row['direccion'],
                $row['fecha_nacimiento'],
                $row['rol'],
                $row['fecha_registro']
            );
        }

        $stmt->close();
        $con->close();

        return $usuario;
    }

    public static function store($usuario)
    {
        $con = DataBase::connect();
        $stmt = $con->prepare(
            "INSERT INTO usuarios (nombre, email, password, telefono, direccion, fecha_nacimiento, rol) VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $nombre = $usuario->getNombre();
        $email = $usuario->getEmail();
        $password = password_hash($usuario->getPassword(), PASSWORD_DEFAULT);
        $telefono = $usuario->getTelefono();
        $direccion = $usuario->getDireccion();
        $fecha_nacimiento = $usuario->getFecha_nacimiento();
        $rol = $usuario->getRol() ?: 'cliente';

        $stmt->bind_param(
            "sssssss",
            $nombre,
            $email,
            $password,
            $telefono,
            $direccion,
            $fecha_nacimiento,
            $rol
        );
        $stmt->execute();

        $stmt->close();
        $con->close();
    }

    public static function update($usuario)
    {
        $con = DataBase::connect();

        if (!empty($usuario->getPassword())) {
            $stmt = $con->prepare(
                "UPDATE usuarios SET nombre = ?, email = ?, password = ?, telefono = ?, direccion = ?, fecha_nacimiento = ?, rol = ? WHERE id = ?"
            );

            $nombre = $usuario->getNombre();
            $email = $usuario->getEmail();
            $password = password_hash($usuario->getPassword(), PASSWORD_DEFAULT);
            $telefono = $usuario->getTelefono();
            $direccion = $usuario->getDireccion();
            $fecha_nacimiento = $usuario->getFecha_nacimiento();
            $rol = $usuario->getRol();
            $id = $usuario->getId();

            $stmt->bind_param(
                "sssssssi",
                $nombre,
                $email,
                $password,
                $telefono,
                $direccion,
                $fecha_nacimiento,
                $rol,
                $id
            );
        } else {
            $stmt = $con->prepare(
                "UPDATE usuarios SET nombre = ?, email = ?, telefono = ?, direccion = ?, fecha_nacimiento = ?, rol = ? WHERE id = ?"
            );

            $nombre = $usuario->getNombre();
            $email = $usuario->getEmail();
            $telefono = $usuario->getTelefono();
            $direccion = $usuario->getDireccion();
            $fecha_nacimiento = $usuario->getFecha_nacimiento();
            $rol = $usuario->getRol();
            $id = $usuario->getId();

            $stmt->bind_param(
                "ssssssi",
                $nombre,
                $email,
                $telefono,
                $direccion,
                $fecha_nacimiento,
                $rol,
                $id
            );
        }

        $stmt->execute();

        $stmt->close();
        $con->close();
    }

    public static function destroy($id)
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        $stmt->close();
        $con->close();
    }

    public static function autenticar($email, $passwordPlano)
    {
        $usuario = self::getByEmail($email);

        if ($usuario === null) {
            return null;
        }

        if (!password_verify($passwordPlano, $usuario->getPassword())) {
            return null;
        }

        return $usuario;
    }

    public function iniciarSesion()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=usuario&action=login');
            exit;
        }

        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $contrasena = $_POST['contrasena'] ?? '';

        if ($email === '' || $contrasena === '') {
            $_SESSION['login_error'] = 'Introduce tu email y contraseña.';
            header('Location: index.php?controller=usuario&action=login');
            exit;
        }

        $usuario = UsuarioDAO::autenticar($email, $contrasena);

        if ($usuario === null) {
            $_SESSION['login_error'] = 'Email o contraseña incorrectos.';
            header('Location: index.php?controller=usuario&action=login');
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $usuario->getId();
        $_SESSION['usuario_nombre'] = $usuario->getNombre();
        $_SESSION['usuario_rol'] = $usuario->getRol();

        if ($usuario->getRol() === 'admin') {
            header('Location: index.php?controller=admin');
        } else {
            header('Location: index.php');
        }
        exit;
    }

    public function cerrarSesion()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        header('Location: index.php?controller=usuario&action=login');
        exit;
    }
}