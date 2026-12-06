<?php
$emailValor = htmlspecialchars($emailRecordado ?? '', ENT_QUOTES, 'UTF-8');
$tieneEmailRecordado = !empty($emailRecordado);
?>
<link rel="stylesheet" href="views/login/login.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

<section>
    <div>
        <div class="login-card">
            <div id="error-container">
                <?php if (!empty($error)): ?>
                    <div class="error-box" role="alert">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <form id="loginForm" action="index.php?controller=usuario&action=iniciarSesion" method="post">
                <label for="email">Email:</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= $emailValor ?>"
                    autocomplete="email"
                    required
                >

                <label for="contrasena">Contraseña:</label>
                <input
                    type="password"
                    id="contrasena"
                    name="contrasena"
                    autocomplete="current-password"
                    required
                >

                <div class="remember-container">
                    <input
                        type="checkbox"
                        id="recordar"
                        name="recordar"
                        <?= $tieneEmailRecordado ? 'checked' : '' ?>
                    >
                    <label for="recordar" class="remember-label">Recordar mi email</label>
                </div>

                <button type="submit">Iniciar Sesión</button>
            </form>
        </div>
    </div>
</section>

<script src="views/login/login.js"></script>