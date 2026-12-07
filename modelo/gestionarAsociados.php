<?php
// API de asociados (solo admin): la llama controladores/listaAsociados.js con fetch y responde en JSON
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/asociados.php';
require_once __DIR__ . '/prestamos.php';

// 1. Permisos: solo el administrador
if (($_SESSION['rol'] ?? '') !== 'admin') {
    echo json_encode(["success" => false, "message" => "Solo el administrador puede gestionar asociados"]);
    exit;
}

// 2. Datos enviados por el JS en el cuerpo de la petición (en GET vienen en la URL: $_GET)
$metodo = $_SERVER['REQUEST_METHOD'];
$datos = json_decode(file_get_contents('php://input'), true);
$asociados = new Asociados();

// 3. Según el método: GET consulta, POST crea, PUT edita, DELETE elimina
try {
    if ($metodo === 'GET') {
        $lista = $asociados->listar($_GET['documento'] ?? '', $_GET['genero'] ?? '', $_GET['ciudad'] ?? '');
        // idAsociadoSesion: para que el admin no vea activo el botón de eliminarse a sí mismo
        $respuesta = ["success" => true, "idAsociadoSesion" => $_SESSION['idAsociado'], "asociados" => $lista];

    } elseif ($metodo === 'POST') {
        $asociados->guardar($datos);
        $respuesta = ["success" => true, "message" => "Asociado guardado"];

    } elseif ($metodo === 'PUT') {
        // Regla: el admin no se puede quitar a sí mismo el rol (se quedaría sin acceso)
        if ($datos['idAsociado'] == $_SESSION['idAsociado'] && $datos['rol'] !== 'admin') {
            throw new Exception("No puedes quitarte el rol de administrador");
        }
        $asociados->editar($datos);
        $respuesta = ["success" => true, "message" => "Asociado actualizado"];

    } elseif ($metodo === 'DELETE') {
        // Reglas: no eliminarse a sí mismo ni a quien tiene préstamos (MySQL borraría sus préstamos y pagos)
        if ($datos['idAsociado'] == $_SESSION['idAsociado']) {
            throw new Exception("No puedes eliminar tu propia cuenta");
        }
        if ((new Prestamos())->listarDelAsociado($datos['idAsociado'])) {
            throw new Exception("No se puede eliminar: el asociado tiene préstamos");
        }
        $asociados->eliminar($datos['idAsociado']);
        $respuesta = ["success" => true, "message" => "Asociado eliminado"];
    }

    echo json_encode($respuesta);

} catch (Exception $e) {
    // 23000 = MySQL no deja repetir el documento ni el email
    $mensaje = $e->getCode() == 23000 ? "Ya existe un asociado con ese documento o email" : $e->getMessage();
    echo json_encode(["success" => false, "message" => $mensaje]);
}
