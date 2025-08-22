<?php
// procesar_reservacion.php - Procesa el formulario de reservación

// Iniciar sesión
session_start();

// Verificar si el usuario ha iniciado sesión
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    // Redirigir a la página de login con un mensaje
    header("location: login.php?msg=login_required");
    exit;
}

// Verificar si se envió el formulario
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("location: reservaciones.php");
    exit;
}

// Conexión a la base de datos
$db_host = "localhost";
$db_user = "root";
$db_password = "";
$db_name = "EVENTIFY";

$conn = new mysqli($db_host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Recoger los datos del formulario
$id_usuario = $_SESSION["id_usuario"];
$id_salon = $_POST["id_salon"];
$fecha_evento = $_POST["fecha_evento"];
$hora_inicio = $_POST["hora_inicio"];
$hora_fin = $_POST["hora_fin"];
$num_invitados = $_POST["num_invitados"];
$tipo_evento = $_POST["tipo_evento"];
$comentarios = $_POST["comentarios"];

// Validar que el salón existe y está disponible
$sql_salon = "SELECT precio, capacidad FROM salones WHERE id_salon = ? AND disponible = 1";
$stmt_salon = $conn->prepare($sql_salon);
$stmt_salon->bind_param("i", $id_salon);
$stmt_salon->execute();
$result_salon = $stmt_salon->get_result();

if ($result_salon->num_rows == 0) {
    // El salón no existe o no está disponible
    $_SESSION["error_msg"] = "El salón seleccionado no está disponible.";
    header("location: reservaciones.php");
    exit;
}

$salon = $result_salon->fetch_assoc();

// Validar que el número de invitados no exceda la capacidad
if ($num_invitados > $salon["capacidad"]) {
    $_SESSION["error_msg"] = "El número de invitados excede la capacidad del salón.";
    header("location: reservaciones.php");
    exit;
}

// Validar que la fecha no esté ya reservada
$sql_check = "SELECT id_reservacion FROM reservaciones 
              WHERE id_salon = ? AND fecha_evento = ? AND 
              ((hora_inicio <= ? AND hora_fin > ?) OR
               (hora_inicio < ? AND hora_fin >= ?) OR
               (hora_inicio >= ? AND hora_fin <= ?))
              AND estado != 'cancelada'";
              
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("isssssss", 
    $id_salon, $fecha_evento, 
    $hora_fin, $hora_inicio, 
    $hora_inicio, $hora_fin, 
    $hora_inicio, $hora_fin);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows > 0) {
    $_SESSION["error_msg"] = "Ya existe una reservación para ese salón en la fecha y horario seleccionados.";
    header("location: reservaciones.php");
    exit;
}

// Calcular precio total
$precio_total = $salon["precio"];

// Procesar servicios adicionales si fueron seleccionados
$servicios_seleccionados = isset($_POST["servicios"]) ? $_POST["servicios"] : array();

// Iniciar transacción
$conn->begin_transaction();

try {
    // Insertar la reservación
    $sql_reserva = "INSERT INTO reservaciones (id_usuario, id_salon, fecha_evento, hora_inicio, 
                   hora_fin, num_invitados, tipo_evento, precio_total, comentarios, estado) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')";
                   
    $stmt_reserva = $conn->prepare($sql_reserva);
    $stmt_reserva->bind_param("iisssisss", 
        $id_usuario, $id_salon, $fecha_evento, $hora_inicio, 
        $hora_fin, $num_invitados, $tipo_evento, $precio_total, $comentarios);
    
    $stmt_reserva->execute();
    $id_reservacion = $conn->insert_id;
    
    // Procesar servicios adicionales
    if (!empty($servicios_seleccionados)) {
        foreach ($servicios_seleccionados as $id_servicio) {
            // Obtener precio del servicio
            $sql_servicio = "SELECT precio FROM servicios_adicionales WHERE id_servicio = ?";
            $stmt_servicio = $conn->prepare($sql_servicio);
            $stmt_servicio->bind_param("i", $id_servicio);
            $stmt_servicio->execute();
            $result_servicio = $stmt_servicio->get_result();
            
            if ($result_servicio->num_rows > 0) {
                $servicio = $result_servicio->fetch_assoc();
                $precio_servicio = $servicio["precio"];
                
                // Añadir servicio a la reservación
                $sql_add_servicio = "INSERT INTO reservacion_servicios (id_reservacion, id_servicio, cantidad, precio_total) 
                                     VALUES (?, ?, 1, ?)";
                $stmt_add_servicio = $conn->prepare($sql_add_servicio);
                $stmt_add_servicio->bind_param("iid", $id_reservacion, $id_servicio, $precio_servicio);
                $stmt_add_servicio->execute();
                
                // Actualizar precio total de la reservación
                $precio_total += $precio_servicio;
            }
        }
        
        // Actualizar el precio total en la reservación
        $sql_update_precio = "UPDATE reservaciones SET precio_total = ? WHERE id_reservacion = ?";
        $stmt_update_precio = $conn->prepare($sql_update_precio);
        $stmt_update_precio->bind_param("di", $precio_total, $id_reservacion);
        $stmt_update_precio->execute();
    }
    
    // Confirmar transacción
    $conn->commit();
    
    // Redirigir a la página de pago
    header("location: realizar_pago.php?id=" . $id_reservacion);
    exit;
    
} catch (Exception $e) {
    // Revertir en caso de error
    $conn->rollback();
    $_SESSION["error_msg"] = "Error al procesar la reservación: " . $e->getMessage();
    header("location: reservaciones.php");
    exit;
}

$conn->close();
?>