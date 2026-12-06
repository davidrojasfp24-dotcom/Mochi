const API_OFERTAS = "http://localhost/ejercicios/Daw2mvc/Mochi/?controller=oferta&action=api";

let ofertas = [];
let ofertaEditando = null;

function inicializarOfertas() {
    ofertas = [];

    fetch(API_OFERTAS, {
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
            const tablaOfertas = document.getElementById("ofertas");
            if (!tablaOfertas) return;
            tablaOfertas.innerHTML = "";

            r.forEach(e => {
                const productosIds = Array.isArray(e.productos_ids)
                    ? e.productos_ids
                    : (e.producto_id ? [e.producto_id] : []);

                const oferta = new Oferta(
                    e.id,
                    e.nombre,
                    e.descripcion,
                    e.tipo,
                    e.valor,
                    e.codigo,
                    e.fecha_inicio,
                    e.fecha_fin,
                    e.activa,
                    productosIds
                );
                ofertas.push(oferta);

                const tr = document.createElement("tr");

                const valores = [
                    oferta.id,
                    oferta.nombre,
                    oferta.descripcion,
                    oferta.tipo,
                    oferta.valor,
                    oferta.codigo,
                    oferta.productos_ids.join(", "),
                    oferta.fecha_inicio,
                    oferta.fecha_fin,
                    oferta.activa
                ];

                valores.forEach(val => {
                    const td = document.createElement("td");
                    td.textContent = val ?? "";
                    tr.append(td);
                });

                const tdAcciones = document.createElement("td");

                const botonModificar = document.createElement("button");
                botonModificar.textContent = "Modificar";
                botonModificar.addEventListener("click", () => {
                    abrirFormularioEdicionOferta(oferta);
                });

                const botonEliminar = document.createElement("button");
                botonEliminar.textContent = "Eliminar";
                botonEliminar.addEventListener("click", () => {
                    oferta.eliminar()
                        .then(() => inicializarOfertas())
                        .catch(error => console.error("Error al eliminar oferta:", error));
                });

                tdAcciones.append(botonModificar, " ", botonEliminar);
                tr.append(tdAcciones);

                tablaOfertas.appendChild(tr);
            });
        })
        .catch(error => console.error("Error al cargar ofertas:", error));
}

inicializarOfertas();

class Oferta {
    constructor(id, nombre, descripcion, tipo, valor, codigo, fecha_inicio, fecha_fin, activa, productos_ids = []) {
        this.id = id;
        this.nombre = nombre;
        this.descripcion = descripcion;
        this.tipo = tipo;
        this.valor = valor;
        this.codigo = codigo;
        this.fecha_inicio = fecha_inicio;
        this.fecha_fin = fecha_fin;
        this.activa = activa;
        this.productos_ids = productos_ids;
    }

    eliminar() {
        return fetch(API_OFERTAS, {
            method: "DELETE",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id: this.id })
        })
            .then(r => r.json());
    }

    static crear(datos) {
        return fetch(API_OFERTAS, {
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

    static modificarOferta(oferta, nuevosDatos = {}) {
        const payload = {
            id: oferta.id,
            nombre: nuevosDatos.nombre ?? oferta.nombre,
            descripcion: nuevosDatos.descripcion ?? oferta.descripcion,
            tipo: nuevosDatos.tipo ?? oferta.tipo,
            valor: nuevosDatos.valor ?? oferta.valor,
            codigo: nuevosDatos.codigo ?? oferta.codigo,
            fecha_inicio: nuevosDatos.fecha_inicio ?? oferta.fecha_inicio,
            fecha_fin: nuevosDatos.fecha_fin ?? oferta.fecha_fin,
            activa: nuevosDatos.activa ?? oferta.activa,
            productos_ids: nuevosDatos.productos_ids ?? oferta.productos_ids
        };

        return fetch(API_OFERTAS, {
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
                    throw new Error(data.error || "Error al modificar la oferta");
                }
                return data;
            });
    }
}

const btnAgregarOferta = document.getElementById("btnAgregarOferta");
const formAgregarOferta = document.getElementById("formAgregarOferta");
const inputOfertaEditId = document.getElementById("editOfertaId");

function abrirFormularioEdicionOferta(oferta) {
    if (!formAgregarOferta) return;

    ofertaEditando = oferta;
    formAgregarOferta.style.display = "block";

    if (inputOfertaEditId) inputOfertaEditId.value = oferta.id;
    if (formAgregarOferta.elements["nombre"]) formAgregarOferta.elements["nombre"].value = oferta.nombre ?? "";
    if (formAgregarOferta.elements["descripcion"]) formAgregarOferta.elements["descripcion"].value = oferta.descripcion ?? "";
    if (formAgregarOferta.elements["tipo"]) formAgregarOferta.elements["tipo"].value = oferta.tipo ?? "porcentaje";
    if (formAgregarOferta.elements["valor"]) formAgregarOferta.elements["valor"].value = oferta.valor ?? "";
    if (formAgregarOferta.elements["codigo"]) formAgregarOferta.elements["codigo"].value = oferta.codigo ?? "";
    if (formAgregarOferta.elements["producto_id"]) formAgregarOferta.elements["producto_id"].value = oferta.productos_ids[0] ?? "";
    if (formAgregarOferta.elements["fecha_inicio"]) formAgregarOferta.elements["fecha_inicio"].value = oferta.fecha_inicio ?? "";
    if (formAgregarOferta.elements["fecha_fin"]) formAgregarOferta.elements["fecha_fin"].value = oferta.fecha_fin ?? "";
    if (formAgregarOferta.elements["activa"]) formAgregarOferta.elements["activa"].checked = Number(oferta.activa) === 1;
}

function resetearFormularioOferta() {
    if (!formAgregarOferta) return;

    ofertaEditando = null;
    formAgregarOferta.reset();
    if (inputOfertaEditId) inputOfertaEditId.value = "";
    if (formAgregarOferta.elements["activa"]) formAgregarOferta.elements["activa"].checked = true;
    formAgregarOferta.style.display = "none";
}

if (btnAgregarOferta && formAgregarOferta) {
    btnAgregarOferta.addEventListener("click", () => {
        const estabaAbiertoEnModoAlta = formAgregarOferta.style.display === "block" && !ofertaEditando;
        resetearFormularioOferta();
        if (!estabaAbiertoEnModoAlta) {
            formAgregarOferta.style.display = "block";
        }
    });

    formAgregarOferta.addEventListener("submit", e => {
        e.preventDefault();

        const submitBtn = formAgregarOferta.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        const formData = new FormData(formAgregarOferta);
        const prodRaw = String(formData.get("producto_id") ?? "").trim();
        const productosIds = prodRaw
            ? prodRaw.split(",").map(s => Number(s.trim())).filter(n => Number.isInteger(n) && n > 0)
            : [];

        const datosOferta = {
            nombre: String(formData.get("nombre") ?? "").trim(),
            descripcion: String(formData.get("descripcion") ?? "").trim(),
            tipo: String(formData.get("tipo") ?? "porcentaje").trim(),
            valor: Number(formData.get("valor")),
            codigo: String(formData.get("codigo") ?? "").trim(),
            fecha_inicio: String(formData.get("fecha_inicio") ?? ""),
            fecha_fin: String(formData.get("fecha_fin") ?? ""),
            activa: formData.get("activa") ? 1 : 0,
            productos_ids: productosIds
        };

        if (ofertaEditando) {
            Oferta.modificarOferta(ofertaEditando, datosOferta)
                .then(res => {
                    console.log("Respuesta PUT:", res);
                    resetearFormularioOferta();
                    return inicializarOfertas();
                })
                .catch(error => console.error("Error en la petición PUT:", error))
                .finally(() => {
                    if (submitBtn) submitBtn.disabled = false;
                });
        } else {
            Oferta.crear(datosOferta)
                .then(({ ok, status, data }) => {
                    console.log("Respuesta POST:", status, data);
                    if (!ok) {
                        console.error("Error al crear oferta:", data);
                        return;
                    }
                    resetearFormularioOferta();
                    return inicializarOfertas();
                })
                .catch(error => console.error("Error en la petición POST:", error))
                .finally(() => {
                    if (submitBtn) submitBtn.disabled = false;
                });
        }
    });
}