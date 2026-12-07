<?php
require_once __DIR__ . '/../config/conexion.php';

// Consultas SQL de la tabla pagos_cuotas (abonos a los préstamos)
class Pagos
{
    private $conexion;

    public function __construct()
    {
        $this->conexion = (new Conexion())->conectar();
    }

    // La fecha del pago siempre es la de hoy
    public function guardar($datos)
    {
        $sql = "INSERT INTO pagos_cuotas (valorCuota, fechaPago, metodoPago, idPrestamo)
                VALUES (:valorCuota, :fechaPago, :metodoPago, :idPrestamo)";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':valorCuota' => $datos['valorCuota'],
            ':fechaPago' => date('Y-m-d'),
            ':metodoPago' => $datos['metodoPago'],
            ':idPrestamo' => $datos['idPrestamo']
        ]);
    }

    // Pagos de un préstamo, del más antiguo al más reciente
    public function listarDelPrestamo($idPrestamo)
    {
        $consulta = $this->conexion->prepare("SELECT * FROM pagos_cuotas WHERE idPrestamo = :idPrestamo ORDER BY fechaPago, idPago");
        $consulta->execute([':idPrestamo' => $idPrestamo]);
        return $consulta->fetchAll();
    }
}
