// Login: lee el formulario, lo envía a PHP y, si todo está bien, entra al panel
const formulario = document.getElementById("formLogin");

formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault(); // evita que la página se recargue

    // 1. Datos del formulario como objeto: { email: "...", password: "..." } (usa el atributo name)
    const datos = Object.fromEntries(new FormData(formulario));

    // 2. Se envían a PHP en formato JSON
    const respuesta = await fetch("../modelo/iniciarsesion.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(datos)
    });

    // 3. PHP responde con JSON: { success, rol, nombre } o { success: false, message }
    const resultado = await respuesta.json();
    if (resultado.success) {
        localStorage.setItem("rol", resultado.rol);
        localStorage.setItem("nombre", resultado.nombre);
        window.location.href = "dashboard.html";
    } else {
        document.getElementById("mensajeError").textContent = resultado.message;
    }
});
