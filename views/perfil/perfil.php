<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once("config/dataBase.php");
include_once("models/UsuarioDAO.php");
include_once("models/PedidoDAO.php");

$usuarioId = $_SESSION['usuario_id'] ?? ($_SESSION['id_usuario'] ?? null);

if ($usuarioId === null || !is_numeric($usuarioId)) {
    header('Location: index.php?controller=usuario&action=login');
    exit;
}

$usuarioIdInt = (int) $usuarioId;
$mensajeExito = '';
$mensajeError = '';

function e(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

function fmtPrecio($valor): string
{
    return number_format((float) ($valor ?? 0), 2, '.', '') . ' €';
}

$usuario = $usuario ?? UsuarioDAO::getById($usuarioIdInt);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_perfil']) && $_POST['accion_perfil'] === 'actualizar_datos') {
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $telefono = trim((string) ($_POST['telefono'] ?? ''));
    $direccion = trim((string) ($_POST['direccion'] ?? ''));
    $fechaNacimiento = trim((string) ($_POST['fecha_nacimiento'] ?? ''));
    $contrasenaNueva = (string) ($_POST['contrasena'] ?? '');

    if ($nombre === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensajeError = 'El nombre y un correo electrónico válido son obligatorios.';
    } elseif ($usuario === null) {
        $mensajeError = 'No se encontró la cuenta del usuario.';
    } else {
        $con = DataBase::connect();
        if (!($con instanceof mysqli)) {
            $mensajeError = 'Error de conexión con la base de datos.';
        } else {
            // Comprobar que el email no pertenezca a otro usuario
            $stmtCheck = $con->prepare("SELECT id FROM usuarios WHERE email = ? AND id <> ? LIMIT 1");
            if ($stmtCheck) {
                $stmtCheck->bind_param("si", $email, $usuarioIdInt);
                $stmtCheck->execute();
                $resCheck = $stmtCheck->get_result();
                $duplicado = $resCheck && $resCheck->fetch_assoc();
                $stmtCheck->close();
            } else {
                $duplicado = false;
            }

            if ($duplicado) {
                $mensajeError = 'Ese correo electrónico ya está en uso por otra cuenta.';
            } else {
                $telefonoVal = $telefono !== '' ? $telefono : null;
                $direccionVal = $direccion !== '' ? $direccion : null;
                $fechaVal = $fechaNacimiento !== '' ? $fechaNacimiento : null;

                // Nunca se actualiza el rol desde el perfil
                if ($contrasenaNueva !== '') {
                    $hash = password_hash($contrasenaNueva, PASSWORD_DEFAULT);
                    $stmt = $con->prepare(
                        "UPDATE usuarios
                         SET nombre = ?, email = ?, contrasena = ?, telefono = ?, direccion = ?, fecha_nacimiento = ?
                         WHERE id = ?"
                    );
                    if ($stmt) {
                        $stmt->bind_param(
                            "ssssssi",
                            $nombre,
                            $email,
                            $hash,
                            $telefonoVal,
                            $direccionVal,
                            $fechaVal,
                            $usuarioIdInt
                        );
                    }
                } else {
                    $stmt = $con->prepare(
                        "UPDATE usuarios
                         SET nombre = ?, email = ?, telefono = ?, direccion = ?, fecha_nacimiento = ?
                         WHERE id = ?"
                    );
                    if ($stmt) {
                        $stmt->bind_param(
                            "sssssi",
                            $nombre,
                            $email,
                            $telefonoVal,
                            $direccionVal,
                            $fechaVal,
                            $usuarioIdInt
                        );
                    }
                }

                if ($stmt && $stmt->execute()) {
                    $stmt->close();
                    $mensajeExito = 'Datos del perfil actualizados correctamente.';
                    $usuario = UsuarioDAO::getById($usuarioIdInt);
                } else {
                    if ($stmt) {
                        $stmt->close();
                    }
                    $mensajeError = 'No se pudieron guardar los cambios del perfil.';
                }
            }

            $con->close();
        }
    }
}

$pedidos = $pedidos ?? PedidoDAO::getByUsuarioId($usuarioIdInt, true);
?>

<section class="perfil-container">
    <h2>Mi perfil</h2>

    <?php if ($mensajeExito !== ''): ?>
        <div class="alerta-exito" style="padding: 10px; margin-bottom: 12px; border: 1px solid #2e7d32; background: #edf7ed; color: #1b5e20; border-radius: 4px;">
            <?= e($mensajeExito) ?>
        </div>
    <?php endif; ?>

    <?php if ($mensajeError !== ''): ?>
        <div class="alerta-error" style="padding: 10px; margin-bottom: 12px; border: 1px solid #c62828; background: #fdecea; color: #b71c1c; border-radius: 4px;">
            <?= e($mensajeError) ?>
        </div>
    <?php endif; ?>

    <?php if ($usuario !== null): ?>
        <form method="POST" action="" class="form-perfil" style="display: grid; gap: 10px; max-width: 480px;">
            <input type="hidden" name="accion_perfil" value="actualizar_datos">

            <label>
                <strong>Nombre:</strong><br>
                <input type="text" name="nombre" value="<?= e($usuario->getNombre()) ?>" required style="width: 100%; padding: 6px;">
            </label>

            <label>
                <strong>Email:</strong><br>
                <input type="email" name="email" value="<?= e($usuario->getEmail()) ?>" required style="width: 100%; padding: 6px;">
            </label>

            <label>
                <strong>Teléfono:</strong><br>
                <input type="text" name="telefono" value="<?= e($usuario->getTelefono() ?? '') ?>" style="width: 100%; padding: 6px;">
            </label>

            <label>
                <strong>Dirección:</strong><br>
                <input type="text" name="direccion" value="<?= e($usuario->getDireccion() ?? '') ?>" style="width: 100%; padding: 6px;">
            </label>

            <label>
                <strong>Fecha de nacimiento:</strong><br>
                <input type="date" name="fecha_nacimiento" value="<?= e($usuario->getFecha_nacimiento() ?? '') ?>" style="width: 100%; padding: 6px;">
            </label>

            <label>
                <strong>Nueva contraseña (opcional):</strong><br>
                <input type="password" name="contrasena" placeholder="Déjalo vacío para mantener la actual" style="width: 100%; padding: 6px;">
            </label>

            <div>
                <button type="submit" style="padding: 8px 16px; cursor: pointer;">Guardar cambios</button>
            </div>
        </form>

        <div class="perfil-cerrar-sesion" style="margin: 12px 0 18px 0;">
            <a href="index.php?controller=usuario&action=cerrarSesion" class="btn-cerrar-sesion">Cerrar sesión</a>
        </div>
    <?php else: ?>
        <p>No se pudieron cargar los datos de tu cuenta.</p>
    <?php endif; ?>

    <hr style="margin: 24px 0;">

    <h3>Mis pedidos</h3>

    <?php if (empty($pedidos)): ?>
        <p>Todavía no has realizado ningún pedido.</p>
    <?php else: ?>
        <?php foreach ($pedidos as $pedido): ?>
            <?php
            $detalles = method_exists($pedido, 'getDetalles') ? $pedido->getDetalles() : [];
            ?>
            <details class="pedido-desplegable" style="border: 1px solid #ccc; padding: 12px 14px; margin-bottom: 14px; border-radius: 6px;">
                <summary style="cursor: pointer; font-weight: bold; list-style: revert;">
                    Pedido #<?= e((string) $pedido->getId()) ?>
                    — Estado: <?= e($pedido->getEstado()) ?>
                    — Fecha: <?= e($pedido->getFecha_pedido() ?: '-') ?>
                    — Total: <?= fmtPrecio($pedido->getTotal()) ?>
                </summary>

                <div class="pedido-contenido" style="margin-top: 12px; padding-top: 10px; border-top: 1px solid #eee;">
                    <p>
                        <strong>Pago:</strong> <?= e($pedido->getMetodo_pago()) ?> (<?= e($pedido->getEstado_pago()) ?>) |
                        <strong>Subtotal:</strong> <?= fmtPrecio($pedido->getSubtotal()) ?> |
                        <strong>Descuento:</strong> <?= fmtPrecio($pedido->getDescuento()) ?> |
                        <strong>Total:</strong> <strong><?= fmtPrecio($pedido->getTotal()) ?></strong>
                    </p>

                    <h5>Productos del pedido</h5>

                    <?php if (empty($detalles)): ?>
                        <p>Este pedido no tiene productos registrados.</p>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($detalles as $detalle): ?>
                                <?php
                                $ingredientes = method_exists($detalle, 'getIngredientes') ? $detalle->getIngredientes() : [];
                                ?>
                                <li style="margin-bottom: 10px;">
                                    <div>
                                        <strong><?= e($detalle->getNombre_producto()) ?></strong>
                                        (Producto #<?= e((string) $detalle->getProducto_id()) ?>)
                                        — Cantidad: <strong><?= e((string) $detalle->getCantidad()) ?></strong>
                                        — Precio ud.: <?= fmtPrecio($detalle->getPrecio_unitario()) ?>
                                        — Subtotal: <strong><?= fmtPrecio($detalle->getSubtotal()) ?></strong>
                                    </div>

                                    <?php if (!empty($ingredientes)): ?>
                                        <div style="margin-top: 4px; margin-left: 16px;">
                                            <small><strong>Ingredientes:</strong></small>
                                            <ul style="margin-top: 2px;">
                                                <?php foreach ($ingredientes as $ing): ?>
                                                    <li>
                                                        <?= e($ing->getAccion()) ?>:
                                                        <strong><?= e($ing->getNombre_ingrediente()) ?></strong>
                                                        (+<?= fmtPrecio($ing->getPrecio_extra()) ?>)
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</section>