<?php

include_once("models/UsuarioDAO.php");
include_once("models/Usuario.php");

class logController
{
    private function asegurarSesion()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function index()
    {
        $this->login();
    }

    public function login()
    {
        $this->asegurarSesion();

        if (isset($_SESSION['usuario_id'])) {
            header('Location: index.php?controller=home');
            exit;
        }

        $error = $_SESSION['login_error'] ?? null;
        unset($_SESSION['login_error']);

        $emailRecordado = $_COOKIE['recordar_email'] ?? '';

        $view = "views/login/login.php";
        include_once 'views/main.php';
    }

    public function iniciarSesion()
    {
        $this->asegurarSesion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=log&action=login');
            exit;
        }

        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $contrasena = $_POST['contrasena'] ?? '';
        $recordar = isset($_POST['recordar']);

        if ($email === '' || $contrasena === '') {
            $_SESSION['login_error'] = 'Debes introducir tu email y contraseña.';
            header('Location: index.php?controller=log&action=login');
            exit;
        }

        $usuario = UsuarioDAO::autenticar($email, $contrasena);

        if ($usuario === null) {
            $_SESSION['login_error'] = 'Email o contraseña incorrectos.';
            header('Location: index.php?controller=log&action=login');
            exit;
        }

        if ($recordar) {
            setcookie('recordar_email', $email, [
                'expires' => time() + (60 * 60 * 24 * 30),
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        } elseif (isset($_COOKIE['recordar_email'])) {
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

        header('Location: index.php?controller=home');
        exit;
    }

    public function cerrarSesion()
    {
        $this->asegurarSesion();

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
        header('Location: index.php?controller=log&action=login');
        exit;
    }

    public function signUp()
    {
        $this->asegurarSesion();

        if (isset($_SESSION['usuario_id'])) {
            header('Location: index.php?controller=home&action=ver_home');
            exit;
        }

        $error = $_SESSION['registro_error'] ?? null;
        unset($_SESSION['registro_error']);

        $view = "views/login/signUp.php";
        include_once 'views/main.php';
    }

    public function registrar()
    {
        $this->asegurarSesion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=log&action=registro');
            exit;
        }

        $nombre = isset($_POST['nombre']) ? trim((string) $_POST['nombre']) : '';
        $email = isset($_POST['email']) ? trim((string) $_POST['email']) : '';
        $contrasena = (string) ($_POST['contrasena'] ?? '');
        $telefono = isset($_POST['telefono']) ? trim((string) $_POST['telefono']) : '';
        $direccion = isset($_POST['direccion']) ? trim((string) $_POST['direccion']) : '';
        $fechaNacimiento = isset($_POST['fecha_nacimiento']) ? trim((string) $_POST['fecha_nacimiento']) : '';

        if ($nombre === '' || $email === '' || $contrasena === '') {
            $_SESSION['registro_error'] = 'Debes completar nombre, email y contraseña.';
            header('Location: index.php?controller=log&action=registro');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['registro_error'] = 'Introduce un correo electrónico válido.';
            header('Location: index.php?controller=log&action=registro');
            exit;
        }

        if (UsuarioDAO::getByEmail($email) !== null) {
            $_SESSION['registro_error'] = 'Ya existe una cuenta registrada con ese email.';
            header('Location: index.php?controller=log&action=registro');
            exit;
        }

        $hash = password_hash($contrasena, PASSWORD_DEFAULT);

        $nuevoUsuario = new Usuario(
            null,
            $nombre,
            $email,
            $hash,
            $telefono !== '' ? $telefono : null,
            $direccion !== '' ? $direccion : null,
            $fechaNacimiento !== '' ? $fechaNacimiento : null,
            'cliente'
        );

        $creado = UsuarioDAO::store($nuevoUsuario);
        if (!$creado) {
            $_SESSION['registro_error'] = 'No se pudo completar el registro.';
            header('Location: index.php?controller=log&action=registro');
            exit;
        }

        $usuarioGuardado = UsuarioDAO::getByEmail($email) ?? $nuevoUsuario;

        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $usuarioGuardado->getId();
        $_SESSION['usuario_nombre'] = $usuarioGuardado->getNombre();
        $_SESSION['usuario_email'] = $usuarioGuardado->getEmail();
        $_SESSION['usuario_rol'] = $usuarioGuardado->getRol() ?: 'cliente';

        header('Location: index.php?controller=home&action=ver_home');
        exit;
    }
}
