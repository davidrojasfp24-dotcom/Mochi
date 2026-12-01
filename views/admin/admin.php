<head>
    <script src="views/admin/admin.js" defer></script>
</head>
<button id="btnAgregarProducto">Agregar Producto</button>
<input type="hidden" id="editId" name="id">

<form id="formAgregarProducto" style="display: none; margin: 15px 0;">
    <input type="number" name="categoria_id" placeholder="Categoría ID" required>
    <input type="text" name="nombre" placeholder="Nombre" required>
    <input type="text" name="descripcion" placeholder="Descripción">
    <input type="number" step="0.01" name="precio" placeholder="Precio" required>
    <input type="text" name="imagen" placeholder="Imagen (ej. matcha.jpg)">
    <label>
        <input type="checkbox" name="activo" checked> Activo
    </label>
    <button type="submit">Guardar</button>
</form>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Categoria_id</th>
            <th>Nombre</th>
            <th>Descripcion</th>
            <th>Precio</th>
            <th>Imagen</th>
            <th>Activo</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody id="productos"></tbody>
</table>