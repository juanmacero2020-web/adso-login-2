<?php
require_once __DIR__ . '/../config/conexion.php';

// Nuevo: modelo de pagos (abonos a prestamos), con la misma forma que la clase Actividades
class Pagos
{
    // Metodos aceptados: son los mismos valores del ENUM metodoPago de la tabla pagos_cuotas
    const METODOS_PAGO = ['Efectivo', 'Transferencia', 'PSE'];

    private $conexion;

    public function __construct()
    {
        $this->conexion = (new Conexion())->conectar();
    }

    public function guardar($datos)
    {
        $sql = "INSERT INTO pagos_cuotas (valorCuota, fechaPago, metodoPago, idPrestamo)
                VALUES (:valorCuota, :fechaPago, :metodoPago, :idPrestamo)";
        $consulta = $this->conexion->prepare($sql);
        return $consulta->execute([
            ':valorCuota' => $datos['valorCuota'],
            ':fechaPago' => $datos['fechaPago'],
            ':metodoPago' => $datos['metodoPago'],
            ':idPrestamo' => $datos['idPrestamo']
        ]);
    }

    // Nuevo: valor y fecha de cada cuota pagada de un prestamo, de la mas antigua a la mas reciente
    public function obtenerPagosPrestamo($idPrestamo)
    {
        $sql = "SELECT idPago, valorCuota, fechaPago, metodoPago
                FROM pagos_cuotas
                WHERE idPrestamo = :idPrestamo
                ORDER BY fechaPago ASC, idPago ASC";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([':idPrestamo' => $idPrestamo]);
        return $consulta->fetchAll();
    }
}
