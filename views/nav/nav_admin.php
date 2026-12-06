<link rel="stylesheet" href="views/nav/nav_styles.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<header>
    <nav class="nav-principal">
        <div class="nav-logo">
            <a href="index.php?controller=home&action=i">
                <img src="views/nav/img/logo.png" alt="Logo M+">
            </a>
        </div>

        <div class="nav-menu">
            <a href="index.php?controller=home&action=index">Inicio</a>
            <span class="separador">•</span>
            <a href="index.php?controller=producto&action=index">Carta</a>
        </div>

        <div class="nav-acciones">
            <a href="index.php?controller=admin">Panel admin</a>

            <a href="index.php?controller=carrito&action=ver">
                <img src="views/nav/img/carrito.png" alt="carrito de compras">
            </a>

            <a href="index.php?controller=perfil&action=index">
                <img src="views/nav/img/usuario.png" alt="Icono de usuario">
            </a>
        </div>
    </nav>
</header>