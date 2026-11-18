fetch("http://localhost/ejercicios/Daw2mvc/Mochi/?controller=producto&action=api")
.then(respuesta => respuesta.json())
.then(r => {
    console.log(r)
    this.productos = r;
    const tablaProductos = document.getElementById("productos")
    this.productos.forEach(p => {
        const tr =document.createElement("tr");
        const td1 = document.createElement("td");
        td1.textContent = p.id;
        tr.append(td1);
        const td2 = document.createElement("td");
        td2.textContent = p.categoria_id;
        tr.append(td2);
        const td3 = document.createElement("td");
        td3.textContent = p.nombre;
        tr.append(td3);
        const td4 = document.createElement("td");
        td4.textContent = p.descripcion;
        tr.append(td4);
        const td5 = document.createElement("td");
        td5.textContent = p.precio;
        tr.append(td5);
        const td6 = document.createElement("td");
        td6.textContent = p.imagen;
        tr.append(td6);
        const td7 = document.createElement("td");
        td7.textContent = p.activo;
        tr.append(td7);

        tablaProductos.appendChild(tr);
        
    })
})
