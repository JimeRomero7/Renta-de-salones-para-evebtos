<?php
// Iniciar sesión
session_start();

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] != 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No tiene permisos para realizar esta acción']);
    exit();
}

// Incluir archivo de configuración
require_once 'config.php';

// Verificar si se recibieron los datos necesarios
if (!isset($_POST['id_salon']) || !isset($_POST['disponible'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit();
}

// Obtener los datos
$id_salon = (int)$_POST['id_salon'];
$disponible = (int)$_POST['disponible'];

// Validar el ID del salón
if ($id_salon <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID de salón inválido']);
    exit();
}

// Actualizar la disponibilidad en la base de datos
$sql = "UPDATE salones SET disponible = ? WHERE id_salon = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $disponible, $id_salon);

$response = ['success' => false];

if ($stmt->execute()) {
    $response = [
        'success' => true,
        'message' => $disponible ? 'Salón activado correctamente' : 'Salón desactivado correctamente'
    ];
} else {
    $response = [
        'success' => false,
        'message' => 'Error al cambiar la disponibilidad: ' . $conn->error
    ];
}

// Devolver respuesta JSON
header('Content-Type: application/json');
echo json_encode($response);
?>