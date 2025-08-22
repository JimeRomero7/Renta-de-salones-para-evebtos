<?php
// config.php - Archivo de configuración de la base de datos
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');  // Por defecto en XAMPP no tiene contraseña
define('DB_NAME', 'EVENTIFY');  // Asegúrate que sea exactamente como se creó

// Intentar conectar a la base de datos MySQL
$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Verificar la conexión
if ($conn === false) {
    die("ERROR: No se pudo conectar a la base de datos. " . mysqli_connect_error());
}

// Configurar el conjunto de caracteres de la conexión
mysqli_set_charset($conn, "utf8mb4");
?>