<?php
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'itic_hub';

// Crear conexión utilizando el objeto mysqli
$conn = new mysqli($host, $user, $password, $database);

// Comprobar errores de conexión
if ($conn->connect_error) {
    die("Error de conexión a la base de datos: " . $conn->connect_error);
}

// Establecer charset UTF-8
$conn->set_charset("utf8mb4");
?>