// Actividades: todos pueden inscribirse y ver el reparto; el admin crea, edita y elimina
const API = "../modelo/gestionarActividades.php";
const API_PARTICIPACION = "../modelo/gestionarParticipacion.php";
const tabla = document.getElementById("listaActividades");
const formulario = document.getElementById("formularioActividad");
const formularioFiltros = document.getElementById("formularioFiltros");
const modalFormulario = new bootstrap.Modal(document.getElementById("modalFormulario"));
const modalReparto = new bootstrap.Modal(document.getElementById("modalReparto"));
let esAdmin = false;

// Envía una petición a PHP y devuelve su respuesta JSON convertida en objeto
async function enviar(url, metodo, datos) {
    const respuesta = await fetch(url, {
        method: metodo,
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(datos)
    });
    return respuesta.json();
}

function dinero(valor) {
    return Number(valor).toLocaleString("es-CO", { style: "currency", currency: "COP" });
}

// 1. Pide las actividades a PHP (los filtros van en la URL) y las muestra en la tabla
async function cargarActividades() {
    const filtros = new URLSearchParams({
        nombre: document.getElementById("filtroNombre").value,
        municipio: document.getElementById("filtroMunicipio").value,
        anio: document.getElementById("filtroAnio").value
    });
    const resultado = await enviar(`${API}?${filtros}`, "GET");
    if (!resultado.success) {
        tabla.innerHTML = `<tr><td colspan="6" class="text-center">${resultado.message}</td></tr>`;
        return;
    }

    esAdmin = resultado.rol === "admin";
    if (esAdmin) {
        document.getElementById("botonNuevaActividad").classList.remove("d-none");
    }
    document.getElementById("resumenActividades").textContent = `${resultado.actividades.length} actividades`;

    tabla.innerHTML = "";
    resultado.actividades.forEach((actividad) => tabla.append(crearFila(actividad)));
}

// 2. Una fila de la tabla con sus botones
function crearFila(a) {
    const participa = Number(a.participo) > 0;

    const fila = document.createElement("tr");
    fila.innerHTML = `
        <td>${a.nombreActividad}</td>
        <td>${a.fechaEvento}</td>
        <td>${a.municipio}</td>
        <td>${dinero(a.totalRecaudado)}</td>
        <td>${a.participantes}</td>
        <td>
            <button class="btn btn-sm ${participa ? "btn-success" : "btn-club"} participar">
                ${participa ? "Participando" : "Participar"}
            </button>
            <button class="btn btn-sm btn-outline-secondary reparto" title="Ver reparto"><i class="bi bi-pie-chart"></i></button>
            ${esAdmin ? `
            <button class="btn btn-sm btn-outline-primary editar" title="Editar"><i class="bi bi-pencil-square"></i></button>
            <button class="btn btn-sm btn-outline-danger eliminar" title="Eliminar"><i class="bi bi-trash"></i></button>` : ""}
        </td>`;

    fila.querySelector(".participar").addEventListener("click", () => cambiarParticipacion(a, participa));
    fila.querySelector(".reparto").addEventListener("click", () => verReparto(a));
    if (esAdmin) {
        fila.querySelector(".editar").addEventListener("click", () => abrirEdicion(a));
        fila.querySelector(".eliminar").addEventListener("click", () => eliminarActividad(a));
    }
    return fila;
}

// 3. Inscribirse (POST) o retirarse (DELETE)
async function cambiarParticipacion(a, participa) {
    const resultado = await enviar(API_PARTICIPACION, participa ? "DELETE" : "POST", { idActividad: a.idActividad });
    alert(resultado.message);
    cargarActividades();
}

// 4. Reparto del recaudo en el modal: 50% club y 50% entre los participantes
async function verReparto(a) {
    const resultado = await enviar(`${API}?idActividad=${a.idActividad}`, "GET");
    const reparto = resultado.reparto;

    document.getElementById("tituloReparto").textContent = `Reparto: ${a.nombreActividad}`;
    document.getElementById("detalleReparto").textContent = `${a.fechaEvento} · ${a.municipio}`;
    document.getElementById("repartoTotal").textContent = dinero(reparto.total);
    document.getElementById("repartoFondo").textContent = dinero(reparto.fondoClub);
    document.getElementById("repartoParticipantes").textContent = dinero(reparto.paraParticipantes);
    document.getElementById("repartoPorAsociado").textContent = dinero(reparto.porAsociado);
    document.getElementById("repartoCantidad").textContent = reparto.participantes.length;

    const lista = document.getElementById("listaParticipantes");
    lista.innerHTML = "";
    reparto.participantes.forEach((participante) => {
        lista.innerHTML += `
            <tr>
                <td>${participante.nombres} ${participante.apellidos}</td>
                <td class="text-end">${dinero(reparto.porAsociado)}</td>
            </tr>`;
    });
    modalReparto.show();
}

// 5. Crear, editar y eliminar (solo admin)
function abrirCreacion() {
    formulario.reset();
    document.getElementById("idActividad").value = "";
    document.getElementById("tituloFormulario").textContent = "Nueva actividad";
    modalFormulario.show();
}

function abrirEdicion(a) {
    document.getElementById("idActividad").value = a.idActividad;
    document.getElementById("nombreActividad").value = a.nombreActividad;
    document.getElementById("fechaEvento").value = a.fechaEvento;
    document.getElementById("municipio").value = a.municipio;
    document.getElementById("totalRecaudado").value = a.totalRecaudado;
    document.getElementById("tituloFormulario").textContent = "Editar actividad";
    modalFormulario.show();
}

async function eliminarActividad(a) {
    if (!confirm(`¿Eliminar la actividad "${a.nombreActividad}"?`)) {
        return;
    }
    const resultado = await enviar(API, "DELETE", { idActividad: a.idActividad });
    alert(resultado.message);
    cargarActividades();
}

// Guardar el formulario: sin idActividad es nueva (POST); con idActividad es edición (PUT)
formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    // El formulario tiene "novalidate": aquí se piden las validaciones del HTML (required, min, max)
    if (!formulario.reportValidity()) {
        return;
    }
    const datos = {
        idActividad: document.getElementById("idActividad").value,
        nombreActividad: document.getElementById("nombreActividad").value,
        fechaEvento: document.getElementById("fechaEvento").value,
        municipio: document.getElementById("municipio").value,
        totalRecaudado: document.getElementById("totalRecaudado").value
    };
    const resultado = await enviar(API, datos.idActividad ? "PUT" : "POST", datos);
    alert(resultado.message);
    if (resultado.success) {
        modalFormulario.hide();
        cargarActividades();
    }
});

// Botones de la página
document.getElementById("botonNuevaActividad").addEventListener("click", abrirCreacion);
formularioFiltros.addEventListener("submit", (evento) => {
    evento.preventDefault();
    cargarActividades();
});
document.getElementById("botonLimpiarFiltros").addEventListener("click", () => {
    formularioFiltros.reset();
    cargarActividades();
});

cargarActividades();
