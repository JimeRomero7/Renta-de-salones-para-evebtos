<?php
// Iniciar sesión
session_start();

// Mostrar información de depuración sobre la sesión
echo "<h1>Diagnóstico de Sesión</h1>";
echo "<p>ID de Sesión: " . session_id() . "</p>";
echo "<p>Ruta de almacenamiento de sesiones: " . session_save_path() . "</p>";
echo "<p>Nombre de la cookie de sesión: " . session_name() . "</p>";

echo "<h2>Variables de Sesión:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<p><a href='login.php'>Ir a Login</a> | <a href='index.php'>Ir a Index</a></p>";
?>