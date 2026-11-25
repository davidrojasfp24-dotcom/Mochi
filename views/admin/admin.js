function inicializar() {
    this.products = [];

    fetch("http://localhost/ejercicios/Daw2mvc/Mochi/?controller=producto&action=api", {
        cache: "no-store"
    })
        .then(respuesta => respuesta.json())
        .then(r => {
            const tablaProductos = document.getElementById("productos");
            if (!tablaProductos) return;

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
                this.products.push(mochi);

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
                const botonEliminar = document.createElement("button");
                botonEliminar.textContent = "Eliminar";
                botonEliminar.addEventListener("click", () => {
                    mochi.eliminar()
                        .then(data => {
                            console.log("Borrado OK, recargando tabla...", data);
                            inicializar();
                        })
                        .catch(error => console.error("Error al eliminar:", error));
                });
                td8.append(botonEliminar);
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
}

const formularioEliminarProducto = document.getElementById("eliminarProducto");
if (formularioEliminarProducto) {
    formularioEliminarProducto.addEventListener("submit", e => {
        e.preventDefault();
        const id = e.target[0].value;

        fetch("http://localhost/ejercicios/Daw2mvc/Mochi/?controller=producto&action=api", {
            method: "DELETE",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id: id })
        })
        .then(r => r.json())
        .then(r => {
            console.log(r);
            inicializar();
        })
        .catch(error => console.error("Error al eliminar:", error));
    });
}