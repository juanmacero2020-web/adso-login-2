<?php
// API de actividades: la llama controladores/actividades.js con fetch y responde en JSON
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/actividades.php';

// 1. Permisos: hay que haber iniciado sesión; crear, editar y eliminar es solo del admin
$metodo = $_SERVER['REQUEST_METHOD'];
if (!isset($_SESSION['idAsociado']) || ($metodo !== 'GET' && $_SESSION['rol'] !== 'admin')) {
    echo json_encode(["success" => false, "message" => "No tienes permiso para esta acción"]);
    exit;
}

// 2. Datos enviados por el JS en el cuerpo de la petición (en GET vienen en la URL: $_GET)
$datos = json_decode(file_get_contents('php://input'), true);
$actividades = new Actividades();

// 3. Según el método: GET consulta, POST crea, PUT edita, DELETE elimina
try {
    if ($metodo === 'GET' && isset($_GET['idActividad'])) {
        // Reparto de una actividad (botón del gráfico)
        $respuesta = ["success" => true, "reparto" => $actividades->reparto($_GET['idActividad'])];

    } elseif ($metodo === 'GET') {
        $lista = $actividades->listar($_SESSION['idAsociado'], $_GET['nombre'] ?? '', $_GET['municipio'] ?? '', $_GET['anio'] ?? '');
        $respuesta = ["success" => true, "rol" => $_SESSION['rol'], "actividades" => $lista];

    } elseif ($metodo === 'POST') {
        $actividades->guardar($datos);
        $respuesta = ["success" => true, "message" => "Actividad guardada"];

    } elseif ($metodo === 'PUT') {
        $actividades->editar($datos);
        $respuesta = ["success" => true, "message" => "Actividad actualizada"];

    } elseif ($metodo === 'DELETE') {
        $actividades->eliminar($datos['idActividad']);
        $respuesta = ["success" => true, "message" => "Actividad eliminada"];
    }

    echo json_encode($respuesta);

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
