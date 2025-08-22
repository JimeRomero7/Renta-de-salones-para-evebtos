<?php
// cancelar_reservacion.php - Procesa la cancelación de una reservación
// Iniciar sesión
session_start();
// Verificar si el usuario ha iniciado sesión
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}
// Verificar si se envió el formulario
if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["id_reservacion"])) {
    header("location: mis_reservaciones.php");
    exit;
}
// Obtener id de la reservación a cancelar
$id_reservacion = intval($_POST["id_reservacion"]);
$id_usuario = $_SESSION["id_usuario"];
// Conexión a la base de datos
$db_host = "localhost";
$db_user = "root";
$db_password = "";
$db_name = "EVENTIFY";
$conn = new mysqli($db_host, $db_user, $db_password, $db_name);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
// Verificar que la reservación pertenece al usuario
$sql_check = "SELECT id_reservacion, estado, fecha_evento FROM reservaciones 
              WHERE id_reservacion = ? AND id_usuario = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("ii", $id_reservacion, $id_usuario);
$stmt_check->execute();
$result = $stmt_check->get_result();
if ($result->num_rows == 0) {
    $_SESSION["error_msg"] = "La reservación no existe o no pertenece a tu cuenta.";
    header("location: mis_reservaciones.php");
    exit;
}
$reservacion = $result->fetch_assoc();
// Verificar si ya está cancelada
if ($reservacion["estado"] == "cancelada") {
    $_SESSION["error_msg"] = "Esta reservación ya ha sido cancelada anteriormente.";
    header("location: mis_reservaciones.php");
    exit;
}
// Verificar la política de cancelación (si estamos a más de 15 días del evento)
$fecha_evento = new DateTime($reservacion["fecha_evento"]);
$hoy = new DateTime();
$intervalo = $hoy->diff($fecha_evento);
$dias_faltantes = $intervalo->days;

// Determinar si hay penalización por cancelación tardía
$mensaje_adicional = "";
if ($fecha_evento < $hoy) {
    // El evento ya pasó
    $_SESSION["error_msg"] = "No se puede cancelar una reservación de un evento que ya pasó.";
    header("location: mis_reservaciones.php");
    exit;
} elseif ($dias_faltantes < 15) {
    // Cancelación con menos de 15 días de anticipación
    $mensaje_adicional = " Ten en cuenta que aplica una penalización por cancelación con menos de 15 días de anticipación.";
}

// Actualizar el estado de la reservación a "cancelada"
$sql_update = "UPDATE reservaciones SET estado = 'cancelada', comentarios = CONCAT(IFNULL(comentarios, ''), ' | Cancelado el " . date('Y-m-d H:i:s') . "') 
              WHERE id_reservacion = ?";
$stmt_update = $conn->prepare($sql_update);
$stmt_update->bind_param("i", $id_reservacion);

if ($stmt_update->execute()) {
    // Registrar la cancelación en el historial o en una tabla de log si es necesario
    // (Esto podría ser una funcionalidad adicional que podrías implementar)
    
    $_SESSION["success_msg"] = "Tu reservación ha sido cancelada correctamente." . $mensaje_adicional;
} else {
    $_SESSION["error_msg"] = "Ha ocurrido un error al cancelar tu reservación. Por favor, inténtalo de nuevo.";
}

// Cerrar la conexión y redirigir
$stmt_check->close();
$stmt_update->close();
$conn->close();
header("location: mis_reservaciones.php");
exit;
?>