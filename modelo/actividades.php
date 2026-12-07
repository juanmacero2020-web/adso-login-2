<?php
require_once __DIR__ . '/../config/conexion.php';

// Consultas SQL de las tablas actividades y actividades_asociado (participantes)
class Actividades
{
    private $conexion;

    public function __construct()
    {
        $this->conexion = (new Conexion())->conectar();
    }

    // Lista de actividades. Los filtros vacíos no se aplican.
    // "participantes" cuenta los inscritos; "participo" es 1 si el asociado de la sesión está inscrito.
    public function listar($idAsociado, $nombre, $municipio, $anio)
    {
        $sql = "SELECT ac.*,
                       (SELECT COUNT(*) FROM actividades_asociado aa
                        WHERE aa.idActividad = ac.idActividad) AS participantes,
                       (SELECT COUNT(*) FROM actividades_asociado aa
                        WHERE aa.idActividad = ac.idActividad AND aa.idAsociado = :idAsociado) AS participo
                FROM actividades ac
                WHERE 1 = 1";
        $parametros = [':idAsociado' => $idAsociado];

        if ($nombre !== '') {
            $sql .= " AND ac.nombreActividad LIKE :nombre";
            $parametros[':nombre'] = "%$nombre%";
        }
        if ($municipio !== '') {
            $sql .= " AND ac.municipio = :municipio";
            $parametros[':municipio'] = $municipio;
        }
        if ($anio !== '') {
            $sql .= " AND YEAR(ac.fechaEvento) = :anio";
            $parametros[':anio'] = $anio;
        }
        $sql .= " ORDER BY ac.fechaEvento";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    // Reparto del recaudo: 50% para el club y el otro 50% en partes iguales entre los participantes
    public function reparto($idActividad)
    {
        $consulta = $this->conexion->prepare("SELECT totalRecaudado FROM actividades WHERE idActividad = :idActividad");
        $consulta->execute([':idActividad' => $idActividad]);
        $total = $consulta->fetchColumn();

        $consulta = $this->conexion->prepare(
            "SELECT a.nombres, a.apellidos
             FROM actividades_asociado aa
             INNER JOIN asociados a ON a.idAsociado = aa.idAsociado
             WHERE aa.idActividad = :idActividad
             ORDER BY a.apellidos, a.nombres"
        );
        $consulta->execute([':idActividad' => $idActividad]);
        $participantes = $consulta->fetchAll();

        $mitad = $total / 2;
        return [
            'total' => $total,
            'fondoClub' => $mitad,
            'paraParticipantes' => $mitad,
            'porAsociado' => count($participantes) > 0 ? round($mitad / count($participantes), 2) : 0,
            'participantes' => $participantes
        ];
    }

    public function guardar($datos)
    {
        $sql = "INSERT INTO actividades (nombreActividad, fechaEvento, municipio, totalRecaudado)
                VALUES (:nombreActividad, :fechaEvento, :municipio, :totalRecaudado)";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':nombreActividad' => $datos['nombreActividad'],
            ':fechaEvento' => $datos['fechaEvento'],
            ':municipio' => $datos['municipio'],
            ':totalRecaudado' => $datos['totalRecaudado']
        ]);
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
    }

    public function eliminar($idActividad)
    {
        $consulta = $this->conexion->prepare("DELETE FROM actividades WHERE idActividad = :idActividad");
        $consulta->execute([':idActividad' => $idActividad]);
    }

    // Inscribe al asociado (la tabla no deja inscribir dos veces al mismo)
    public function participar($idActividad, $idAsociado)
    {
        $consulta = $this->conexion->prepare("INSERT INTO actividades_asociado (idActividad, idAsociado) VALUES (:idActividad, :idAsociado)");
        $consulta->execute([':idActividad' => $idActividad, ':idAsociado' => $idAsociado]);
    }

    public function retirarse($idActividad, $idAsociado)
    {
        $consulta = $this->conexion->prepare("DELETE FROM actividades_asociado WHERE idActividad = :idActividad AND idAsociado = :idAsociado");
        $consulta->execute([':idActividad' => $idActividad, ':idAsociado' => $idAsociado]);
    }
}
