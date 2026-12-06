<?php
/** @var array $items */
/** @var int $totalUnidades */
/** @var float $totalGeneral */
/** @var string|null $mensajeExito */
/** @var string|null $errorCarrito */

$items = is_array($items ?? null) ? $items : [];
$totalUnidades = (int) ($totalUnidades ?? 0);
$totalGeneral = (float) ($totalGeneral ?? 0.0);
$mensajeExito = $mensajeExito ?? ($_SESSION['carrito_exito'] ?? null);
$errorCarrito = $errorCarrito ?? ($_SESSION['carrito_error'] ?? null);
unset($_SESSION['carrito_exito'], $_SESSION['carrito_error']);
?>

<?php if (!empty($mensajeExito)): ?>
    <div class="alerta-exito"><?= htmlspecialchars((string) $mensajeExito, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if (!empty($errorCarrito)): ?>
    <div class="alerta-error"><?= htmlspecialchars((string) $errorCarrito, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="carrito-layout">
    <section class="carrito-items">
        <div class="carrito-cabecera">
            <h1>Cesta</h1>
            <span class="carrito-precio-col">Precio</span>
        </div>

        <?php if (empty($items)): ?>
            <div class="carrito-vacio">
                <p>Tu cesta está vacía.</p>
                <a href="index.php?controller=producto&action=index" class="btn-secundario">Ver mochis</a>
            </div>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <?php
                $idx = (int) ($item['index'] ?? 0);
                $detalle = is_array($item['detalle'] ?? null) ? $item['detalle'] : [];
                $ingredientes = is_array($item['ingredientes'] ?? null) ? $item['ingredientes'] : [];

                $nombreProducto = (string) ($detalle['nombre_producto'] ?? 'Mochi');
                $precioUnitario = (float) ($detalle['precio_unitario'] ?? 0);
                $cantidad = max(1, (int) ($detalle['cantidad'] ?? 1));
                $subtotal = (float) ($detalle['subtotal'] ?? ($precioUnitario * $cantidad));
                ?>
                <article class="carrito-fila">
                    <div class="carrito-img-box">🍡</div>

                    <div>
                        <h2 class="carrito-titulo"><?= htmlspecialchars($nombreProducto, ENT_QUOTES, 'UTF-8') ?></h2>
                        <div class="carrito-stock">
                            Disponible · Precio ud.: <?= number_format($precioUnitario, 2, ',', '.') ?> €
                        </div>

                        <?php if (!empty($ingredientes)): ?>
                            <ul class="carrito-ingredientes">
                                <?php foreach ($ingredientes as $ing): ?>
                                    <?php
                                    $nomIng = (string) ($ing['nombre_ingrediente'] ?? '');
                                    $extraIng = (float) ($ing['precio_extra'] ?? 0);
                                    $accionIng = (string) ($ing['accion'] ?? '');
                                    ?>
                                    <li>
                                        <?= htmlspecialchars($nomIng, ENT_QUOTES, 'UTF-8') ?>
                                        <?php if ($extraIng > 0): ?>
                                            (+<?= number_format($extraIng, 2, ',', '.') ?> €)
                                        <?php elseif ($accionIng !== ''): ?>
                                            (<?= htmlspecialchars($accionIng, ENT_QUOTES, 'UTF-8') ?>)
                                        <?php else: ?>
                                            (incluido)
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="carrito-ingredientes">Sin ingredientes personalizados</p>
                        <?php endif; ?>

                        <div class="carrito-controles">
                            <div class="qty-box">
                                <form action="index.php?controller=carrito&action=cambiarCantidad" method="POST" class="inline-form">
                                    <input type="hidden" name="index" value="<?= $idx ?>">
                                    <input type="hidden" name="delta" value="-1">
                                    <button type="submit" aria-label="Disminuir cantidad">
                                        <?= $cantidad === 1 ? '🗑️' : '−' ?>
                                    </button>
                                </form>

                                <span><?= $cantidad ?></span>

                                <form action="index.php?controller=carrito&action=cambiarCantidad" method="POST" class="inline-form">
                                    <input type="hidden" name="index" value="<?= $idx ?>">
                                    <input type="hidden" name="delta" value="1">
                                    <button type="submit" aria-label="Aumentar cantidad">+</button>
                                </form>
                            </div>

                            <form action="index.php?controller=carrito&action=eliminarItem" method="POST" class="inline-form">
                                <input type="hidden" name="index" value="<?= $idx ?>">
                                <button type="submit" class="btn-link">Eliminar</button>
                            </form>
                        </div>
                    </div>

                    <div class="carrito-subtotal">
                        <?= number_format($subtotal, 2, ',', '.') ?> €
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <aside class="carrito-resumen">
        <div class="resumen-card">
            <p class="resumen-subtotal">
                Subtotal (<?= $totalUnidades ?> <?= $totalUnidades === 1 ? 'producto' : 'productos' ?>):
                <strong><?= number_format($totalGeneral, 2, ',', '.') ?> €</strong>
            </p>

            <form action="index.php?controller=carrito&action=tramitar" method="POST">
                <button type="submit" class="btn-tramitar" <?= empty($items) ? 'disabled' : '' ?>>
                    Tramitar pedido
                </button>
            </form>

            <?php if (!empty($items)): ?>
                <form action="index.php?controller=carrito&action=vaciar" method="POST">
                    <button type="submit" class="btn-vaciar">Vaciar cesta</button>
                </form>
            <?php endif; ?>
        </div>
    </aside>
</div>