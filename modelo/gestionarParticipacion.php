<?php
// El asociado de la sesión se inscribe (POST) o se retira (DELETE) de una actividad
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/actividades.php';

// 1. Permisos: hay que haber iniciado sesión
if (!isset($_SESSION['idAsociado'])) {
    echo json_encode(["success" => false, "message" => "Inicia sesión para participar"]);
    exit;
}

// 2. Datos enviados por el JS: { idActividad }
$metodo = $_SERVER['REQUEST_METHOD'];
$datos = json_decode(file_get_contents('php://input'), true);
$actividades = new Actividades();

// 3. POST inscribe, DELETE retira
try {
    if ($metodo === 'POST') {
        $actividades->participar($datos['idActividad'], $_SESSION['idAsociado']);
        $respuesta = ["success" => true, "message" => "Te inscribiste en la actividad"];
    } elseif ($metodo === 'DELETE') {
        $actividades->retirarse($datos['idActividad'], $_SESSION['idAsociado']);
        $respuesta = ["success" => true, "message" => "Ya no participas en la actividad"];
    }

    echo json_encode($respuesta);

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
