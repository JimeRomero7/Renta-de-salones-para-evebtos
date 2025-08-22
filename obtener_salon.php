<?php
// Iniciar sesión
session_start();

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit();
}

// Incluir el archivo de configuración
require_once 'config.php';

// Verificar si se proporcionó un ID de salón
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de salón no proporcionado']);
    exit();
}

$id_salon = $_GET['id'];

// Obtener datos del salón
$sql = "SELECT * FROM salones WHERE id_salon = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_salon);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'No se encontró el salón especificado']);
    exit();
}

$salon = $result->fetch_assoc();

// Devolver los datos en formato JSON
echo json_encode(['success' => true, 'salon' => $salon]);
?>