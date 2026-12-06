<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$usuarioId = $_SESSION['usuario_id'] ?? null;
$usuarioRol = $_SESSION['usuario_rol'] ?? '';

if ($usuarioId === null) {
    header('Location: index.php?controller=log&action=login');
    exit;
}

if ($usuarioRol !== 'admin') {
    header('Location: index.php?controller=home&action=index');
    exit;
}
?>

<head>
    <script src="views/admin/admin.js" defer></script>
    <script src="views/admin/producto.js" defer></script>
    <script src="views/admin/oferta.js" defer></script>
    <script src="views/admin/usuario.js" defer></script>
    <script src="views/admin/ingrediente.js" defer></script>
    <script src="views/admin/pedido.js" defer></script>
</head>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <nav aria-label="Secciones de administración">
            <ul id="menu-lateral-admin">
                <li><button type="button" class="menu-admin-btn" data-target="ingrediente">Ingrediente</button></li>
                <li><button type="button" class="menu-admin-btn" data-target="oferta">Oferta</button></li>
                <li><button type="button" class="menu-admin-btn" data-target="pedido">Pedido</button></li>
                <li><button type="button" class="menu-admin-btn" data-target="producto">Producto</button></li>
                <li><button type="button" class="menu-admin-btn" data-target="usuario">Usuario</button></li>
            </ul>
        </nav>
    </aside>

    <main class="admin-contenido">
        <div id="seccion-ingrediente" class="seccion-admin" data-seccion="ingrediente" style="display: none;">
            <h2>Ingredientes</h2>
            <div id="alerta-ingrediente" style="display: none;"></div>
            <button type="button" id="btnAgregarIngrediente">Agregar Ingrediente</button>

            <form id="formAgregarIngrediente" style="display: none; margin: 15px 0;">
                <input type="hidden" id="editIngredienteId" name="id">
                <input type="text" name="nombre" placeholder="Nombre" required>
                <input type="number" step="0.01" min="0" name="precio" placeholder="Precio" required>
                <label>
                    <input type="checkbox" name="activo" checked> Activo
                </label>
                <button type="submit">Guardar</button>
                <button type="button" id="btnCancelarIngrediente" style="display: none;">Cancelar</button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Precio extra</th>
                        <th>Activo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="ingredientes"></tbody>
            </table>
        </div>

        <div id="seccion-oferta" class="seccion-admin" data-seccion="oferta" style="display: none;">
            <h2>Ofertas</h2>
            <button type="button" id="btnAgregarOferta">Agregar Oferta</button>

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
        </div>

        <div id="seccion-pedido" class="seccion-admin" data-seccion="pedido" style="display: none;">
            <h2>Pedidos</h2>
            <div id="alerta-pedido" style="display: none;"></div>

            <div class="filtro-pedidos-usuario" style="margin-bottom: 12px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <label for="filtro-usuario-pedido"><strong>Filtrar por usuario:</strong></label>
                <input
                    type="text"
                    id="filtro-usuario-pedido"
                    placeholder="ID usuario, nombre o email..."
                    aria-label="Filtrar pedidos por usuario">
                <button type="button" id="btn-limpiar-filtro-pedido">Limpiar</button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Fecha</th>
                        <th>Subtotal</th>
                        <th>Descuento</th>
                        <th>Total</th>
                        <th>Pago</th>
                        <th>Estado</th>
                        <th>Productos</th>
                    </tr>
                </thead>
                <tbody id="pedidos"></tbody>
            </table>
        </div>

        <div id="seccion-producto" class="seccion-admin" data-seccion="producto" style="display: block;">
            <h2>Productos</h2>
            <button type="button" id="btnAgregarProducto">Agregar Producto</button>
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
        </div>

        <div id="seccion-usuario" class="seccion-admin" data-seccion="usuario" style="display: none;">
            <h2>Usuarios</h2>
            <div id="alerta-usuario" style="display: none;"></div>
            <button type="button" id="btnAgregarUsuario">Agregar Usuario</button>

            <form id="formAgregarUsuario" style="display: none; margin: 15px 0;">
                <input type="hidden" id="editUsuarioId" name="id">
                <input type="text" name="nombre" placeholder="Nombre" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="contrasena" placeholder="Contraseña">
                <input type="text" name="telefono" placeholder="Teléfono">
                <input type="text" name="direccion" placeholder="Dirección">
                <input type="date" name="fecha_nacimiento" placeholder="Fecha de nacimiento">
                <select name="rol">
                    <option value="cliente">Cliente</option>
                    <option value="admin">Admin</option>
                </select>
                <button type="submit">Guardar</button>
                <button type="button" id="btnCancelarUsuario" style="display: none;">Cancelar</button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Teléfono</th>
                        <th>Dirección</th>
                        <th>Fecha nacimiento</th>
                        <th>Rol</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="usuarios"></tbody>
            </table>
        </div>
    </main>
</div>