<h1>Detalle del producto</h1>
<p><a href="?controller=producto&action=index">Volver al listado</a></p>

<p><strong>Nombre:</strong> <?= htmlspecialchars($producto->getNombre(), ENT_QUOTES, 'UTF-8') ?></p>
<p><strong>Precio base:</strong> <span id="precio-base"><?= number_format((float) $producto->getPrecio(), 2, ',', '.') ?></span> €</p>

<!-- Formulario para personalizar ingredientes y añadir al pedido/carrito -->
<form action="?controller=pedido&action=addItem" method="POST">
    <input type="hidden" name="producto_id" value="<?= (int) $producto->getId() ?>">

    <h3>Personaliza tus ingredientes:</h3>
    <div style="border: 1px solid #ccc; padding: 10px; max-height: 200px; overflow-y: auto;">
        <?php foreach ($ingredientesDisponibles as $ing): ?>
            <div>
                <label>
                    <!-- Se marca si está en la receta base del producto -->
                    <input type="checkbox" name="ingredientes[]" value="<?= (int) $ing->getId() ?>"
                        data-precio="<?= (float) $ing->getPrecio_extra() ?>"
                        <?= in_array($ing->getId(), $ingredientesAsociados) ? 'checked' : '' ?>>
                    <?= htmlspecialchars($ing->getNombre(), ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($ing->getPrecio_extra() > 0): ?>
                        (+<?= number_format($ing->getPrecio_extra(), 2, ',', '.') ?> €)
                    <?php endif; ?>
                </label>
            </div>
        <?php endforeach; ?>
    </div>

    <br>
    <button type="submit">Añadir al pedido</button>
</form>