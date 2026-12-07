<?php
require_once __DIR__ . '/../config/conexion.php';

// Consultas SQL de la tabla asociados
class Asociados
{
    private $conexion;

    public function __construct()
    {
        $this->conexion = (new Conexion())->conectar();
    }

    // Lista de asociados. Los filtros vacíos no se aplican.
    // También cuenta sus préstamos y sus actividades.
    public function listar($documento, $genero, $ciudad)
    {
        $sql = "SELECT a.idAsociado, a.documento, a.nombres, a.apellidos, a.fechaNacimiento, a.genero,
                       a.direccionResidencia, a.ciudad, a.telefono, a.email, a.rol,
                       (SELECT COUNT(*) FROM prestamos p WHERE p.idAsociado = a.idAsociado) AS prestamos,
                       (SELECT COUNT(*) FROM actividades_asociado aa WHERE aa.idAsociado = a.idAsociado) AS actividades
                FROM asociados a
                WHERE 1 = 1";
        $parametros = [];

        if ($documento !== '') {
            $sql .= " AND a.documento = :documento";
            $parametros[':documento'] = $documento;
        }
        if ($genero !== '') {
            $sql .= " AND a.genero = :genero";
            $parametros[':genero'] = $genero;
        }
        if ($ciudad !== '') {
            $sql .= " AND a.ciudad = :ciudad";
            $parametros[':ciudad'] = $ciudad;
        }
        $sql .= " ORDER BY a.apellidos, a.nombres";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    // La usa iniciarsesion.php para revisar el email y la contraseña
    public function buscarPorEmail($email)
    {
        $consulta = $this->conexion->prepare("SELECT * FROM asociados WHERE email = :email");
        $consulta->execute([':email' => $email]);
        return $consulta->fetch();
    }

    // La contraseña nunca se guarda tal cual: se guarda cifrada con password_hash()
    public function guardar($datos)
    {
        $sql = "INSERT INTO asociados (documento, nombres, apellidos, fechaNacimiento, genero,
                                       direccionResidencia, ciudad, telefono, email, passwordHash, rol)
                VALUES (:documento, :nombres, :apellidos, :fechaNacimiento, :genero,
                        :direccionResidencia, :ciudad, :telefono, :email, :passwordHash, :rol)";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':documento' => $datos['documento'],
            ':nombres' => $datos['nombres'],
            ':apellidos' => $datos['apellidos'],
            ':fechaNacimiento' => $datos['fechaNacimiento'],
            ':genero' => $datos['genero'],
            ':direccionResidencia' => $datos['direccionResidencia'],
            ':ciudad' => $datos['ciudad'],
            ':telefono' => $datos['telefono'],
            ':email' => $datos['email'],
            ':passwordHash' => password_hash($datos['password'], PASSWORD_DEFAULT),
            ':rol' => $datos['rol']
        ]);
    }

    public function editar($datos)
    {
        $sql = "UPDATE asociados
                SET documento = :documento, nombres = :nombres, apellidos = :apellidos,
                    fechaNacimiento = :fechaNacimiento, genero = :genero,
                    direccionResidencia = :direccionResidencia, ciudad = :ciudad,
                    telefono = :telefono, email = :email, rol = :rol
                WHERE idAsociado = :idAsociado";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':documento' => $datos['documento'],
            ':nombres' => $datos['nombres'],
            ':apellidos' => $datos['apellidos'],
            ':fechaNacimiento' => $datos['fechaNacimiento'],
            ':genero' => $datos['genero'],
            ':direccionResidencia' => $datos['direccionResidencia'],
            ':ciudad' => $datos['ciudad'],
            ':telefono' => $datos['telefono'],
            ':email' => $datos['email'],
            ':rol' => $datos['rol'],
            ':idAsociado' => $datos['idAsociado']
        ]);

        // La contraseña solo cambia si el admin escribió una nueva
        if ($datos['password'] !== '') {
            $consulta = $this->conexion->prepare("UPDATE asociados SET passwordHash = :passwordHash WHERE idAsociado = :idAsociado");
            $consulta->execute([
                ':passwordHash' => password_hash($datos['password'], PASSWORD_DEFAULT),
                ':idAsociado' => $datos['idAsociado']
            ]);
        }
    }

    public function eliminar($idAsociado)
    {
        $consulta = $this->conexion->prepare("DELETE FROM asociados WHERE idAsociado = :idAsociado");
        $consulta->execute([':idAsociado' => $idAsociado]);
    }
}
