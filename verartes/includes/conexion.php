<?php
$host = "localhost";      // Servidor (generalmente localhost)
$usuario = "root";        // Usuario de la base de datos
$contrasena = "";         // Contraseña de la base de datos (por defecto vacío en XAMPP)
$base_de_datos = "verartes"; // Nombre de tu base de datos

$conexion = new mysqli($host, $usuario, $contrasena, $base_de_datos);

// Verificar conexión
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// Opcional: forzar caracteres UTF-8
$conexion->set_charset("utf8");
?>

