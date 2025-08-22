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
if (!isset($_POST['id_usuario']) || !isset($_POST['activo'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit();
}

// Obtener los datos
$id_usuario = (int)$_POST['id_usuario'];
$activo = (int)$_POST['activo'];

// Validar el ID del usuario
if ($id_usuario <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID de usuario inválido']);
    exit();
}

// No permitir desactivar al propio usuario
if ($id_usuario === $_SESSION['id_usuario'] && $activo === 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No puede desactivar su propia cuenta']);
    exit();
}

// Actualizar el estado en la base de datos
$sql = "UPDATE usuarios SET activo = ? WHERE id_usuario = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $activo, $id_usuario);

$response = ['success' => false];

if ($stmt->execute()) {
    $response = [
        'success' => true,
        'message' => $activo ? 'Usuario activado correctamente' : 'Usuario desactivado correctamente'
    ];
} else {
    $response = [
        'success' => false,
        'message' => 'Error al cambiar el estado: ' . $conn->error
    ];
}

// Devolver respuesta JSON
header('Content-Type: application/json');
echo json_encode($response);
?>