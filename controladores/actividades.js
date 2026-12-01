const listaActividades = document.getElementById("listaActividades");
let esAdministrador = false;
let actividades = [];
let accionesConfiguradas = false;
const formulario = document.getElementById("formularioActividad");
const modalFormulario = new bootstrap.Modal(document.getElementById("modalFormulario"));
// Nuevo: modal del reparto 50% club / 50% participantes
const modalReparto = new bootstrap.Modal(document.getElementById("modalReparto"));
const formularioFiltros = document.getElementById("formularioFiltros");

const API_ACTIVIDADES = "../modelo/gestionarActividades.php";
const API_PARTICIPACION = "../modelo/gestionarParticipacion.php";

// Nuevo: "ruta" permite llamar a otra API (participacion) o mandar filtros en la URL
async function solicitarApi(metodo, datos, ruta = API_ACTIVIDADES) {
    const opciones = {
        method: metodo,
        headers: {
            "Content-Type": "application/json"
        }
    };
    // GET no puede llevar cuerpo; solo se envia cuando hay datos
    if (datos) {
        opciones.body = JSON.stringify(datos);
    }
    const respuesta = await fetch(ruta, opciones);

    if (respuesta.status === 401) {
        window.location.href = "../vista/login.html";
        throw new Error("Sesión expirada");
    }

    let resultado;
    try {
        resultado = await respuesta.json();
    } catch {
        throw new Error(`El servidor respondió con un error (${respuesta.status})`);
    }

    if (!respuesta.ok || !resultado.success) {
        throw new Error(resultado.message || "Error en la solicitud");
    }
    return resultado;
}

// Filtros escritos en el formulario de busqueda, listos para ir en la URL (?nombre=...&municipio=...&anio=...)
function leerFiltros() {
    return new URLSearchParams({
        nombre: document.getElementById("filtroNombre").value.trim(),
        municipio: document.getElementById("filtroMunicipio").value.trim(),
        anio: document.getElementById("filtroAnio").value.trim()
    });
}

async function cargarActividades() {
    try {
        const resultado = await solicitarApi("GET", null, `${API_ACTIVIDADES}?${leerFiltros()}`);
        esAdministrador = resultado.rol === "admin";
        configurarAcciones();

        actividades = resultado.actividades;
        mostrarResumen();
        mostrarActividades();
    } catch (error) {
        document.getElementById("resumenActividades").textContent = "";
        mostrarMensajeTabla("No se pudieron cargar las actividades: " + error.message);
    }
}

// Cantidad de actividades encontradas (ej. con año 2018: "2 actividades en 2018")
function mostrarResumen() {
    const cantidad = actividades.length;
    const anio = document.getElementById("filtroAnio").value.trim();
    let texto = `${cantidad} ${cantidad === 1 ? "actividad" : "actividades"}`;
    if (anio) {
        texto += ` en ${anio}`;
    }
    document.getElementById("resumenActividades").textContent = texto;
}

formularioFiltros.addEventListener("submit", (evento) => {
    evento.preventDefault();
    cargarActividades();
});

document.getElementById("botonLimpiarFiltros").addEventListener("click", () => {
    formularioFiltros.reset();
    cargarActividades();
});

function mostrarMensajeTabla(mensaje) {
    listaActividades.replaceChildren();
    const fila = document.createElement("tr");
    const celda = document.createElement("td");
    celda.colSpan = 6;
    celda.className = "text-center py-4 text-muted";
    celda.textContent = mensaje;
    fila.append(celda);
    listaActividades.append(fila);
}

function formatearDinero(valor) {
    if (valor === null) {
        return "pendiente";
    }
    return Number(valor).toLocaleString("es-CO", { style: "currency", currency: "COP" });
}

function mostrarActividades() {
    if (actividades.length === 0) {
        mostrarMensajeTabla("No hay actividades que coincidan con la búsqueda");
        return;
    }
    listaActividades.replaceChildren();
    actividades.forEach((actividad) => {
        const fila = document.createElement("tr");
        fila.append(
            crearCelda(actividad.nombreActividad),
            crearCelda(actividad.fechaEvento),
            crearCelda(actividad.municipio),
            crearCelda(formatearDinero(actividad.totalRecaudado)),
            crearCelda(actividad.participantes)
        );

        const acciones = document.createElement("td");
        acciones.className = "text-nowrap";

        // Nuevo: inscribirse o retirarse. Verde = ya participa (clic para retirarse)
        const participa = Number(actividad.participo) > 0;
        const botonParticipar = document.createElement("button");
        botonParticipar.type = "button";
        botonParticipar.className = participa ? "btn btn-sm btn-success me-2" : "btn btn-sm btn-club me-2";
        botonParticipar.title = participa ? "Clic para dejar de participar" : "Inscribirme en esta actividad";
        botonParticipar.innerHTML = participa
            ? `<i class="bi bi-check-lg"></i> Participando`
            : `<i class="bi bi-hand-index-thumb"></i> Participar`;
        botonParticipar.addEventListener("click", () => cambiarParticipacion(actividad, participa));

        // Nuevo: ver cuanto le toca a cada participante
        const botonReparto = document.createElement("button");
        botonReparto.type = "button";
        botonReparto.className = "btn btn-sm btn-outline-secondary me-2";
        botonReparto.title = "Ver reparto del recaudo";
        botonReparto.innerHTML = `<i class="bi bi-pie-chart"></i>`;
        botonReparto.addEventListener("click", () => verReparto(actividad));

        acciones.append(botonParticipar, botonReparto);

        if (esAdministrador) {
            const botonEditar = document.createElement("button");
            botonEditar.type = "button";
            botonEditar.className = "btn btn-sm btn-outline-primary me-2";
            botonEditar.title = "Editar";
            botonEditar.innerHTML = `<i class="bi bi-pencil-square"></i>`;
            botonEditar.addEventListener("click", () => abrirEdicion(actividad));

            const botonEliminar = document.createElement("button");
            botonEliminar.type = "button";
            botonEliminar.className = "btn btn-sm btn-outline-danger";
            botonEliminar.title = "Eliminar";
            botonEliminar.innerHTML = `<i class="bi bi-trash"></i>`;
            botonEliminar.addEventListener("click", () => eliminarActividad(actividad));

            acciones.append(botonEditar, botonEliminar);
        }
        fila.append(acciones);
        listaActividades.append(fila);
    });
}

function crearCelda(texto, clase) {
    const celda = document.createElement("td");
    celda.textContent = texto;
    if (clase) {
        celda.className = clase;
    }
    return celda;
}

// Nuevo: inscribe (POST) o retira (DELETE) al asociado que inicio sesion
async function cambiarParticipacion(actividad, participa) {
    if (participa && !window.confirm(`¿Quieres dejar de participar en "${actividad.nombreActividad}"?`)) {
        return;
    }
    try {
        const resultado = await solicitarApi(
            participa ? "DELETE" : "POST",
            { idActividad: actividad.idActividad },
            API_PARTICIPACION
        );
        await cargarActividades();
        alert(resultado.message);
    } catch (error) {
        alert(error.message);
    }
}

// Nuevo: abre el modal con el 50% del club y lo que le toca a cada participante
async function verReparto(actividad) {
    try {
        const resultado = await solicitarApi("GET", null, `${API_ACTIVIDADES}?idActividad=${actividad.idActividad}`);
        mostrarReparto(resultado.reparto, Number(resultado.idAsociadoSesion));
        modalReparto.show();
    } catch (error) {
        alert(error.message);
    }
}

function mostrarReparto(reparto, idAsociadoSesion) {
    const datos = reparto.actividad;
    const participantes = reparto.participantes;

    document.getElementById("tituloReparto").textContent = `Reparto: ${datos.nombreActividad}`;
    document.getElementById("detalleReparto").textContent = `${datos.fechaEvento} · ${datos.municipio}`;
    document.getElementById("repartoTotal").textContent = formatearDinero(reparto.totalRecaudado);
    document.getElementById("repartoFondo").textContent = formatearDinero(reparto.fondoClub);
    document.getElementById("repartoParticipantes").textContent = formatearDinero(reparto.paraParticipantes);
    document.getElementById("repartoPorAsociado").textContent =
        participantes.length > 0 ? formatearDinero(reparto.porAsociado) : "—";
    document.getElementById("repartoCantidad").textContent = participantes.length;

    // Avisos cuando todavia no hay nada que repartir
    const aviso = document.getElementById("avisoReparto");
    let textoAviso = "";
    if (Number(reparto.totalRecaudado) === 0) {
        textoAviso = "El total recaudado de esta actividad aún no se ha registrado.";
    } else if (participantes.length === 0) {
        textoAviso = "Todavía no hay participantes para repartir el 50%.";
    }
    aviso.textContent = textoAviso;
    aviso.classList.toggle("d-none", textoAviso === "");

    const lista = document.getElementById("listaParticipantes");
    lista.replaceChildren();
    if (participantes.length === 0) {
        const fila = document.createElement("tr");
        const celda = crearCelda("Nadie se ha inscrito", "text-center text-muted");
        celda.colSpan = 2;
        fila.append(celda);
        lista.append(fila);
        return;
    }
    participantes.forEach((participante) => {
        let nombre = `${participante.nombres} ${participante.apellidos}`;
        // El documento solo llega cuando quien consulta es el administrador
        if (participante.documento) {
            nombre += ` (${participante.documento})`;
        }
        const esUnoMismo = Number(participante.idAsociado) === idAsociadoSesion;
        if (esUnoMismo) {
            nombre += " · tú";
        }
        const fila = document.createElement("tr");
        if (esUnoMismo) {
            fila.className = "fw-bold";
        }
        fila.append(
            crearCelda(nombre),
            crearCelda(formatearDinero(reparto.porAsociado), "text-end text-nowrap")
        );
        lista.append(fila);
    });
}

function abrirCreacion() {
    formulario.reset();
    formulario.classList.remove("was-validated");
    document.getElementById("idActividad").value = "";
    document.getElementById("campoTotalRecaudado").classList.add("d-none");
    document.getElementById("tituloFormulario").textContent = "Nueva actividad";
    document.getElementById("botonGuardar").textContent = "Guardar";
    modalFormulario.show();
}
document.getElementById("botonNuevaActividad").addEventListener("click", abrirCreacion);

async function eliminarActividad(actividad) {
    const confirmacion = window.confirm(`¿Está seguro de que desea eliminar la actividad "${actividad.nombreActividad}"? También se borrarán sus participantes.`);
    if (!confirmacion) {
        return;
    }
    try {
        await solicitarApi("DELETE", { idActividad: actividad.idActividad });
        await cargarActividades();
        alert("Actividad eliminada correctamente");
    } catch (error) {
        alert(error.message);
    }
}

function configurarAcciones() {
    if (accionesConfiguradas) {
        return;
    }
    // La columna Acciones ya se ve para todos; solo "Nueva actividad" es del admin
    if (esAdministrador) {
        document.getElementById("botonNuevaActividad").classList.remove("d-none");
        accionesConfiguradas = true;
    }
}

function abrirEdicion(actividad) {
    formulario.reset();
    document.getElementById("idActividad").value = actividad.idActividad;
    document.getElementById("nombreActividad").value = actividad.nombreActividad;
    document.getElementById("fechaEvento").value = actividad.fechaEvento;
    document.getElementById("municipio").value = actividad.municipio;
    document.getElementById("totalRecaudado").value = actividad.totalRecaudado ?? 0;

    document.getElementById("campoTotalRecaudado").classList.remove("d-none");
    document.getElementById("tituloFormulario").textContent = "Editar actividad";
    document.getElementById("botonGuardar").textContent = "Guardar cambios";
    modalFormulario.show();
}

formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    const idActividad = document.getElementById("idActividad").value;
    const datos = {
        nombreActividad: document.getElementById("nombreActividad").value.trim(),
        fechaEvento: document.getElementById("fechaEvento").value,
        municipio: document.getElementById("municipio").value.trim()
    };
    if (idActividad) {
        datos.idActividad = Number(idActividad);
        const total = document.getElementById("totalRecaudado").value;
        datos.totalRecaudado = total === "" ? null : Number(total);
    }
    try {
        await solicitarApi(idActividad ? "PUT" : "POST", datos);
        modalFormulario.hide();
        // Antes decia "actualizada" tambien al crear
        alert(idActividad ? "Actividad actualizada correctamente" : "Actividad guardada correctamente");
        cargarActividades();
    } catch (error) {
        alert(error.message);
    }
});

cargarActividades();
