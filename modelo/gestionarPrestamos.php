<?php
// API de préstamos: la llama controladores/prestamos.js con fetch y responde en JSON
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/prestamos.php';
require_once __DIR__ . '/pagos.php';

// 1. Permisos: hay que haber iniciado sesión; crear, editar y eliminar es solo del admin
$metodo = $_SERVER['REQUEST_METHOD'];
if (!isset($_SESSION['idAsociado']) || ($metodo !== 'GET' && $_SESSION['rol'] !== 'admin')) {
    echo json_encode(["success" => false, "message" => "No tienes permiso para esta acción"]);
    exit;
}

// 2. Datos enviados por el JS en el cuerpo de la petición (en GET vienen en la URL: $_GET)
$datos = json_decode(file_get_contents('php://input'), true);
$prestamos = new Prestamos();

// 3. Según el método: GET consulta, POST crea, PUT edita, DELETE elimina
try {
    // Regla: un préstamo que ya tiene pagos no se edita ni se elimina (se dañaría el saldo)
    if (($metodo === 'PUT' || $metodo === 'DELETE') && (new Pagos())->listarDelPrestamo($datos['idPrestamo'])) {
        throw new Exception("No se puede cambiar un préstamo que ya tiene pagos");
    }

    if ($metodo === 'GET' && isset($_GET['idPrestamo'])) {
        // Pagos de un préstamo (botón "Ver pagos"). Regla: el asociado solo ve los de sus préstamos
        $mios = array_column($prestamos->listarDelAsociado($_SESSION['idAsociado']), 'idPrestamo');
        if ($_SESSION['rol'] !== 'admin' && !in_array($_GET['idPrestamo'], $mios)) {
            throw new Exception("Ese préstamo no es tuyo");
        }
        $respuesta = ["success" => true, "pagos" => (new Pagos())->listarDelPrestamo($_GET['idPrestamo'])];

    } elseif ($metodo === 'GET') {
        // El admin ve todos los préstamos (con filtros); el asociado solo los suyos
        if ($_SESSION['rol'] === 'admin') {
            $lista = $prestamos->listar($_GET['documento'] ?? '', $_GET['desde'] ?? '', $_GET['hasta'] ?? '');
        } else {
            $lista = $prestamos->listarDelAsociado($_SESSION['idAsociado']);
        }
        $respuesta = ["success" => true, "rol" => $_SESSION['rol'], "prestamos" => $lista];

    } elseif ($metodo === 'POST') {
        $datos['idAsociado'] = $prestamos->buscarIdAsociado($datos['documento']);
        if (!$datos['idAsociado']) {
            throw new Exception("No existe un asociado con ese documento");
        }

        // Regla del club: máximo 3 préstamos sin pagar y 80 millones entre todos
        if ($prestamos->superaLimite($datos['idAsociado'], $datos['valorPrestamo'])) {
            throw new Exception("El asociado supera el límite del club: máximo 3 préstamos y 80 millones");
        }

        $prestamos->guardar($datos);
        $respuesta = ["success" => true, "message" => "Préstamo guardado"];

    } elseif ($metodo === 'PUT') {
        $datos['idAsociado'] = $prestamos->buscarIdAsociado($datos['documento']);
        if (!$datos['idAsociado']) {
            throw new Exception("No existe un asociado con ese documento");
        }
        // Misma regla del límite al editar (se puede haber subido el valor o cambiado de asociado).
        // Se pasa idPrestamo para que el préstamo que se edita no se cuente dos veces.
        if ($prestamos->superaLimite($datos['idAsociado'], $datos['valorPrestamo'], $datos['idPrestamo'])) {
            throw new Exception("El asociado supera el límite del club: máximo 3 préstamos y 80 millones");
        }
        $prestamos->editar($datos);
        $respuesta = ["success" => true, "message" => "Préstamo actualizado"];

    } elseif ($metodo === 'DELETE') {
        $prestamos->eliminar($datos['idPrestamo']);
        $respuesta = ["success" => true, "message" => "Préstamo eliminado"];
    }

    echo json_encode($respuesta);

} catch (Exception $e) {
    // Cualquier error (también los de MySQL) vuelve al JS como mensaje
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
