<h1>Ingredientes para el Producto</h1>

<table border="1" cellpadding="10">
    <tr>
        <th>ID</th>
        <th>Nombre</th>
        <th>Precio Extra</th>
        <th>Activo</th>
        <th>Acción</th>
    </tr>
    <?php if (empty($ingredientes)) { ?>
        <tr>
            <td colspan="5">No hay ingredientes disponibles.</td>
        </tr>
    <?php } ?>
    <?php foreach ($ingredientes as $ingrediente) { ?>
        <tr>
            <td><?= (int) $ingrediente->getId() ?></td>
            <td><?= htmlspecialchars($ingrediente->getNombre(), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= number_format((float) $ingrediente->getPrecioExtra(), 2, ',', '.') ?> €</td>
            <td><?= $ingrediente->getActivo() ? 'Sí' : 'No' ?></td>
            <td>
                <form action="?controller=producto&action=addIngrediente" method="POST" style="margin: 0;">
                    <input type="hidden" name="producto_id" value="<?= (int) $producto->getId() ?>">
                    <input type="hidden" name="ingrediente_id" value="<?= (int) $ingrediente->getId() ?>">
                    <label>Cantidad: <input type="number" name="cantidad" value="1" min="1" style="width: 50px;"></label>
                    <button type="submit" style="padding: 5px 10px; background: #28a745; color: white; border: none; cursor: pointer; border-radius: 3px;">Añadir</button>
                </form>
            </td>
        </tr>
    <?php } ?>