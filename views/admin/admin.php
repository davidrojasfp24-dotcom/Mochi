<head>
    <script src="views/admin/admin.js" defer></script>
    <script src="views/admin/producto.js" defer></script>
    <script src="views/admin/oferta.js" defer></script>
</head>

<h2>Productos</h2>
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

<hr>

<h2>Ofertas</h2>
<button id="btnAgregarOferta">Agregar Oferta</button>
<input type="hidden" id="editOfertaId" name="id">

<form id="formAgregarOferta" style="display: none;">
    <input type="hidden" id="editOfertaId" name="id">

    <input type="text" name="nombre" placeholder="Nombre de la oferta" required>
    <input type="text" name="descripcion" placeholder="Descripción">

    <select name="tipo">
        <option value="porcentaje">Porcentaje</option>
        <option value="fijo">Fijo</option>
    </select>

    <input type="number" step="0.01" min="0" name="valor" placeholder="Valor" required>
    <input type="text" name="codigo" placeholder="Código">
    <input type="text" name="producto_id" placeholder="Producto ID (ej. 97)">

    <input type="date" name="fecha_inicio">
    <input type="date" name="fecha_fin">

    <label>
        <input type="checkbox" name="activa" checked> Activa
    </label>

    <button type="submit">Guardar</button>
</form>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Descripción</th>
            <th>Tipo</th>
            <th>Valor</th>
            <th>Código</th>
            <th>Productos</th>
            <th>Fecha inicio</th>
            <th>Fecha fin</th>
            <th>Activa</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody id="ofertas"></tbody>
</table>