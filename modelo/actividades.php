<?php
require_once __DIR__ . '/../config/conexion.php';

class Actividades
{
    private $conexion;

    public function __construct()
    {
        $this->conexion = (new Conexion())->conectar();
    }

    // Lista de actividades con filtros opcionales: nombre (contiene), municipio y año.
    // Cada fila trae cuantos asociados participan y si el asociado de la sesion ya se inscribio.
    public function obtenerActividades($idAsociado, $filtros = [])
    {
        $condiciones = [];
        $parametros = [':idAsociado' => $idAsociado];

        if (!empty($filtros['nombre'])) {
            $condiciones[] = "ac.nombreActividad LIKE :nombre";
            $parametros[':nombre'] = '%' . $filtros['nombre'] . '%';
        }
        if (!empty($filtros['municipio'])) {
            $condiciones[] = "ac.municipio = :municipio";
            $parametros[':municipio'] = $filtros['municipio'];
        }
        if (!empty($filtros['anio'])) {
            $condiciones[] = "YEAR(ac.fechaEvento) = :anio";
            $parametros[':anio'] = $filtros['anio'];
        }

        $sql = "SELECT ac.idActividad, ac.nombreActividad, ac.fechaEvento, ac.municipio, ac.totalRecaudado,
                       (SELECT COUNT(*) FROM actividades_asociado aa
                        WHERE aa.idActividad = ac.idActividad) AS participantes,
                       (SELECT COUNT(*) FROM actividades_asociado aa
                        WHERE aa.idActividad = ac.idActividad AND aa.idAsociado = :idAsociado) AS participo
                FROM actividades ac";
        if ($condiciones) {
            $sql .= " WHERE " . implode(" AND ", $condiciones);
        }
        $sql .= " ORDER BY ac.fechaEvento ASC";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    public function obtenerActividad($idActividad)
    {
        $consulta = $this->conexion->prepare("SELECT * FROM actividades WHERE idActividad = :idActividad");
        $consulta->execute([':idActividad' => $idActividad]);
        return $consulta->fetch();
    }

    // Asociados inscritos en una actividad (tabla actividades_asociado)
    public function obtenerParticipantes($idActividad)
    {
        $sql = "SELECT a.idAsociado, a.documento, a.nombres, a.apellidos
                FROM actividades_asociado aa
                INNER JOIN asociados a ON a.idAsociado = aa.idAsociado
                WHERE aa.idActividad = :idActividad
                ORDER BY a.apellidos ASC, a.nombres ASC";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([':idActividad' => $idActividad]);
        return $consulta->fetchAll();
    }

    // Reparto del recaudo: 50% para el fondo del club y el otro 50% en partes iguales entre los participantes
    public function obtenerReparto($idActividad)
    {
        $actividad = $this->obtenerActividad($idActividad);
        if (!$actividad) {
            return false;
        }
        $participantes = $this->obtenerParticipantes($idActividad);
        $cantidad = count($participantes);

        $total = (float) $actividad['totalRecaudado'];
        $fondoClub = round($total * 0.5, 2);
        $paraParticipantes = round($total - $fondoClub, 2);
        $porAsociado = $cantidad > 0 ? round($paraParticipantes / $cantidad, 2) : 0;

        return [
            'actividad' => $actividad,
            'totalRecaudado' => $total,
            'fondoClub' => $fondoClub,
            'paraParticipantes' => $paraParticipantes,
            'porAsociado' => $porAsociado,
            'participantes' => $participantes
        ];
    }

    public function participa($idActividad, $idAsociado)
    {
        $consulta = $this->conexion->prepare(
            "SELECT 1 FROM actividades_asociado WHERE idActividad = :idActividad AND idAsociado = :idAsociado"
        );
        $consulta->execute([':idActividad' => $idActividad, ':idAsociado' => $idAsociado]);
        return (bool) $consulta->fetchColumn();
    }

    public function participar($idActividad, $idAsociado)
    {
        $consulta = $this->conexion->prepare(
            "INSERT INTO actividades_asociado (idActividad, idAsociado) VALUES (:idActividad, :idAsociado)"
        );
        return $consulta->execute([':idActividad' => $idActividad, ':idAsociado' => $idAsociado]);
    }

    public function dejarDeParticipar($idActividad, $idAsociado)
    {
        $consulta = $this->conexion->prepare(
            "DELETE FROM actividades_asociado WHERE idActividad = :idActividad AND idAsociado = :idAsociado"
        );
        $consulta->execute([':idActividad' => $idActividad, ':idAsociado' => $idAsociado]);
        return $consulta->rowCount() > 0;
    }

    public function guardar($datos)
    {
        $sql = "INSERT INTO actividades (nombreActividad, fechaEvento, municipio, totalRecaudado)
                VALUES (:nombreActividad, :fechaEvento, :municipio, :totalRecaudado)";
        $consulta = $this->conexion->prepare($sql);
        return $consulta->execute([
            ':nombreActividad' => $datos['nombreActividad'],
            ':fechaEvento' => $datos['fechaEvento'],
            ':municipio' => $datos['municipio'],
            ':totalRecaudado' => $datos['totalRecaudado']
        ]);
    }

    public function eliminar($idActividad)
    {
        $sql = "DELETE FROM actividades WHERE idActividad = :idActividad";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([':idActividad' => $idActividad]);
        return $consulta->rowCount() > 0;
    }

    public function editar($datos)
    {
        $sql = "UPDATE actividades
                SET nombreActividad = :nombreActividad, fechaEvento = :fechaEvento,
                    municipio = :municipio, totalRecaudado = :totalRecaudado
                WHERE idActividad = :idActividad";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':nombreActividad' => $datos['nombreActividad'],
            ':fechaEvento' => $datos['fechaEvento'],
            ':municipio' => $datos['municipio'],
            ':totalRecaudado' => $datos['totalRecaudado'],
            ':idActividad' => $datos['idActividad']
        ]);

        if ($consulta->rowCount() > 0) {
            return true; // Se actualizo al menos una fila
        }

        // rowCount() es 0 si los datos no cambiaron: comprobamos que la actividad exista
        $verificar = $this->conexion->prepare("SELECT 1 FROM actividades WHERE idActividad = :idActividad");
        $verificar->execute([':idActividad' => $datos['idActividad']]);
        return (bool) $verificar->fetchColumn();
    }
}
