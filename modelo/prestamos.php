<?php
require_once __DIR__ . '/../config/conexion.php';

// Consultas SQL de la tabla prestamos
class Prestamos
{
    const TASA_INTERES = 1;          // 1% mensual, fijo para todos los préstamos
    const MAXIMO_PRESTAMOS = 3;      // préstamos sin pagar que puede tener un asociado
    const MAXIMO_VALOR = 80000000;   // suma máxima de esos préstamos

    // Parte común de las consultas: datos del préstamo, nombre del asociado y lo que ya pagó
    const CONSULTA = "SELECT p.*, a.documento, CONCAT(a.nombres, ' ', a.apellidos) AS asociado,
                             (SELECT COALESCE(SUM(pc.valorCuota), 0) FROM pagos_cuotas pc
                              WHERE pc.idPrestamo = p.idPrestamo) AS totalPagado
                      FROM prestamos p
                      INNER JOIN asociados a ON a.idAsociado = p.idAsociado";

    private $conexion;

    public function __construct()
    {
        $this->conexion = (new Conexion())->conectar();
    }

    // Todos los préstamos (admin). Los filtros vacíos no se aplican.
    public function listar($documento, $desde, $hasta)
    {
        $sql = self::CONSULTA . " WHERE 1 = 1";
        $parametros = [];

        if ($documento !== '') {
            $sql .= " AND a.documento = :documento";
            $parametros[':documento'] = $documento;
        }
        if ($desde !== '') {
            $sql .= " AND p.fechaPrestamo >= :desde";
            $parametros[':desde'] = $desde;
        }
        if ($hasta !== '') {
            $sql .= " AND p.fechaPrestamo <= :hasta";
            $parametros[':hasta'] = $hasta;
        }
        $sql .= " ORDER BY p.fechaPrestamo DESC";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($parametros);
        return array_map([$this, 'calcular'], $consulta->fetchAll());
    }

    // Solo los préstamos de un asociado
    public function listarDelAsociado($idAsociado)
    {
        $consulta = $this->conexion->prepare(self::CONSULTA . " WHERE p.idAsociado = :idAsociado ORDER BY p.fechaPrestamo DESC");
        $consulta->execute([':idAsociado' => $idAsociado]);
        return array_map([$this, 'calcular'], $consulta->fetchAll());
    }

    // Agrega a cada préstamo: valor de la cuota, saldo, cuotas pagadas, próximo pago y estado.
    // Interés simple: total a pagar = valor + (valor x 1% x número de cuotas)
    private function calcular($p)
    {
        $totalPagar = $p['valorPrestamo'] * (1 + $p['tasaInteres'] / 100 * $p['numeroCuotas']);
        $p['valorCuota'] = round($totalPagar / $p['numeroCuotas'], 2);
        $p['saldo'] = max(0, round($totalPagar - $p['totalPagado'], 2));
        // + 0.01 para que los centavos del redondeo no hagan perder una cuota
        $p['cuotasPagadas'] = min($p['numeroCuotas'], (int) floor(($p['totalPagado'] + 0.01) / $p['valorCuota']));

        // Cada mes que pasa desde la fecha del préstamo vence una cuota
        $fecha = new DateTime($p['fechaPrestamo']);
        $tiempo = $fecha->diff(new DateTime('today'));
        $meses = $tiempo->invert ? 0 : $tiempo->y * 12 + $tiempo->m;
        $cuotasVencidas = min($p['numeroCuotas'], $meses);

        if ($p['saldo'] == 0) {
            $p['estado'] = 'Pagado';
            $p['proximoPago'] = null;
        } else {
            $p['estado'] = $p['cuotasPagadas'] < $cuotasVencidas ? 'En mora' : 'Al día';
            $p['proximoPago'] = $fecha->modify('+' . ($p['cuotasPagadas'] + 1) . ' months')->format('Y-m-d');
        }
        return $p;
    }

    // Regla del club: máximo 3 préstamos sin pagar y 80 millones entre todos.
    // Al editar se envía $idPrestamo para no contar el préstamo que se está cambiando (se cuenta con su valor nuevo).
    public function superaLimite($idAsociado, $valorNuevo, $idPrestamo = 0)
    {
        $activos = array_filter($this->listarDelAsociado($idAsociado),
            fn($p) => $p['estado'] !== 'Pagado' && $p['idPrestamo'] != $idPrestamo);
        $deuda = array_sum(array_column($activos, 'valorPrestamo'));
        return count($activos) >= self::MAXIMO_PRESTAMOS || $deuda + $valorNuevo > self::MAXIMO_VALOR;
    }

    // El admin escribe la cédula; la tabla prestamos guarda el idAsociado
    public function buscarIdAsociado($documento)
    {
        $consulta = $this->conexion->prepare("SELECT idAsociado FROM asociados WHERE documento = :documento");
        $consulta->execute([':documento' => $documento]);
        return $consulta->fetchColumn();
    }

    public function guardar($datos)
    {
        $sql = "INSERT INTO prestamos (valorPrestamo, tasaInteres, numeroCuotas, fechaPrestamo, idAsociado)
                VALUES (:valorPrestamo, :tasaInteres, :numeroCuotas, :fechaPrestamo, :idAsociado)";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':valorPrestamo' => $datos['valorPrestamo'],
            ':tasaInteres' => self::TASA_INTERES,
            ':numeroCuotas' => $datos['numeroCuotas'],
            ':fechaPrestamo' => $datos['fechaPrestamo'],
            ':idAsociado' => $datos['idAsociado']
        ]);
    }

    public function editar($datos)
    {
        $sql = "UPDATE prestamos
                SET valorPrestamo = :valorPrestamo, numeroCuotas = :numeroCuotas,
                    fechaPrestamo = :fechaPrestamo, idAsociado = :idAsociado
                WHERE idPrestamo = :idPrestamo";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':valorPrestamo' => $datos['valorPrestamo'],
            ':numeroCuotas' => $datos['numeroCuotas'],
            ':fechaPrestamo' => $datos['fechaPrestamo'],
            ':idAsociado' => $datos['idAsociado'],
            ':idPrestamo' => $datos['idPrestamo']
        ]);
    }

    public function eliminar($idPrestamo)
    {
        $consulta = $this->conexion->prepare("DELETE FROM prestamos WHERE idPrestamo = :idPrestamo");
        $consulta->execute([':idPrestamo' => $idPrestamo]);
    }
}
