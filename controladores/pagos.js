// Mis pagos: el asociado elige uno de sus préstamos y le registra un abono
const API = "../modelo/gestionarPagos.php";
const tabla = document.getElementById("listaPrestamos");
const formulario = document.getElementById("formularioPago");
const botonGuardar = document.getElementById("botonGuardar");
let documento = ""; // cédula del asociado de la sesión (la envía PHP)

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

// 1. Pide a PHP los préstamos del asociado y los muestra en la tabla
async function cargarPrestamos() {
    const resultado = await enviar(API, "GET");
    if (!resultado.success) {
        tabla.innerHTML = `<tr><td colspan="6" class="text-center">${resultado.message}</td></tr>`;
        return;
    }
    documento = resultado.documento;
    limpiarFormulario();

    tabla.innerHTML = "";
    resultado.prestamos.forEach((p) => {
        const fila = document.createElement("tr");
        fila.innerHTML = `
            <td>${p.idPrestamo}</td>
            <td>${dinero(p.valorPrestamo)}</td>
            <td>${p.cuotasPagadas} / ${p.numeroCuotas}</td>
            <td>${dinero(p.valorCuota)}</td>
            <td>${dinero(p.saldo)}</td>
            <td>
                <button class="btn btn-sm btn-outline-primary" ${p.estado === "Pagado" ? "disabled" : ""}>
                    <i class="bi bi-check2-circle"></i> Seleccionar
                </button>
            </td>`;
        fila.querySelector("button").addEventListener("click", () => seleccionarPrestamo(p));
        tabla.append(fila);
    });
}

// 2. Pasa el préstamo elegido al formulario del abono
function seleccionarPrestamo(p) {
    document.getElementById("idPrestamo").value = p.idPrestamo;
    document.getElementById("prestamoSeleccionado").value = `#${p.idPrestamo} - ${dinero(p.valorPrestamo)}`;
    document.getElementById("saldoPendiente").value = dinero(p.saldo);
    document.getElementById("valorCuotaPrestamo").value = dinero(p.valorCuota);
    // Sugiere pagar una cuota; el abono no puede pasar del saldo (atributo max)
    document.getElementById("valorAbono").value = Math.min(p.valorCuota, p.saldo);
    document.getElementById("valorAbono").max = p.saldo;
    botonGuardar.disabled = false; // ya hay préstamo elegido: se puede guardar
}

// Vacía el formulario y vuelve a desactivar "Guardar abono"
function limpiarFormulario() {
    formulario.reset();
    document.getElementById("idPrestamo").value = "";
    document.getElementById("documento").value = documento;
    botonGuardar.disabled = true;
}

// 3. Envía el abono a PHP
formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    // El formulario tiene "novalidate": aquí se piden las validaciones del HTML (required, min, max)
    if (!formulario.reportValidity()) {
        return;
    }
    const datos = {
        idPrestamo: document.getElementById("idPrestamo").value,
        valorCuota: document.getElementById("valorAbono").value,
        metodoPago: document.getElementById("metodoPago").value
    };
    const resultado = await enviar(API, "POST", datos);
    alert(resultado.message);
    if (resultado.success) {
        cargarPrestamos(); // recarga la tabla (y limpia el formulario) para ver el nuevo saldo
    }
});

document.getElementById("botonLimpiar").addEventListener("click", limpiarFormulario);

cargarPrestamos();
