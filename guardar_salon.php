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

// Verificar que sea una solicitud POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

// Verificar que se recibió un ID válido
if (!isset($_POST['id_salon']) || empty($_POST['id_salon'])) {
    echo json_encode(['success' => false, 'message' => 'ID de salón no proporcionado']);
    exit();
}

$id_salon = $_POST['id_salon'];

// Obtener datos del formulario
$nombre = trim($_POST['nombre']);
$descripcion = trim($_POST['descripcion']);
$capacidad = (int)$_POST['capacidad'];
$precio = (float)$_POST['precio'];
$disponible = isset($_POST['disponible']) ? 1 : 0;
$wifi = isset($_POST['wifi']) ? 1 : 0;
$estacionamiento = isset($_POST['estacionamiento']) ? 1 : 0;
$catering = isset($_POST['catering']) ? 1 : 0;
$aire_acondicionado = isset($_POST['aire_acondicionado']) ? 1 : 0;
$proyector = isset($_POST['proyector']) ? 1 : 0;
$sonido = isset($_POST['sonido']) ? 1 : 0;

// Validar datos
if (empty($nombre) || empty($descripcion) || $capacidad <= 0 || $precio <= 0) {
    echo json_encode(['success' => false, 'message' => 'Por favor, completa todos los campos requeridos correctamente']);
    exit();
}

// Actualizar información del salón
$sql_update = "UPDATE salones SET 
               nombre = ?, 
               descripcion = ?, 
               capacidad = ?, 
               precio = ?, 
               disponible = ?, 
               wifi = ?, 
               estacionamiento = ?, 
               catering = ?, 
               aire_acondicionado = ?, 
               proyector = ?, 
               sonido = ? 
               WHERE id_salon = ?";

$stmt_update = $conn->prepare($sql_update);
$stmt_update->bind_param("ssdiiiiiiiii", $nombre, $descripcion, $capacidad, $precio, $disponible, $wifi, $estacionamiento, $catering, $aire_acondicionado, $proyector, $sonido, $id_salon);

$response = ['success' => false, 'message' => ''];

if ($stmt_update->execute()) {
    $response['success'] = true;
    $response['message'] = 'Información del salón actualizada correctamente';
    
    // Procesar imagen si se subió una nueva
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
        $target_dir = "imagenes/salones/";
        
        // Crear el directorio si no existe
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
        $new_filename = "salon_" . $id_salon . "_" . time() . "." . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        // Verificar si es una imagen real
        $check = getimagesize($_FILES['imagen']['tmp_name']);
        if ($check !== false) {
            // Intentar subir el archivo
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $target_file)) {
                // Actualizar ruta de imagen en la base de datos
                $sql_img = "UPDATE salones SET imagen = ? WHERE id_salon = ?";
                $stmt_img = $conn->prepare($sql_img);
                $stmt_img->bind_param("si", $target_file, $id_salon);
                
                if ($stmt_img->execute()) {
                    $response['message'] .= " La imagen se ha actualizado correctamente.";
                } else {
                    $response['message'] .= " Error al actualizar la imagen en la base de datos.";
                }
            } else {
                $response['message'] .= " Error al subir la imagen al servidor.";
            }
        } else {
            $response['message'] .= " El archivo subido no es una imagen válida.";
        }
    }
} else {
    $response['message'] = 'Error al actualizar la información: ' . $conn->error;
}

// Devolver respuesta en formato JSON
echo json_encode($response);
?>