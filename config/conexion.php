<?php
// Hora de Colombia para las fechas (fecha de los pagos y estado de los préstamos)
date_default_timezone_set('America/Bogota');

// Abre la conexión con la base de datos club_acerias. La usan todas las clases del modelo.
class Conexion
{
    public function conectar()
    {
        return new PDO("mysql:host=localhost;dbname=club_acerias;charset=utf8mb4", "root", "", [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // si el SQL falla, lanza un error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // cada fila llega como ['columna' => valor]
        ]);
    }
}
