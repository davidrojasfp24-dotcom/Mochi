<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$usuarioLogueado = isset($_SESSION['usuario_id']);
$usuarioNombre = $_SESSION['usuario_nombre'] ?? '';
$usuarioRol = $_SESSION['usuario_rol'] ?? '';
$tituloPagina = $pageTitle ?? 'Daw2mvc';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem; line-height: 1.5; }
        nav { margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid #ddd; }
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
    <nav>
        <a href="index.php?controller=producto">Productos</a>
        <?php if ($usuarioRol === 'admin'): ?>
            <a href="index.php?controller=admin">Panel Admin</a>
        <?php endif; ?>

        <?php if ($usuarioLogueado): ?>
            <span>Hola, <?= htmlspecialchars($usuarioNombre, ENT_QUOTES, 'UTF-8') ?></span>
            <a href="index.php?controller=usuario&action=cerrarSesion">Cerrar sesión</a>
        <?php else: ?>
            <a href="index.php?controller=usuario&action=login">Iniciar sesión</a>
        <?php endif; ?>
    </nav>

    <?php
    if (!empty($view) && file_exists($view)) {
        include_once $view;
    } else {
        echo "<p>Vista no encontrada.</p>";
    }
    ?>
</body>

</html>
