<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$item = $itemGuardado ?? ($_SESSION['ultimo_item_carrito'] ?? null);
$detalle = is_array($item['detalle'] ?? null) ? $item['detalle'] : [];
$ingredientes = is_array($item['ingredientes'] ?? null) ? $item['ingredientes'] : [];
$totalItems = is_array($_SESSION['carrito_items'] ?? null) ? count($_SESSION['carrito_items']) : 0;
?>

<div class="guardando-carrito">
    <h2>Producto guardado en el carrito</h2>

    <?php if (!empty($detalle)): ?>
        <p>
            <strong><?= htmlspecialchars((string) ($detalle['nombre_producto'] ?? 'Mochi'), ENT_QUOTES, 'UTF-8') ?></strong>
            — Cantidad: <?= (int) ($detalle['cantidad'] ?? 1) ?>
            — Subtotal: <?= number_format((float) ($detalle['subtotal'] ?? 0), 2, ',', '.') ?> €
        </p>

        <?php if (!empty($ingredientes)): ?>
            <ul>
                <?php foreach ($ingredientes as $ing): ?>
                    <li>
                        <?= htmlspecialchars((string) ($ing['nombre_ingrediente'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        (<?= htmlspecialchars((string) ($ing['accion'] ?? 'anadir'), ENT_QUOTES, 'UTF-8') ?>
                        <?php if ((float) ($ing['precio_extra'] ?? 0) > 0): ?>
                            · +<?= number_format((float) $ing['precio_extra'], 2, ',', '.') ?> €
                        <?php endif; ?>)
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>

    <p>Líneas en el carrito: <strong><?= $totalItems ?></strong></p>
    <p><a href="index.php?controller=carrito&action=ver">Ir al carrito ahora</a></p>
</div>

<meta http-equiv="refresh" content="1;url=index.php?controller=carrito&action=ver">