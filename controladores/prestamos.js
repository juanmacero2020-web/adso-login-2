// Préstamos: el admin ve todos y puede crear, editar y eliminar; el asociado solo ve los suyos
const API = "../modelo/gestionarPrestamos.php";
const tabla = document.getElementById("listaPrestamos");
const formulario = document.getElementById("formularioPrestamo");
const formularioFiltros = document.getElementById("formularioFiltros");
const modalFormulario = new bootstrap.Modal(document.getElementById("modalFormulario"));
const modalPagos = new bootstrap.Modal(document.getElementById("modalPagos"));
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

// 1. Pide los préstamos a PHP (los filtros van en la URL) y los muestra en la tabla
async function cargarPrestamos() {
    const filtros = new URLSearchParams({
        documento: document.getElementById("filtroDocumento").value,
        desde: document.getElementById("filtroDesde").value,
        hasta: document.getElementById("filtroHasta").value
    });
    const resultado = await enviar(`${API}?${filtros}`, "GET");
    if (!resultado.success) {
        tabla.innerHTML = `<tr><td colspan="12" class="text-center">${resultado.message}</td></tr>`;
        return;
    }

    // Lo que solo ve el administrador
    esAdmin = resultado.rol === "admin";
    if (esAdmin) {
        document.getElementById("botonNuevoPrestamo").classList.remove("d-none");
        document.getElementById("encabezadoAsociado").classList.remove("d-none");
        formularioFiltros.classList.remove("d-none");
    }

    const prestamos = resultado.prestamos;
    const valorPrestado = prestamos.reduce((suma, p) => suma + Number(p.valorPrestamo), 0);
    const totalPagado = prestamos.reduce((suma, p) => suma + Number(p.totalPagado), 0);
    document.getElementById("resumenPrestamos").textContent =
        `${prestamos.length} préstamos · Valor prestado: ${dinero(valorPrestado)} · Total pagado: ${dinero(totalPagado)}`;

    tabla.innerHTML = "";
    prestamos.forEach((prestamo) => tabla.append(crearFila(prestamo)));
}

// 2. Una fila de la tabla con sus botones
function crearFila(p) {
    const colores = { "Al día": "text-bg-success", "En mora": "text-bg-danger", "Pagado": "text-bg-secondary" };
    // Un préstamo con pagos ya no se edita ni se elimina
    const bloqueado = Number(p.totalPagado) > 0 ? "disabled" : "";

    const fila = document.createElement("tr");
    fila.innerHTML = `
        <td>${p.idPrestamo}</td>
        ${esAdmin ? `<td>${p.asociado} (${p.documento})</td>` : ""}
        <td>${dinero(p.valorPrestamo)}</td>
        <td>${Number(p.tasaInteres)}%</td>
        <td>${p.cuotasPagadas} / ${p.numeroCuotas}</td>
        <td>${dinero(p.valorCuota)}</td>
        <td>${p.fechaPrestamo}</td>
        <td>${p.proximoPago ?? "—"}</td>
        <td>${dinero(p.totalPagado)}</td>
        <td>${dinero(p.saldo)}</td>
        <td><span class="badge ${colores[p.estado]}">${p.estado}</span></td>
        <td>
            <button class="btn btn-sm btn-outline-secondary ver" title="Ver pagos"><i class="bi bi-receipt"></i></button>
            ${esAdmin ? `
            <button class="btn btn-sm btn-outline-primary editar" title="Editar" ${bloqueado}><i class="bi bi-pencil-square"></i></button>
            <button class="btn btn-sm btn-outline-danger eliminar" title="Eliminar" ${bloqueado}><i class="bi bi-trash"></i></button>` : ""}
        </td>`;

    fila.querySelector(".ver").addEventListener("click", () => verPagos(p));
    if (esAdmin) {
        fila.querySelector(".editar").addEventListener("click", () => abrirEdicion(p));
        fila.querySelector(".eliminar").addEventListener("click", () => eliminarPrestamo(p));
    }
    return fila;
}

// 3. Pagos de un préstamo en el modal
async function verPagos(p) {
    const resultado = await enviar(`${API}?idPrestamo=${p.idPrestamo}`, "GET");
    document.getElementById("tituloPagos").textContent = `Pagos del préstamo #${p.idPrestamo}`;
    document.getElementById("detallePagos").textContent =
        `${p.asociado} · ${dinero(p.valorPrestamo)} en ${p.numeroCuotas} cuotas de ${dinero(p.valorCuota)}`;
    document.getElementById("pagosTotal").textContent = dinero(p.totalPagado);
    document.getElementById("pagosSaldo").textContent = dinero(p.saldo);

    const lista = document.getElementById("listaPagos");
    lista.innerHTML = "";
    resultado.pagos.forEach((pago, i) => {
        lista.innerHTML += `
            <tr>
                <td>${i + 1}</td>
                <td>${pago.fechaPago}</td>
                <td>${pago.metodoPago}</td>
                <td class="text-end">${dinero(pago.valorCuota)}</td>
            </tr>`;
    });
    modalPagos.show();
}

// 4. Crear, editar y eliminar (solo admin)
function abrirCreacion() {
    formulario.reset();
    document.getElementById("idPrestamo").value = "";
    document.getElementById("tituloFormulario").textContent = "Nuevo préstamo";
    modalFormulario.show();
}

function abrirEdicion(p) {
    document.getElementById("idPrestamo").value = p.idPrestamo;
    document.getElementById("documento").value = p.documento;
    document.getElementById("valorPrestamo").value = Number(p.valorPrestamo);
    document.getElementById("numeroCuotas").value = p.numeroCuotas;
    document.getElementById("fechaPrestamo").value = p.fechaPrestamo;
    document.getElementById("tituloFormulario").textContent = "Editar préstamo";
    modalFormulario.show();
}

async function eliminarPrestamo(p) {
    if (!confirm(`¿Eliminar el préstamo #${p.idPrestamo}?`)) {
        return;
    }
    const resultado = await enviar(API, "DELETE", { idPrestamo: p.idPrestamo });
    alert(resultado.message);
    cargarPrestamos();
}

// Guardar el formulario: sin idPrestamo es nuevo (POST); con idPrestamo es edición (PUT)
formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    // El formulario tiene "novalidate": aquí se piden las validaciones del HTML (required, min, max)
    if (!formulario.reportValidity()) {
        return;
    }
    const datos = {
        idPrestamo: document.getElementById("idPrestamo").value,
        documento: document.getElementById("documento").value,
        valorPrestamo: document.getElementById("valorPrestamo").value,
        numeroCuotas: document.getElementById("numeroCuotas").value,
        fechaPrestamo: document.getElementById("fechaPrestamo").value
    };
    const resultado = await enviar(API, datos.idPrestamo ? "PUT" : "POST", datos);
    alert(resultado.message);
    if (resultado.success) {
        modalFormulario.hide();
        cargarPrestamos();
    }
});

// Botones de la página
document.getElementById("botonNuevoPrestamo").addEventListener("click", abrirCreacion);
formularioFiltros.addEventListener("submit", (evento) => {
    evento.preventDefault();
    cargarPrestamos();
});
document.getElementById("botonLimpiarFiltros").addEventListener("click", () => {
    formularioFiltros.reset();
    cargarPrestamos();
});

cargarPrestamos();
