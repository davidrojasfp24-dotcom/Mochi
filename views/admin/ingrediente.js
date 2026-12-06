(() => {
    const API_URL = 'index.php?controller=ingrediente&action=api';

    const tablaBody = document.getElementById('ingredientes') || document.getElementById('ingredientes-tbody');
    const formIngrediente = document.getElementById('formAgregarIngrediente') || document.getElementById('form-ingrediente');
    const btnAgregar = document.getElementById('btnAgregarIngrediente');
    const btnCancelar = document.getElementById('btnCancelarIngrediente') || document.getElementById('btn-cancelar-ingrediente');
    const alertaBox = document.getElementById('alerta-ingrediente');

    const inputId = document.getElementById('editIngredienteId') || document.getElementById('ingrediente-id');
    const inputNombre = formIngrediente?.elements?.namedItem('nombre') || document.getElementById('ingrediente-nombre');
    const inputPrecio = formIngrediente?.elements?.namedItem('precio_extra')
        || formIngrediente?.elements?.namedItem('precio')
        || document.getElementById('ingrediente-precio');
    const inputActivo = formIngrediente?.elements?.namedItem('activo') || document.getElementById('ingrediente-activo');

    function mostrarMensaje(texto, tipo = 'exito') {
        if (!alertaBox) return;
        alertaBox.textContent = texto;
        alertaBox.className = tipo === 'error' ? 'alerta-error' : 'alerta-exito';
        alertaBox.style.display = 'block';
    }

    function ocultarMensaje() {
        if (!alertaBox) return;
        alertaBox.textContent = '';
        alertaBox.style.display = 'none';
    }

    function escapeHtml(valor) {
        return String(valor ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function parseNumero(valor) {
        const limpio = String(valor ?? '').replace(',', '.').trim();
        const num = Number(limpio);
        return Number.isFinite(num) ? num : 0;
    }

    function resetFormulario(ocultar = false) {
        if (!formIngrediente) return;
        formIngrediente.reset();
        if (inputId) inputId.value = '';
        if (inputActivo) {
            if (inputActivo.type === 'checkbox') {
                inputActivo.checked = true;
            } else {
                inputActivo.value = '1';
            }
        }
        if (btnCancelar) btnCancelar.style.display = 'none';
        if (ocultar) formIngrediente.style.display = 'none';
    }

    function renderizarTabla(ingredientes) {
        if (!tablaBody) return;
        tablaBody.innerHTML = '';

        if (!ingredientes.length) {
            tablaBody.innerHTML = '<tr><td colspan="5">No hay ingredientes registrados.</td></tr>';
            return;
        }

        ingredientes.forEach((ing) => {
            const precioNum = parseNumero(ing.precio_extra ?? ing.precio ?? 0);
            const activoNum = Number(ing.activo ?? 1);
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${escapeHtml(ing.id)}</td>
                <td>${escapeHtml(ing.nombre)}</td>
                <td>${escapeHtml(precioNum.toFixed(2))} €</td>
                <td>${activoNum ? 'Sí' : 'No'}</td>
                <td>
                    <button type="button" class="btn-editar">Editar</button>
                    <button type="button" class="btn-eliminar">Eliminar</button>
                </td>
            `;

            tr.querySelector('.btn-editar')?.addEventListener('click', () => prepararEdicion(ing));
            tr.querySelector('.btn-eliminar')?.addEventListener('click', () => eliminarIngrediente(ing.id));

            tablaBody.appendChild(tr);
        });
    }

    function prepararEdicion(ing) {
        ocultarMensaje();
        if (formIngrediente) formIngrediente.style.display = 'block';
        if (inputId) inputId.value = ing.id ?? '';
        if (inputNombre) inputNombre.value = ing.nombre ?? '';
        if (inputPrecio) inputPrecio.value = parseNumero(ing.precio_extra ?? ing.precio ?? 0);

        if (inputActivo) {
            const estaActivo = Boolean(Number(ing.activo ?? 1));
            if (inputActivo.type === 'checkbox') {
                inputActivo.checked = estaActivo;
            } else {
                inputActivo.value = estaActivo ? '1' : '0';
            }
        }

        if (btnCancelar) btnCancelar.style.display = 'inline-block';
    }

    async function cargarIngredientes() {
        if (!tablaBody) {
            console.warn('No se encontró el tbody de ingredientes en el DOM.');
            return;
        }

        try {
            const resp = await fetch(API_URL, {
                method: 'GET',
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json();

            if (!resp.ok) {
                mostrarMensaje(data.error || 'No se pudieron cargar los ingredientes.', 'error');
                return;
            }

            const lista = Array.isArray(data) ? data : (Array.isArray(data.ingredientes) ? data.ingredientes : []);
            renderizarTabla(lista);
        } catch (err) {
            console.error('Error al cargar ingredientes:', err);
            mostrarMensaje('Error de red al obtener los ingredientes.', 'error');
        }
    }

    async function guardarIngrediente(evento) {
        evento.preventDefault();
        ocultarMensaje();

        const id = inputId ? String(inputId.value).trim() : '';
        const esEdicion = id !== '';

        let activoValor = 1;
        if (inputActivo) {
            activoValor = inputActivo.type === 'checkbox'
                ? (inputActivo.checked ? 1 : 0)
                : Number(inputActivo.value);
        }

        const payload = {
            nombre: inputNombre ? String(inputNombre.value).trim() : '',
            precio_extra: inputPrecio ? parseNumero(inputPrecio.value) : 0,
            activo: activoValor
        };

        if (esEdicion) payload.id = id;

        try {
            const resp = await fetch(API_URL, {
                method: esEdicion ? 'PUT' : 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const data = await resp.json();

            if (!resp.ok) {
                mostrarMensaje(data.error || 'No se pudo guardar el ingrediente.', 'error');
                return;
            }

            mostrarMensaje(data.mensaje || (esEdicion ? 'Ingrediente actualizado.' : 'Ingrediente creado.'), 'exito');
            resetFormulario(true);
            await cargarIngredientes();
        } catch (err) {
            console.error('Error al guardar ingrediente:', err);
            mostrarMensaje('Error de red al guardar el ingrediente.', 'error');
        }
    }

    async function eliminarIngrediente(id) {
        if (!id) return;
        ocultarMensaje();

        try {
            const resp = await fetch(API_URL, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ id: String(id) })
            });

            const data = await resp.json();

            if (!resp.ok) {
                mostrarMensaje(data.error || 'No se pudo eliminar el ingrediente.', 'error');
                return;
            }

            mostrarMensaje(data.mensaje || 'Ingrediente eliminado.', 'exito');
            await cargarIngredientes();
        } catch (err) {
            console.error('Error al eliminar ingrediente:', err);
            mostrarMensaje('Error de red al eliminar el ingrediente.', 'error');
        }
    }

    if (btnAgregar && formIngrediente) {
        btnAgregar.addEventListener('click', () => {
            ocultarMensaje();
            resetFormulario(false);
            formIngrediente.style.display = formIngrediente.style.display === 'none' ? 'block' : 'none';
        });
    }

    if (formIngrediente) {
        formIngrediente.addEventListener('submit', guardarIngrediente);
    }

    if (btnCancelar) {
        btnCancelar.addEventListener('click', () => {
            ocultarMensaje();
            resetFormulario(true);
        });
    }

    window.cargarIngredientes = cargarIngredientes;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', cargarIngredientes);
    } else {
        cargarIngredientes();
    }
})();
