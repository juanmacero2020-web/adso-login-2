<?php
// Cierra la sesión: borra los datos guardados en $_SESSION
session_start();
session_destroy();

header('Content-Type: application/json; charset=UTF-8');
echo json_encode(["success" => true]);
