<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$usuarioLogueado = isset($_SESSION['usuario_id']);
$usuarioNombre = $_SESSION['usuario_nombre'] ?? '';
$usuarioRol = $_SESSION['usuario_rol'] ?? '';
$tituloPagina = $pageTitle ?? 'Mochi';

$rutaNav = 'views/nav/nav_casual.php';
if ($usuarioLogueado) {
    $rutaNav = ($usuarioRol === 'admin')
        ? 'views/nav/nav_admin.php'
        : 'views/nav/nav_logged.php';
}

$vistaPredeterminada = 'views/home/index.php';
$vistaActual = (!empty($view) && file_exists($view)) ? $view : $vistaPredeterminada;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="views/nav/nav_styles.css">
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem; line-height: 1.5; }
        table { border-collapse: collapse; width: 100%; max-width: 640px; }
        th, td { border: 1px solid #ccc; padding: 0.5rem 0.75rem; text-align: left; }
        th { background: #f4f4f4; }
        a { margin-right: 0.75rem; }
        form { display: flex; flex-direction: column; gap: 0.75rem; max-width: 320px; }
        label { display: flex; flex-direction: column; gap: 0.25rem; }
        input, select, button { padding: 0.4rem 0.5rem; font: inherit; }
    </style>
</head>

<body>
    <?php
    if (file_exists($rutaNav)) {
        include_once $rutaNav;
    } else {
        echo "<p>Barra de navegación no encontrada.</p>";
    }
    ?>

    <?php
    if (file_exists($vistaActual)) {
        include_once $vistaActual;
    } else {
        echo "<p>Vista no encontrada.</p>";
    }
    ?>
</body>

</html>