// Registro: lee el formulario, lo envía a PHP y muestra la respuesta
const formulario = document.getElementById("formRegistro");
const mensaje = document.getElementById("mensajeRegistro");

formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault(); // evita que la página se recargue

    // 1. Datos del formulario como objeto (usa el atributo name de cada campo)
    const datos = Object.fromEntries(new FormData(formulario));
    if (datos.password !== datos.confirmPassword) {
        mensaje.textContent = "Las contraseñas no coinciden";
        return;
    }

    // 2. Se envían a PHP en formato JSON
    const respuesta = await fetch("../modelo/guardarAsociado.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(datos)
    });

    // 3. Se muestra lo que respondió PHP
    const resultado = await respuesta.json();
    mensaje.textContent = resultado.message;
    if (resultado.success) {
        formulario.reset();
    }
});
