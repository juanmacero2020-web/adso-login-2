<?php
// Registro público (registro.html): cualquiera puede crear su cuenta de asociado
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/asociados.php';

// Datos enviados por controladores/asociados.js (formulario de registro.html)
$datos = json_decode(file_get_contents('php://input'), true);
// Quien se registra solo puede ser asociado (nunca admin)
$datos['rol'] = 'asociado';

try {
    (new Asociados())->guardar($datos);
    echo json_encode(["success" => true, "message" => "Cuenta creada. Ya puedes iniciar sesión"]);
} catch (Exception $e) {
    // 23000 = MySQL no deja repetir el documento ni el email
    $mensaje = $e->getCode() == 23000 ? "Ya existe un asociado con ese documento o email" : $e->getMessage();
    echo json_encode(["success" => false, "message" => $mensaje]);
}
