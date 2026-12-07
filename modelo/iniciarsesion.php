<?php
// Inicio de sesión: revisa email y contraseña y guarda los datos del asociado en $_SESSION
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/asociados.php';

// Datos enviados por controladores/login.js: { email, password }
$datos = json_decode(file_get_contents('php://input'), true);
$asociado = (new Asociados())->buscarPorEmail($datos['email']);

// password_verify compara la contraseña escrita con la cifrada en la base de datos
if ($asociado && password_verify($datos['password'], $asociado['passwordHash'] ?? '')) {
    // $_SESSION queda guardada en el servidor: las demás APIs la leen para saber quién es
    $_SESSION['idAsociado'] = $asociado['idAsociado'];
    $_SESSION['documento'] = $asociado['documento'];
    $_SESSION['rol'] = $asociado['rol'];

    echo json_encode([
        "success" => true,
        "rol" => $asociado['rol'],
        "nombre" => $asociado['nombres'] . " " . $asociado['apellidos']
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Email o contraseña incorrectos"]);
}
