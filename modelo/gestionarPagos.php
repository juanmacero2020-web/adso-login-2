<?php
// API de pagos: la llama controladores/pagos.js con fetch y responde en JSON
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/prestamos.php';
require_once __DIR__ . '/pagos.php';

// 1. Permisos: hay que haber iniciado sesión
if (!isset($_SESSION['idAsociado'])) {
    echo json_encode(["success" => false, "message" => "Inicia sesión para ver tus pagos"]);
    exit;
}

// 2. Datos enviados por el JS
$metodo = $_SERVER['REQUEST_METHOD'];
$datos = json_decode(file_get_contents('php://input'), true);

// 3. GET: préstamos del asociado para elegir a cuál abonar. POST: guarda el abono.
try {
    if ($metodo === 'GET') {
        $respuesta = [
            "success" => true,
            "documento" => $_SESSION['documento'],
            "prestamos" => (new Prestamos())->listarDelAsociado($_SESSION['idAsociado'])
        ];
    } elseif ($metodo === 'POST') {
        // Reglas: solo se abona a un préstamo propio y sin pasar del saldo
        $misPrestamos = array_column((new Prestamos())->listarDelAsociado($_SESSION['idAsociado']), null, 'idPrestamo');
        $prestamo = $misPrestamos[$datos['idPrestamo']] ?? null; // null si el préstamo no es suyo
        if (!$prestamo) {
            throw new Exception("Ese préstamo no es tuyo");
        }
        // El abono debe ser un número mayor que cero (el JS lo pide, pero aquí se revisa por si envían otro valor)
        if (!is_numeric($datos['valorCuota']) || $datos['valorCuota'] <= 0) {
            throw new Exception("El abono debe ser mayor que cero");
        }
        if ($datos['valorCuota'] > $prestamo['saldo']) {
            throw new Exception("El abono no puede ser mayor al saldo pendiente");
        }

        (new Pagos())->guardar($datos);
        $respuesta = ["success" => true, "message" => "Abono registrado"];
    }

    echo json_encode($respuesta);

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
