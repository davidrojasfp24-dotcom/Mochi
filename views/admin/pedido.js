(() => {
    const API_URL = 'index.php?controller=pedido&action=api';

    const contenedor = document.getElementById('pedidos-contenedor') || document.getElementById('seccion-pedido');
    const tablaBody = document.getElementById('pedidos-tbody') || document.getElementById('pedidos');
    const alertaBox = document.getElementById('alerta-pedido');

    const ESTADOS_DISPONIBLES = [
        'pendiente',
        'preparando',
        'en_camino',
        'entregado',
        'cancelado'
    ];

    let pedidosCache = [];

    function mostrarMensaje(texto, tipo = 'exito') {
        const box = document.getElementById('alerta-pedido') || alertaBox;
        if (!box) {
            return;
        }
        box.textContent = texto;
        box.className = tipo === 'error' ? 'alerta-error' : 'alerta-exito';
        box.style.display = 'block';
    }

    function ocultarMensaje() {
        const box = document.getElementById('alerta-pedido') || alertaBox;
        if (!box) {
            return;
        }
        box.textContent = '';
        box.style.display = 'none';
    }

    function escapeHtml(valor) {
        return String(valor ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatearPrecio(valor) {
        const num = Number(valor ?? 0);
        return Number.isFinite(num) ? `${num.toFixed(2)} €` : '0.00 €';
    }

    function obtenerTextoUsuario(pedido) {
        const id = pedido.usuario_id ?? '';
        const nombre = pedido.usuario_nombre ?? pedido.nombre_usuario ?? pedido.usuario?.nombre ?? '';
        const email = pedido.usuario_email ?? pedido.email_usuario ?? pedido.usuario?.email ?? '';

        if (nombre && email) {
            return `#${id} - ${nombre} (${email})`;
        }
        if (nombre) {
            return `#${id} - ${nombre}`;
        }
        if (email) {
            return `#${id} - ${email}`;
        }
        return `#${id}`;
    }

    function coincideFiltroUsuario(pedido, terminoRaw) {
        const termino = String(terminoRaw ?? '').trim().toLowerCase();
        if (termino === '') {
            return true;
        }

        const campos = [
            pedido.usuario_id,
            pedido.usuario_nombre,
            pedido.nombre_usuario,
            pedido.usuario_email,
            pedido.email_usuario,
            pedido.usuario?.nombre,
            pedido.usuario?.email
        ];

        return campos.some((val) => val !== undefined && val !== null && String(val).toLowerCase().includes(termino));
    }

    function aplicarFiltro() {
        const inputActual = document.getElementById('filtro-usuario-pedido');
        const termino = inputActual ? inputActual.value : '';
        const filtrados = pedidosCache.filter((p) => coincideFiltroUsuario(p, termino));

        const bodyActual = document.getElementById('pedidos-tbody') || document.getElementById('pedidos') || tablaBody;
        const contActual = document.getElementById('pedidos-contenedor') || document.getElementById('seccion-pedido') || contenedor;

        if (bodyActual) {
            renderizarEnTablaExistente(filtrados, bodyActual);
        } else if (contActual) {
            renderizarEnContenedor(filtrados, contActual);
        }
    }

    function construirSelectEstado(pedido) {
        const estadoActual = String(pedido.estado ?? 'pendiente');
        const opciones = ESTADOS_DISPONIBLES.includes(estadoActual)
            ? ESTADOS_DISPONIBLES
            : [estadoActual, ...ESTADOS_DISPONIBLES];

        const optionsHtml = opciones
            .map((est) => {
                const selected = est === estadoActual ? ' selected' : '';
                return `<option value="${escapeHtml(est)}"${selected}>${escapeHtml(est)}</option>`;
            })
            .join('');

        return `
            <select class="select-estado-pedido" data-id="${escapeHtml(pedido.id)}" aria-label="Estado del pedido ${escapeHtml(pedido.id)}">
                ${optionsHtml}
            </select>
            <button type="button" class="btn-guardar-estado" data-id="${escapeHtml(pedido.id)}">Guardar estado</button>
        `;
    }

    function renderizarIngredientesHtml(ingredientes) {
        if (!Array.isArray(ingredientes) || ingredientes.length === 0) {
            return '<p class="sin-ingredientes">Sin ingredientes extra/modificaciones.</p>';
        }

        const itemsHtml = ingredientes
            .map((ing) => {
                const accion = ing.accion ? `${escapeHtml(ing.accion)}: ` : '';
                const nombre = escapeHtml(ing.nombre_ingrediente ?? `Ingrediente #${ing.ingrediente_id ?? ''}`);
                const extra = formatearPrecio(ing.precio_extra ?? 0);
                return `<li>${accion}<strong>${nombre}</strong> (+${escapeHtml(extra)})</li>`;
            })
            .join('');

        return `
            <div class="pedido-ingredientes">
                <strong>Ingredientes:</strong>
                <ul>${itemsHtml}</ul>
            </div>
        `;
    }

    function renderizarDetallesHtml(pedido) {
        const detalles = Array.isArray(pedido.detalles) ? pedido.detalles : [];

        if (detalles.length === 0) {
            return `
                <div class="pedido-detalle-box" id="detalle-pedido-${escapeHtml(pedido.id)}" style="display: none;">
                    <p>Este pedido no tiene productos registrados.</p>
                </div>
            `;
        }

        const filasHtml = detalles
            .map((det) => {
                const nombreProd = escapeHtml(det.nombre_producto ?? `Producto #${det.producto_id ?? ''}`);
                const cantidad = escapeHtml(det.cantidad ?? 1);
                const precioUnit = formatearPrecio(det.precio_unitario ?? 0);
                const subtotal = formatearPrecio(det.subtotal ?? 0);
                const ingredientesHtml = renderizarIngredientesHtml(det.ingredientes);

                return `
                    <div class="pedido-producto-item" style="border: 1px solid #ddd; padding: 10px; margin-bottom: 8px; border-radius: 6px;">
                        <div>
                            <strong>${nombreProd}</strong>
                            <span>— Cantidad: ${cantidad}</span>
                            <span>— Precio ud.: ${escapeHtml(precioUnit)}</span>
                            <span>— Subtotal: <strong>${escapeHtml(subtotal)}</strong></span>
                        </div>
                        ${ingredientesHtml}
                    </div>
                `;
            })
            .join('');

        return `
            <div class="pedido-detalle-box" id="detalle-pedido-${escapeHtml(pedido.id)}" style="display: none; margin: 10px 0 18px 0; padding: 12px; background: #fafafa; border-left: 3px solid #333;">
                <h4>Productos del pedido #${escapeHtml(pedido.id)}</h4>
                ${filasHtml}
            </div>
        `;
    }

    function renderizarEnContenedor(pedidos, targetContenedor = contenedor) {
        if (!targetContenedor) {
            return;
        }

        const tituloPrevio = targetContenedor.querySelector('h2');
        const alertaPrevio = targetContenedor.querySelector('#alerta-pedido');
        const filtroPrevio = targetContenedor.querySelector('.filtro-pedidos-usuario');
        targetContenedor.innerHTML = '';

        if (tituloPrevio) {
            targetContenedor.appendChild(tituloPrevio);
        }
        if (alertaPrevio) {
            targetContenedor.appendChild(alertaPrevio);
        } else if (!alertaBox) {
            const nuevaAlerta = document.createElement('div');
            nuevaAlerta.id = 'alerta-pedido';
            nuevaAlerta.style.display = 'none';
            targetContenedor.appendChild(nuevaAlerta);
        }
        if (filtroPrevio) {
            targetContenedor.appendChild(filtroPrevio);
        }

        if (!pedidos.length) {
            const vacio = document.createElement('p');
            vacio.textContent = 'No hay pedidos que coincidan con el filtro.';
            targetContenedor.appendChild(vacio);
            return;
        }

        const tabla = document.createElement('table');
        tabla.innerHTML = `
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
            <tbody id="pedidos-tbody"></tbody>
        `;

        const tbody = tabla.querySelector('#pedidos-tbody');
        const seccionDetalles = document.createElement('div');
        seccionDetalles.id = 'pedidos-detalles-panel';

        pedidos.forEach((pedido) => {
            const numDetalles = Array.isArray(pedido.detalles) ? pedido.detalles.length : 0;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${escapeHtml(pedido.id)}</td>
                <td>${escapeHtml(obtenerTextoUsuario(pedido))}</td>
                <td>${escapeHtml(pedido.fecha_pedido ?? '-')}</td>
                <td>${escapeHtml(formatearPrecio(pedido.subtotal))}</td>
                <td>${escapeHtml(formatearPrecio(pedido.descuento))}</td>
                <td><strong>${escapeHtml(formatearPrecio(pedido.total))}</strong></td>
                <td>${escapeHtml(`${pedido.metodo_pago ?? '-'} (${pedido.estado_pago ?? '-'})`)}</td>
                <td>${construirSelectEstado(pedido)}</td>
                <td>
                    <button type="button" class="btn-ver-productos" data-id="${escapeHtml(pedido.id)}">
                        Ver productos (${escapeHtml(numDetalles)})
                    </button>
                </td>
            `;

            tr.querySelector('.btn-guardar-estado')?.addEventListener('click', () => {
                const select = tr.querySelector('.select-estado-pedido');
                if (select) {
                    actualizarEstadoPedido(pedido.id, select.value);
                }
            });

            tr.querySelector('.btn-ver-productos')?.addEventListener('click', (ev) => {
                toggleDetallePedido(pedido.id, ev.currentTarget);
            });

            tbody.appendChild(tr);

            const wrapperDetalle = document.createElement('div');
            wrapperDetalle.innerHTML = renderizarDetallesHtml(pedido);
            seccionDetalles.appendChild(wrapperDetalle.firstElementChild);
        });

        targetContenedor.appendChild(tabla);
        targetContenedor.appendChild(seccionDetalles);
    }

    function renderizarEnTablaExistente(pedidos, targetBody = tablaBody) {
        if (!targetBody) {
            return;
        }

        targetBody.innerHTML = '';

        if (!pedidos.length) {
            targetBody.innerHTML = '<tr><td colspan="9">No hay pedidos que coincidan con el filtro.</td></tr>';
            return;
        }

        pedidos.forEach((pedido) => {
            const numDetalles = Array.isArray(pedido.detalles) ? pedido.detalles.length : 0;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${escapeHtml(pedido.id)}</td>
                <td>${escapeHtml(obtenerTextoUsuario(pedido))}</td>
                <td>${escapeHtml(pedido.fecha_pedido ?? '-')}</td>
                <td>${escapeHtml(formatearPrecio(pedido.subtotal))}</td>
                <td>${escapeHtml(formatearPrecio(pedido.descuento))}</td>
                <td><strong>${escapeHtml(formatearPrecio(pedido.total))}</strong></td>
                <td>${escapeHtml(`${pedido.metodo_pago ?? '-'} (${pedido.estado_pago ?? '-'})`)}</td>
                <td>${construirSelectEstado(pedido)}</td>
                <td>
                    <button type="button" class="btn-ver-productos" data-id="${escapeHtml(pedido.id)}">
                        Ver productos (${escapeHtml(numDetalles)})
                    </button>
                </td>
            `;

            tr.querySelector('.btn-guardar-estado')?.addEventListener('click', () => {
                const select = tr.querySelector('.select-estado-pedido');
                if (select) {
                    actualizarEstadoPedido(pedido.id, select.value);
                }
            });

            const trDetalle = document.createElement('tr');
            trDetalle.className = 'fila-detalle-pedido';
            trDetalle.style.display = 'none';
            trDetalle.innerHTML = `
                <td colspan="9">
                    ${renderizarDetallesHtml(pedido)}
                </td>
            `;
            const boxInterno = trDetalle.querySelector('.pedido-detalle-box');
            if (boxInterno) {
                boxInterno.style.display = 'block';
            }

            tr.querySelector('.btn-ver-productos')?.addEventListener('click', (ev) => {
                const visible = trDetalle.style.display !== 'none';
                trDetalle.style.display = visible ? 'none' : 'table-row';
                if (ev.currentTarget) {
                    ev.currentTarget.textContent = visible
                        ? `Ver productos (${numDetalles})`
                        : `Ocultar productos (${numDetalles})`;
                }
            });

            targetBody.appendChild(tr);
            targetBody.appendChild(trDetalle);
        });
    }

    function toggleDetallePedido(pedidoId, boton) {
        const box = document.getElementById(`detalle-pedido-${pedidoId}`);
        if (!box) {
            return;
        }

        const pedido = pedidosCache.find((p) => String(p.id) === String(pedidoId));
        const numDetalles = Array.isArray(pedido?.detalles) ? pedido.detalles.length : 0;
        const estaVisible = box.style.display !== 'none';

        box.style.display = estaVisible ? 'none' : 'block';
        if (boton) {
            boton.textContent = estaVisible
                ? `Ver productos (${numDetalles})`
                : `Ocultar productos (${numDetalles})`;
        }
    }

    function renderizarPedidos(pedidos) {
        pedidosCache = Array.isArray(pedidos) ? pedidos : [];
        aplicarFiltro();
    }

    async function cargarPedidos() {
        const bodyActual = document.getElementById('pedidos-tbody') || document.getElementById('pedidos') || tablaBody;
        const contActual = document.getElementById('pedidos-contenedor') || document.getElementById('seccion-pedido') || contenedor;

        if (!bodyActual && !contActual) {
            console.warn('No se encontró contenedor ni tabla de pedidos en el DOM.');
            return;
        }

        try {
            const resp = await fetch(API_URL, {
                method: 'GET',
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json();

            if (!resp.ok) {
                mostrarMensaje(data.error || 'No se pudieron cargar los pedidos.', 'error');
                return;
            }

            const lista = Array.isArray(data) ? data : (Array.isArray(data.pedidos) ? data.pedidos : []);
            renderizarPedidos(lista);
        } catch (err) {
            console.error('Error al cargar pedidos:', err);
            mostrarMensaje('Error de red al obtener los pedidos.', 'error');
        }
    }

    async function actualizarEstadoPedido(id, nuevoEstado) {
        if (!id || !nuevoEstado) {
            return;
        }
        ocultarMensaje();

        try {
            const resp = await fetch(API_URL, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    id: String(id),
                    estado: String(nuevoEstado)
                })
            });

            const data = await resp.json();

            if (!resp.ok) {
                mostrarMensaje(data.error || 'No se pudo actualizar el estado del pedido.', 'error');
                return;
            }

            mostrarMensaje(data.mensaje || 'Estado del pedido actualizado.', 'exito');
            await cargarPedidos();
        } catch (err) {
            console.error('Error al actualizar estado del pedido:', err);
            mostrarMensaje('Error de red al actualizar el estado del pedido.', 'error');
        }
    }

    document.addEventListener('input', (ev) => {
        if (ev.target && ev.target.id === 'filtro-usuario-pedido') {
            aplicarFiltro();
        }
    });

    document.addEventListener('click', (ev) => {
        const btn = ev.target && ev.target.closest ? ev.target.closest('#btn-limpiar-filtro-pedido') : null;
        if (!btn) {
            return;
        }
        const inputActual = document.getElementById('filtro-usuario-pedido');
        if (inputActual) {
            inputActual.value = '';
            inputActual.focus();
        }
        aplicarFiltro();
    });

    window.cargarPedidos = cargarPedidos;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', cargarPedidos);
    } else {
        cargarPedidos();
    }
})();