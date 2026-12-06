<?php

include_once("models/UsuarioDAO.php");
include_once("models/Usuario.php");

class usuarioController
{
    public function login()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $error = $_SESSION['login_error'] ?? null;
        unset($_SESSION['login_error']);

        $emailRecordado = $_COOKIE['recordar_email'] ?? '';

        $view = "views/login/login.php";
        include_once 'views/main.php';
    }

    public function signup()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $error = $_SESSION['register_error'] ?? null;
        unset($_SESSION['register_error']);

        $view = "views/login/signUp.php";
        include_once 'views/main.php';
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
        $recordar = isset($_POST['recordar']);

        if ($email === '' || $contrasena === '') {
            $_SESSION['login_error'] = 'Debes introducir tu email y contraseña.';
            header('Location: index.php?controller=usuario&action=login');
            exit;
        }

        $usuario = UsuarioDAO::autenticar($email, $contrasena);

        if ($usuario === null) {
            $_SESSION['login_error'] = 'Email o contraseña incorrectos.';
            header('Location: index.php?controller=usuario&action=login');
            exit;
        }

        if ($recordar) {
            setcookie('recordar_email', $email, [
                'expires' => time() + (60 * 60 * 24 * 30),
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        } else if (isset($_COOKIE['recordar_email'])) {
            setcookie('recordar_email', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }

        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $usuario->getId();
        $_SESSION['usuario_nombre'] = $usuario->getNombre();
        $_SESSION['usuario_email'] = $usuario->getEmail();
        $_SESSION['usuario_rol'] = $usuario->getRol();

        if ($usuario->getRol() === 'admin') {
            header('Location: index.php?controller=admin');
        } else {
            header('Location: index.php?controller=home&action=index');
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
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax'
                ]
            );
        }

        session_destroy();
        header('Location: index.php?controller=usuario&action=login');
        exit;
    }

    public function registrar()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=usuario&action=login');
            exit;
        }

        $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = $_POST['password'] ?? ($_POST['contrasena'] ?? '');
        $telefono = isset($_POST['telefono']) && trim($_POST['telefono']) !== '' ? trim($_POST['telefono']) : null;
        $direccion = isset($_POST['direccion']) && trim($_POST['direccion']) !== '' ? trim($_POST['direccion']) : null;
        $fecha_nacimiento = isset($_POST['fecha_nacimiento']) && trim($_POST['fecha_nacimiento']) !== ''
            ? trim($_POST['fecha_nacimiento'])
            : null;

        if ($nombre === '' || $email === '' || $password === '') {
            $_SESSION['login_error'] = 'Completa nombre, email y contraseña para registrarte.';
            header('Location: index.php?controller=usuario&action=login');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['login_error'] = 'El formato del email no es válido.';
            header('Location: index.php?controller=usuario&action=login');
            exit;
        }

        if (UsuarioDAO::getByEmail($email) !== null) {
            $_SESSION['login_error'] = 'Ya existe una cuenta registrada con ese email.';
            header('Location: index.php?controller=usuario&action=login');
            exit;
        }

        $usuario = new Usuario(
            null,
            $nombre,
            $email,
            $password,
            $telefono,
            $direccion,
            $fecha_nacimiento,
            'cliente'
        );

        UsuarioDAO::store($usuario);

        header('Location: index.php?controller=usuario&action=login');
        exit;
    }

    public function api(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $metodo = $_SERVER['REQUEST_METHOD'];

        if ($metodo === "GET") {
            if (isset($_GET['id'])) {
                if (!ctype_digit((string) $_GET['id'])) {
                    http_response_code(400);
                    echo json_encode(["error" => "ID no válido"]);
                    return;
                }

                $usuario = UsuarioDAO::getById((int) $_GET['id']);
                if ($usuario === null) {
                    http_response_code(404);
                    echo json_encode(["error" => "Usuario no encontrado"]);
                    return;
                }

                echo json_encode([
                    "id"               => $usuario->getId(),
                    "nombre"           => $usuario->getNombre(),
                    "email"            => $usuario->getEmail(),
                    "telefono"         => $usuario->getTelefono(),
                    "direccion"        => $usuario->getDireccion(),
                    "fecha_nacimiento" => $usuario->getFecha_nacimiento(),
                    "rol"              => $usuario->getRol(),
                ]);
                return;
            }

            $usuarios = UsuarioDAO::getAll();
            $resultado = [];

            if (is_array($usuarios)) {
                foreach ($usuarios as $u) {
                    $resultado[] = [
                        "id"               => $u->getId(),
                        "nombre"           => $u->getNombre(),
                        "email"            => $u->getEmail(),
                        "telefono"         => $u->getTelefono(),
                        "direccion"        => $u->getDireccion(),
                        "fecha_nacimiento" => $u->getFecha_nacimiento(),
                        "rol"              => $u->getRol(),
                    ];
                }
            }

            echo json_encode($resultado);
        } elseif ($metodo === "DELETE") {
            $datos = json_decode(file_get_contents('php://input'), true);
            if (!isset($datos['id']) || !ctype_digit((string) $datos['id'])) {
                http_response_code(400);
                echo json_encode(["error" => "ID no válido"]);
                return;
            }

            UsuarioDAO::destroy((int) $datos['id']);
            http_response_code(200);
            echo json_encode(["mensaje" => "Eliminado"]);
        } elseif ($metodo === "POST") {
            $datos = json_decode(file_get_contents('php://input'), true);

            if (!is_array($datos)) {
                http_response_code(400);
                echo json_encode(["error" => "JSON no válido"]);
                return;
            }

            $nombre           = isset($datos['nombre']) ? trim((string) $datos['nombre']) : '';
            $email            = isset($datos['email']) ? trim((string) $datos['email']) : '';
            $contrasena       = (string) ($datos['contrasena'] ?? $datos['password'] ?? '');
            $telefono         = isset($datos['telefono']) && trim((string) $datos['telefono']) !== '' ? trim((string) $datos['telefono']) : null;
            $direccion        = isset($datos['direccion']) && trim((string) $datos['direccion']) !== '' ? trim((string) $datos['direccion']) : null;
            $fecha_nacimiento = isset($datos['fecha_nacimiento']) && trim((string) $datos['fecha_nacimiento']) !== '' ? trim((string) $datos['fecha_nacimiento']) : null;
            $rol              = isset($datos['rol']) && trim((string) $datos['rol']) !== '' ? trim((string) $datos['rol']) : 'cliente';

            if ($nombre === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $contrasena === '') {
                http_response_code(400);
                echo json_encode(["error" => "Datos no válidos"]);
                return;
            }

            if (UsuarioDAO::getByEmail($email) !== null) {
                http_response_code(409);
                echo json_encode(["error" => "El email ya está registrado"]);
                return;
            }

            $usuario = new Usuario(
                null,
                $nombre,
                $email,
                $contrasena,
                $telefono,
                $direccion,
                $fecha_nacimiento,
                $rol
            );

            UsuarioDAO::store($usuario);
            http_response_code(201);
            echo json_encode(["mensaje" => "Creado"]);
        } elseif ($metodo === "PUT") {
            error_log("PUT usuario recibido");
            $raw = file_get_contents('php://input');
            error_log("PUT usuario raw: " . $raw);
            $datos = json_decode($raw, true);

            if (!is_array($datos)) {
                http_response_code(400);
                echo json_encode(["error" => "JSON no válido"]);
                return;
            }

            $id               = isset($datos['id']) ? trim((string) $datos['id']) : '';
            $nombre           = isset($datos['nombre']) ? trim((string) $datos['nombre']) : '';
            $email            = isset($datos['email']) ? trim((string) $datos['email']) : '';
            $contrasena       = (string) ($datos['contrasena'] ?? $datos['password'] ?? '');
            $telefono         = isset($datos['telefono']) && trim((string) $datos['telefono']) !== '' ? trim((string) $datos['telefono']) : null;
            $direccion        = isset($datos['direccion']) && trim((string) $datos['direccion']) !== '' ? trim((string) $datos['direccion']) : null;
            $fecha_nacimiento = isset($datos['fecha_nacimiento']) && trim((string) $datos['fecha_nacimiento']) !== '' ? trim((string) $datos['fecha_nacimiento']) : null;
            $rol              = isset($datos['rol']) && trim((string) $datos['rol']) !== '' ? trim((string) $datos['rol']) : 'cliente';

            if (
                $id === '' || !ctype_digit($id) ||
                $nombre === '' ||
                $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
            ) {
                http_response_code(400);
                echo json_encode(["error" => "Datos no válidos"]);
                return;
            }

            $usuario = new Usuario(
                (int) $id,
                $nombre,
                $email,
                $contrasena,
                $telefono,
                $direccion,
                $fecha_nacimiento,
                $rol
            );

            UsuarioDAO::update($usuario);
            error_log("PUT usuario actualizado ID " . $id);
            http_response_code(200);
            echo json_encode(["mensaje" => "Actualizado"]);
        } else {
            http_response_code(405);
            echo json_encode(["error" => "Método no permitido"]);
        }
    }
}