<?php
/**
 * @var Mochi[]|null $productos
 * @var array<int, array{precio_original: float, precio_final: float, oferta: ?array<string, mixed>}>|null $preciosOferta
 */
$productos = $productos ?? [];
$preciosOferta = $preciosOferta ?? [];
?>

<h1>Listado de Productos</h1>

<table border="1" cellpadding="10">
    <tr>
        <th>ID</th>
        <th>Imagen</th>
        <th>Categoría</th>
        <th>Nombre</th>
        <th>Descripción</th>
        <th>Precio</th>
        <th>Activo</th>
        <th>Acciones</th>
    </tr>
    <?php if (empty($productos)) { ?>
        <tr>
            <td colspan="8">No hay productos todavía.</td>
        </tr>
    <?php } ?>
    <?php foreach ($productos as $producto) { ?>
        <?php
            $idProducto = (int) $producto->getId();
            $precioBase = (float) $producto->getPrecio();
            $infoPrecio = $preciosOferta[$idProducto] ?? [
                'precio_original' => $precioBase,
                'precio_final' => $precioBase,
                'oferta' => null,
            ];
            $precioOriginal = (float) ($infoPrecio['precio_original'] ?? $precioBase);
            $precioFinal = (float) ($infoPrecio['precio_final'] ?? $precioBase);
            $oferta = $infoPrecio['oferta'] ?? null;
        ?>
        <tr>
            <td><?= $idProducto ?></td>
            <td><img src="img/<?= htmlspecialchars($producto->getImagen(), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($producto->getNombre(), ENT_QUOTES, 'UTF-8') ?>" width="100"></td>
            <td><?= (int) $producto->getCategoria_id() ?></td>
            <td><?= htmlspecialchars($producto->getNombre(), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($producto->getDescripcion(), ENT_QUOTES, 'UTF-8') ?></td>
            <td>
                <?php if (!empty($oferta)) { ?>
                    <span style="text-decoration: line-through; color: #777;">
                        <?= number_format($precioOriginal, 2, ',', '.') ?> €
                    </span><br>
                    <strong><?= number_format($precioFinal, 2, ',', '.') ?> €</strong><br>
                    <small>(<?= htmlspecialchars((string) $oferta['nombre'], ENT_QUOTES, 'UTF-8') ?>)</small>
                <?php } else { ?>
                    <?= number_format($precioFinal, 2, ',', '.') ?> €
                <?php } ?>
            </td>
            <td><?= $producto->getActivo() ? 'Sí' : 'No' ?></td>
            <td>
                <a href="?controller=producto&action=show&id=<?= $idProducto ?>">Ver</a>
            </td>
        </tr>
    <?php } ?>
</table>
