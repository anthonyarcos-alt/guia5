<?php
// Configuración de conexión a la base de datos
define('DB_SERVER', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'tienda_db');

// Crear conexión
$conexion = new mysqli(DB_SERVER, DB_USER, DB_PASS, DB_NAME);

// Verificar la conexión
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

// Establecer el charset a utf8
$conexion->set_charset("utf8");

// Opcional: Para ver si la conexión fue exitosa (descomenta para pruebas)
// echo "Conexión exitosa a la base de datos";
?>
