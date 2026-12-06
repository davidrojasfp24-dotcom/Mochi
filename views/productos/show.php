<?php
/** @var Mochi|null $producto */
/** @var array $ingredientesDisponibles */
/** @var array $ingredientesAsociados */
/** @var array|null $infoPrecio */
/** @var string|null $errorPedido */
/** @var string|null $mensajePedido */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$ingredientesAsociados = is_array($ingredientesAsociados ?? null) ? $ingredientesAsociados : [];
$ingredientesDisponibles = is_array($ingredientesDisponibles ?? null) ? $ingredientesDisponibles : [];

$errorPedido = $errorPedido ?? ($_SESSION['pedido_error'] ?? null);
$mensajePedido = $mensajePedido ?? ($_SESSION['pedido_mensaje'] ?? null);
unset($_SESSION['pedido_error'], $_SESSION['pedido_mensaje']);

$idsAsociados = array_map('intval', $ingredientesAsociados);

$precioBaseOriginal = (float) ($producto?->getPrecio() ?? 0);
$precioOriginal = isset($infoPrecio['precio_original']) ? (float) $infoPrecio['precio_original'] : $precioBaseOriginal;
$precioFinal = isset($infoPrecio['precio_final']) ? (float) $infoPrecio['precio_final'] : $precioBaseOriginal;
$ofertaActiva = !empty($infoPrecio['oferta']) && is_array($infoPrecio['oferta']) ? $infoPrecio['oferta'] : null;
?>

<h1>Detalle del producto</h1>
<p><a href="index.php?controller=producto&action=index">Volver al listado</a></p>

<?php if (!empty($errorPedido)): ?>
    <p style="color: #f87171;"><strong><?= htmlspecialchars((string) $errorPedido, ENT_QUOTES, 'UTF-8') ?></strong></p>
<?php endif; ?>

<?php if (!empty($mensajePedido)): ?>
    <p style="color: #4ade80;"><strong><?= htmlspecialchars((string) $mensajePedido, ENT_QUOTES, 'UTF-8') ?></strong></p>
<?php endif; ?>

<p><strong>Nombre:</strong> <?= htmlspecialchars((string) ($producto?->getNombre() ?? ''), ENT_QUOTES, 'UTF-8') ?></p>

<?php if ($ofertaActiva !== null): ?>
    <p>
        <strong>Precio:</strong>
        <span style="text-decoration: line-through; color: #777;">
            <?= number_format($precioOriginal, 2, ',', '.') ?> €
        </span>
        <strong id="precio-base" data-precio-base="<?= $precioFinal ?>">
            <?= number_format($precioFinal, 2, ',', '.') ?>
        </strong> €
        <br>
        <small>
            Oferta activa: <strong><?= htmlspecialchars((string) ($ofertaActiva['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
            <?php if (!empty($ofertaActiva['codigo'])): ?>
                (Código: <?= htmlspecialchars((string) $ofertaActiva['codigo'], ENT_QUOTES, 'UTF-8') ?>)
            <?php endif; ?>
        </small>
    </p>
<?php else: ?>
    <p>
        <strong>Precio base:</strong>
        <span id="precio-base" data-precio-base="<?= $precioFinal ?>">
            <?= number_format($precioFinal, 2, ',', '.') ?>
        </span> €
    </p>
<?php endif; ?>

<form action="index.php?controller=carrito&action=add" method="POST">
    <input type="hidden" name="producto_id" value="<?= (int) ($producto?->getId() ?? 0) ?>">

    <h3>Personaliza tus ingredientes (mín. 1, máx. 10):</h3>
    <div style="border: 1px solid #ccc; padding: 10px; max-height: 200px; overflow-y: auto;">
        <?php foreach ($ingredientesDisponibles as $ing): ?>
            <?php
            $ingId = (int) $ing->getId();
            $ingExtra = (float) $ing->getPrecio_extra();
            $marcado = in_array($ingId, $idsAsociados, true);
            ?>
            <div>
                <label>
                    <input
                        type="checkbox"
                        name="ingredientes[]"
                        value="<?= $ingId ?>"
                        data-precio="<?= $ingExtra ?>"
                        <?= $marcado ? 'checked' : '' ?>
                    >
                    <?= htmlspecialchars((string) $ing->getNombre(), ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($ingExtra > 0): ?>
                        (+<?= number_format($ingExtra, 2, ',', '.') ?> €)
                    <?php endif; ?>
                </label>
            </div>
        <?php endforeach; ?>
    </div>

    <br>
    <button type="submit">Añadir al pedido</button>
</form>