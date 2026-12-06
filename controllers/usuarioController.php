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
}