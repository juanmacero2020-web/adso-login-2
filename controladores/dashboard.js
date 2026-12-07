// Panel: muestra el nombre y las tarjetas según el rol que guardó login.js
const rol = localStorage.getItem("rol");
if (!rol) {
    window.location.href = "login.html";
}

document.getElementById("nombreUsuario").textContent = localStorage.getItem("nombre");
if (rol === "admin") {
    document.getElementById("tarjetasAdministrador").classList.remove("d-none");
} else {
    document.getElementById("tarjetasAsociados").classList.remove("d-none");
}

document.getElementById("btnCerrarSesion").addEventListener("click", async () => {
    await fetch("../modelo/cerrarsesion.php", { method: "POST" });
    localStorage.clear();
    window.location.href = "login.html";
});
