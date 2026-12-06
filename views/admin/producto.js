let products = [];
let mochiEditando = null;

function inicializar() {
    products = [];

    fetch("http://localhost/ejercicios/Daw2mvc/Mochi/?controller=producto&action=api", {
        cache: "no-store"
    })
        .then(async respuesta => {
            const texto = await respuesta.text();
            try {
                return JSON.parse(texto);
            } catch {
                throw new Error(`Respuesta no JSON en GET (${respuesta.status}): ${texto}`);
            }
        })
        .then(r => {
            const tablaProductos = document.getElementById("productos");
            tablaProductos.innerHTML = "";

            r.forEach(e => {
                const mochi = new Mochi(
                    e.id,
                    e.categoria_id,
                    e.nombre,
                    e.descripcion,
                    e.precio,
                    e.imagen,
                    e.activo
                );
                products.push(mochi);

                const tr = document.createElement("tr");

                const td1 = document.createElement("td");
                td1.textContent = mochi.id;
                tr.append(td1);

                const td2 = document.createElement("td");
                td2.textContent = mochi.categoria_id;
                tr.append(td2);

                const td3 = document.createElement("td");
                td3.textContent = mochi.nombre;
                tr.append(td3);

                const td4 = document.createElement("td");
                td4.textContent = mochi.descripcion;
                tr.append(td4);

                const td5 = document.createElement("td");
                td5.textContent = mochi.precio;
                tr.append(td5);

                const td6 = document.createElement("td");
                td6.textContent = mochi.imagen;
                tr.append(td6);

                const td7 = document.createElement("td");
                td7.textContent = mochi.activo;
                tr.append(td7);

                const td8 = document.createElement("td");

                const botonModificar = document.createElement("button");
                botonModificar.textContent = "Modificar";
                botonModificar.addEventListener("click", () => {
                    abrirFormularioEdicion(mochi);
                });

                const botonEliminar = document.createElement("button");
                botonEliminar.textContent = "Eliminar";
                botonEliminar.addEventListener("click", () => {
                    mochi.eliminar()
                        .then(() => inicializar())
                        .catch(error => console.error("Error al eliminar:", error));
                });

                td8.append(botonModificar, " ", botonEliminar);
                tr.append(td8);

                tablaProductos.appendChild(tr);
            });
        })
        .catch(error => console.error("Error al cargar productos:", error));
}

inicializar();

class Mochi {
    constructor(id, categoria_id, nombre, descripcion, precio, imagen, activo) {
        this.id = id;
        this.categoria_id = categoria_id;
        this.nombre = nombre;
        this.descripcion = descripcion;
        this.precio = precio;
        this.imagen = imagen;
        this.activo = activo;
    }

    eliminar() {
        return fetch("http://localhost/ejercicios/Daw2mvc/Mochi/?controller=producto&action=api", {
            method: "DELETE",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id: this.id })
        })
            .then(r => r.json());
    }

    static crear(datos) {
        return fetch("http://localhost/ejercicios/Daw2mvc/Mochi/?controller=producto&action=api", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(datos)
        })
            .then(async r => {
                const texto = await r.text();
                let data;
                try {
                    data = JSON.parse(texto);
                } catch {
                    data = { raw: texto };
                }
                return { ok: r.ok, status: r.status, data };
            });
    }

    static modificarProducto(mochi, nuevosDatos = {}) {
        const payload = {
            id: mochi.id,
            categoria_id: nuevosDatos.categoria_id ?? mochi.categoria_id,
            nombre: nuevosDatos.nombre ?? mochi.nombre,
            descripcion: nuevosDatos.descripcion ?? mochi.descripcion,
            precio: nuevosDatos.precio ?? mochi.precio,
            imagen: nuevosDatos.imagen ?? mochi.imagen,
            activo: nuevosDatos.activo ?? mochi.activo
        };

        return fetch("http://localhost/ejercicios/Daw2mvc/Mochi/?controller=producto&action=api", {
            method: "PUT",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(payload)
        })
            .then(async respuesta => {
                const texto = await respuesta.text();
                let data;
                try {
                    data = JSON.parse(texto);
                } catch {
                    throw new Error(`Respuesta no JSON (${respuesta.status}): ${texto}`);
                }
                if (!respuesta.ok) {
                    throw new Error(data.error || "Error al modificar el producto");
                }
                return data;
            });
    }
}

const btnAgregarProducto = document.getElementById("btnAgregarProducto");
const formAgregarProducto = document.getElementById("formAgregarProducto");
const inputEditId = document.getElementById("editId");

function abrirFormularioEdicion(mochi) {
    if (!formAgregarProducto) return;

    mochiEditando = mochi;
    formAgregarProducto.style.display = "block";

    if (inputEditId) inputEditId.value = mochi.id;
    formAgregarProducto.elements["categoria_id"].value = mochi.categoria_id;
    formAgregarProducto.elements["nombre"].value = mochi.nombre;
    formAgregarProducto.elements["descripcion"].value = mochi.descripcion ?? "";
    formAgregarProducto.elements["precio"].value = mochi.precio;
    formAgregarProducto.elements["imagen"].value = mochi.imagen ?? "";
    formAgregarProducto.elements["activo"].checked = Number(mochi.activo) === 1;
}

function resetearFormulario() {
    if (!formAgregarProducto) return;

    mochiEditando = null;
    formAgregarProducto.reset();
    if (inputEditId) inputEditId.value = "";
    formAgregarProducto.elements["activo"].checked = true;
    formAgregarProducto.style.display = "none";
}

if (btnAgregarProducto && formAgregarProducto) {
    btnAgregarProducto.addEventListener("click", () => {
        const estabaAbiertoEnModoAlta = formAgregarProducto.style.display === "block" && !mochiEditando;
        resetearFormulario();
        if (!estabaAbiertoEnModoAlta) {
            formAgregarProducto.style.display = "block";
        }
    });

    formAgregarProducto.addEventListener("submit", e => {
        e.preventDefault();

        const submitBtn = formAgregarProducto.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        const formData = new FormData(formAgregarProducto);
        const datosProducto = {
            categoria_id: Number(formData.get("categoria_id")),
            nombre: formData.get("nombre").trim(),
            descripcion: formData.get("descripcion").trim(),
            precio: Number(formData.get("precio")),
            imagen: formData.get("imagen").trim(),
            activo: formData.get("activo") ? 1 : 0
        };

        if (mochiEditando) {
            Mochi.modificarProducto(mochiEditando, datosProducto)
                .then(res => {
                    console.log("Respuesta PUT:", res);
                    resetearFormulario();
                    return inicializar();
                })
                .catch(error => console.error("Error en la petición PUT:", error))
                .finally(() => {
                    if (submitBtn) submitBtn.disabled = false;
                });
        } else {
            Mochi.crear(datosProducto)
                .then(({ ok, status, data }) => {
                    console.log("Respuesta POST:", status, data);
                    if (!ok) {
                        console.error("Error al crear:", data);
                        return;
                    }
                    resetearFormulario();
                    return inicializar();
                })
                .catch(error => console.error("Error en la petición POST:", error))
                .finally(() => {
                    if (submitBtn) submitBtn.disabled = false;
                });
        }
    });
}