// Asociados (solo admin): lista con búsqueda, crear, editar y eliminar
const API = "../modelo/gestionarAsociados.php";
const tabla = document.getElementById("listaAsociados");
const formulario = document.getElementById("formularioAsociado");
const formularioFiltros = document.getElementById("formularioFiltros");
const modalFormulario = new bootstrap.Modal(document.getElementById("modalFormulario"));
let idAsociadoSesion = 0;

// Envía una petición a PHP y devuelve su respuesta JSON convertida en objeto
async function enviar(url, metodo, datos) {
    const respuesta = await fetch(url, {
        method: metodo,
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(datos)
    });
    return respuesta.json();
}

// 1. Pide los asociados a PHP (los filtros van en la URL) y los muestra en la tabla
async function cargarAsociados() {
    const filtros = new URLSearchParams({
        documento: document.getElementById("filtroDocumento").value,
        genero: document.getElementById("filtroGenero").value,
        ciudad: document.getElementById("filtroCiudad").value
    });
    const resultado = await enviar(`${API}?${filtros}`, "GET");
    if (!resultado.success) {
        tabla.innerHTML = `<tr><td colspan="12" class="text-center">${resultado.message}</td></tr>`;
        return;
    }
    idAsociadoSesion = Number(resultado.idAsociadoSesion);
    document.getElementById("resumenAsociados").textContent = `${resultado.asociados.length} asociados`;

    tabla.innerHTML = "";
    resultado.asociados.forEach((asociado) => tabla.append(crearFila(asociado)));
}

// 2. Una fila de la tabla con sus botones
function crearFila(a) {
    // No se puede eliminar a uno mismo ni a quien tiene préstamos
    const bloqueado = Number(a.idAsociado) === idAsociadoSesion || Number(a.prestamos) > 0 ? "disabled" : "";

    const fila = document.createElement("tr");
    fila.innerHTML = `
        <td>${a.documento}</td>
        <td>${a.nombres} ${a.apellidos}</td>
        <td>${a.genero}</td>
        <td>${a.fechaNacimiento}</td>
        <td>${a.direccionResidencia}</td>
        <td>${a.ciudad}</td>
        <td>${a.telefono}</td>
        <td>${a.email}</td>
        <td><span class="badge ${a.rol === "admin" ? "text-bg-warning" : "text-bg-primary"}">${a.rol}</span></td>
        <td>${a.prestamos}</td>
        <td>${a.actividades}</td>
        <td>
            <button class="btn btn-sm btn-outline-primary editar" title="Editar"><i class="bi bi-pencil-square"></i></button>
            <button class="btn btn-sm btn-outline-danger eliminar" title="Eliminar" ${bloqueado}><i class="bi bi-trash"></i></button>
        </td>`;

    fila.querySelector(".editar").addEventListener("click", () => abrirEdicion(a));
    fila.querySelector(".eliminar").addEventListener("click", () => eliminarAsociado(a));
    return fila;
}

// 3. Crear, editar y eliminar
function abrirCreacion() {
    formulario.reset();
    document.getElementById("idAsociado").value = "";
    document.getElementById("password").required = true; // al crear, la contraseña es obligatoria
    document.getElementById("tituloFormulario").textContent = "Nuevo asociado";
    modalFormulario.show();
}

function abrirEdicion(a) {
    formulario.reset();
    document.getElementById("idAsociado").value = a.idAsociado;
    document.getElementById("documento").value = a.documento;
    document.getElementById("nombres").value = a.nombres;
    document.getElementById("apellidos").value = a.apellidos;
    document.getElementById("fechaNacimiento").value = a.fechaNacimiento;
    document.getElementById("genero").value = a.genero;
    document.getElementById("direccionResidencia").value = a.direccionResidencia;
    document.getElementById("ciudad").value = a.ciudad;
    document.getElementById("telefono").value = a.telefono;
    document.getElementById("email").value = a.email;
    document.getElementById("rol").value = a.rol;
    document.getElementById("password").required = false; // al editar, vacía = no cambiarla
    document.getElementById("tituloFormulario").textContent = "Editar asociado";
    modalFormulario.show();
}

async function eliminarAsociado(a) {
    if (!confirm(`¿Eliminar a ${a.nombres} ${a.apellidos}?`)) {
        return;
    }
    const resultado = await enviar(API, "DELETE", { idAsociado: a.idAsociado });
    alert(resultado.message);
    cargarAsociados();
}

// Guardar el formulario: sin idAsociado es nuevo (POST); con idAsociado es edición (PUT)
formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    // El formulario tiene "novalidate": aquí se piden las validaciones del HTML (required, min, max)
    if (!formulario.reportValidity()) {
        return;
    }
    const datos = {
        idAsociado: document.getElementById("idAsociado").value,
        documento: document.getElementById("documento").value,
        nombres: document.getElementById("nombres").value,
        apellidos: document.getElementById("apellidos").value,
        fechaNacimiento: document.getElementById("fechaNacimiento").value,
        genero: document.getElementById("genero").value,
        direccionResidencia: document.getElementById("direccionResidencia").value,
        ciudad: document.getElementById("ciudad").value,
        telefono: document.getElementById("telefono").value,
        email: document.getElementById("email").value,
        rol: document.getElementById("rol").value,
        password: document.getElementById("password").value
    };
    const resultado = await enviar(API, datos.idAsociado ? "PUT" : "POST", datos);
    alert(resultado.message);
    if (resultado.success) {
        modalFormulario.hide();
        cargarAsociados();
    }
});

// Botones de la página
document.getElementById("botonNuevoAsociado").addEventListener("click", abrirCreacion);
formularioFiltros.addEventListener("submit", (evento) => {
    evento.preventDefault();
    cargarAsociados();
});
document.getElementById("botonLimpiarFiltros").addEventListener("click", () => {
    formularioFiltros.reset();
    cargarAsociados();
});

cargarAsociados();
