<?php
// Nuevo: el asociado que inicio sesion se inscribe (POST) o se retira (DELETE) de una actividad.
// Guarda en la tabla actividades_asociado. Misma estructura que gestionarActividades.php.
session_start();
header('Content-Type: application/json; charset=UTF-8');

function leerDatos() {
    $datos = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datos) || json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        throw new Exception("Datos inválidos: " . json_last_error_msg());
    }
    return $datos;
}

function validarId($id) {
    $idActividad = filter_var($id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    if ($idActividad === false) {
        http_response_code(400);
        throw new Exception("ID de actividad inválido");
    }
    return $idActividad;
}

try {
    if (!isset($_SESSION['documento'], $_SESSION['rol'], $_SESSION['idAsociado'])) {
        http_response_code(401);
        throw new Exception("Inicia sesión para participar en actividades");
    }

    $metodo = $_SERVER['REQUEST_METHOD'];
    if (!in_array($metodo, ['POST', 'DELETE'], true)) {
        http_response_code(405);
        throw new Exception("Método HTTP no permitido");
    }

    require_once __DIR__ . '/actividades.php';
    $actividades = new Actividades();

    $idActividad = validarId(leerDatos()['idActividad'] ?? null);
    $idAsociado = $_SESSION['idAsociado'];

    $actividad = $actividades->obtenerActividad($idActividad);
    if (!$actividad) {
        http_response_code(404);
        throw new Exception("No se encontró la actividad");
    }

    if ($metodo === 'POST') {
        // La tabla no tiene llave unica: se revisa aqui para no inscribir dos veces al mismo asociado
        if ($actividades->participa($idActividad, $idAsociado)) {
            http_response_code(409);
            throw new Exception("Ya participas en esta actividad");
        }
        $actividades->participar($idActividad, $idAsociado);
        $resultado = [
            "success" => true,
            "message" => "Ahora participas en \"" . $actividad['nombreActividad'] . "\""
        ];
        http_response_code(201);
    } else {
        if (!$actividades->dejarDeParticipar($idActividad, $idAsociado)) {
            http_response_code(404);
            throw new Exception("No estabas inscrito en esta actividad");
        }
        $resultado = [
            "success" => true,
            "message" => "Ya no participas en \"" . $actividad['nombreActividad'] . "\""
        ];
        http_response_code(200);
    }

    echo json_encode($resultado);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error en la base de datos: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    $codigo = http_response_code();
    if (!$codigo || $codigo === 200) {
        http_response_code(400);
    }
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
