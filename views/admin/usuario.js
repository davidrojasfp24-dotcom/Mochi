(() => {
    const API_URL = 'index.php?controller=usuario&action=api';

    const tablaBody = document.getElementById('usuarios-tbody') || document.getElementById('usuarios');
    const formUsuario = document.getElementById('form-usuario') || document.getElementById('formAgregarUsuario');
    const btnAgregar = document.getElementById('btnAgregarUsuario');
    const btnCancelar = document.getElementById('btn-cancelar-edicion') || document.getElementById('btnCancelarUsuario');
    const alertaBox = document.getElementById('alerta-usuario');

    const inputId = document.getElementById('usuario-id') || document.getElementById('editUsuarioId');
    const inputNombre = document.getElementById('usuario-nombre') || formUsuario?.elements?.namedItem('nombre');
    const inputEmail = document.getElementById('usuario-email') || formUsuario?.elements?.namedItem('email');
    const inputContrasena = document.getElementById('usuario-contrasena') || formUsuario?.elements?.namedItem('contrasena');
    const inputTelefono = document.getElementById('usuario-telefono') || formUsuario?.elements?.namedItem('telefono');
    const inputDireccion = document.getElementById('usuario-direccion') || formUsuario?.elements?.namedItem('direccion');
    const inputFechaNacimiento = document.getElementById('usuario-fecha-nacimiento') || formUsuario?.elements?.namedItem('fecha_nacimiento');
    const inputRol = document.getElementById('usuario-rol') || formUsuario?.elements?.namedItem('rol');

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

    function resetFormulario(ocultar = false) {
        if (!formUsuario) return;
        formUsuario.reset();
        if (inputId) inputId.value = '';
        if (inputRol) inputRol.value = 'cliente';
        if (inputContrasena) inputContrasena.required = true;
        if (btnCancelar) btnCancelar.style.display = 'none';
        if (ocultar) formUsuario.style.display = 'none';
    }

    function renderizarTabla(usuarios) {
        if (!tablaBody) return;
        tablaBody.innerHTML = '';

        if (!usuarios.length) {
            tablaBody.innerHTML = '<tr><td colspan="8">No hay usuarios registrados.</td></tr>';
            return;
        }

        usuarios.forEach((u) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${escapeHtml(u.id)}</td>
                <td>${escapeHtml(u.nombre)}</td>
                <td>${escapeHtml(u.email)}</td>
                <td>${escapeHtml(u.telefono ?? '-')}</td>
                <td>${escapeHtml(u.direccion ?? '-')}</td>
                <td>${escapeHtml(u.fecha_nacimiento ?? '-')}</td>
                <td>${escapeHtml(u.rol ?? 'cliente')}</td>
                <td>
                    <button type="button" class="btn-editar">Editar</button>
                    <button type="button" class="btn-eliminar">Eliminar</button>
                </td>
            `;

            tr.querySelector('.btn-editar')?.addEventListener('click', () => prepararEdicion(u));
            tr.querySelector('.btn-eliminar')?.addEventListener('click', () => eliminarUsuario(u.id));

            tablaBody.appendChild(tr);
        });
    }

    function prepararEdicion(u) {
        ocultarMensaje();
        if (formUsuario) formUsuario.style.display = 'block';
        if (inputId) inputId.value = u.id ?? '';
        if (inputNombre) inputNombre.value = u.nombre ?? '';
        if (inputEmail) inputEmail.value = u.email ?? '';
        if (inputContrasena) {
            inputContrasena.value = '';
            inputContrasena.required = false;
        }
        if (inputTelefono) inputTelefono.value = u.telefono ?? '';
        if (inputDireccion) inputDireccion.value = u.direccion ?? '';
        if (inputFechaNacimiento) inputFechaNacimiento.value = u.fecha_nacimiento ?? '';
        if (inputRol) inputRol.value = u.rol ?? 'cliente';
        if (btnCancelar) btnCancelar.style.display = 'inline-block';
    }

    async function cargarUsuarios() {
        if (!tablaBody) {
            console.warn('No se encontró el tbody de usuarios en el DOM.');
            return;
        }

        try {
            const resp = await fetch(API_URL, {
                method: 'GET',
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json();

            if (!resp.ok) {
                mostrarMensaje(data.error || 'No se pudieron cargar los usuarios.', 'error');
                return;
            }

            const lista = Array.isArray(data) ? data : (Array.isArray(data.usuarios) ? data.usuarios : []);
            renderizarTabla(lista);
        } catch (err) {
            console.error('Error al cargar usuarios:', err);
            mostrarMensaje('Error de red al obtener los usuarios.', 'error');
        }
    }

    async function guardarUsuario(evento) {
        evento.preventDefault();
        ocultarMensaje();

        const id = inputId ? String(inputId.value).trim() : '';
        const esEdicion = id !== '';

        const payload = {
            nombre: inputNombre ? String(inputNombre.value).trim() : '',
            email: inputEmail ? String(inputEmail.value).trim() : '',
            contrasena: inputContrasena ? String(inputContrasena.value) : '',
            telefono: inputTelefono ? String(inputTelefono.value).trim() : '',
            direccion: inputDireccion ? String(inputDireccion.value).trim() : '',
            fecha_nacimiento: inputFechaNacimiento ? String(inputFechaNacimiento.value).trim() : '',
            rol: inputRol ? String(inputRol.value).trim() : 'cliente'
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
                mostrarMensaje(data.error || 'No se pudo guardar el usuario.', 'error');
                return;
            }

            mostrarMensaje(data.mensaje || (esEdicion ? 'Usuario actualizado.' : 'Usuario creado.'), 'exito');
            resetFormulario(true);
            await cargarUsuarios();
        } catch (err) {
            console.error('Error al guardar usuario:', err);
            mostrarMensaje('Error de red al guardar el usuario.', 'error');
        }
    }

    async function eliminarUsuario(id) {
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
                mostrarMensaje(data.error || 'No se pudo eliminar el usuario.', 'error');
                return;
            }

            mostrarMensaje(data.mensaje || 'Usuario eliminado.', 'exito');
            await cargarUsuarios();
        } catch (err) {
            console.error('Error al eliminar usuario:', err);
            mostrarMensaje('Error de red al eliminar el usuario.', 'error');
        }
    }

    if (btnAgregar && formUsuario) {
        btnAgregar.addEventListener('click', () => {
            ocultarMensaje();
            resetFormulario(false);
            formUsuario.style.display = formUsuario.style.display === 'none' ? 'block' : 'none';
        });
    }

    if (formUsuario) {
        formUsuario.addEventListener('submit', guardarUsuario);
    }

    if (btnCancelar) {
        btnCancelar.addEventListener('click', () => {
            ocultarMensaje();
            resetFormulario(true);
        });
    }

    window.cargarUsuarios = cargarUsuarios;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', cargarUsuarios);
    } else {
        cargarUsuarios();
    }
})();