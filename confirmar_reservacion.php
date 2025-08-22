<?php
// Iniciar sesión
session_start();

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Incluir el archivo de configuración
require_once 'config.php';

// Verificar si se proporcionó un ID de reservación
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_reservaciones.php");
    exit();
}

$id_reservacion = $_GET['id'];

// Verificar que la reservación exista y esté en estado "pendiente"
$sql_check = "SELECT r.*, 
              CONCAT(u.nombre, ' ', u.apellido) as cliente, u.email,
              s.nombre as salon
              FROM reservaciones r
              JOIN usuarios u ON r.id_usuario = u.id_usuario
              JOIN salones s ON r.id_salon = s.id_salon
              WHERE r.id_reservacion = ? AND r.estado = 'pendiente'";

$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("i", $id_reservacion);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows === 0) {
    // La reservación no existe o no está en estado pendiente
    $_SESSION['error'] = "No se encontró la reservación o ya ha sido procesada.";
    header("Location: admin_reservaciones.php");
    exit();
}

$reservacion = $result_check->fetch_assoc();

// Actualizar el estado de la reservación a "confirmada"
$sql_update = "UPDATE reservaciones SET estado = 'confirmada' WHERE id_reservacion = ?";
$stmt_update = $conn->prepare($sql_update);
$stmt_update->bind_param("i", $id_reservacion);

if ($stmt_update->execute()) {
    // Enviar email de confirmación al cliente
    $to = $reservacion['email'];
    $subject = "Confirmación de Reservación #" . $id_reservacion . " - EVENTIFY";
    
    $message = "
    <html>
    <head>
        <title>Confirmación de Reservación</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #2C3E50; color: white; padding: 15px; text-align: center; }
            .content { padding: 20px; border: 1px solid #ddd; border-top: none; }
            .footer { font-size: 12px; text-align: center; margin-top: 20px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>EVENTIFY - Confirmación de Reservación</h2>
            </div>
            <div class='content'>
                <p>Estimado(a) <strong>{$reservacion['cliente']}</strong>,</p>
                
                <p>Nos complace informarle que su reservación para el evento <strong>{$reservacion['tipo_evento']}</strong> 
                en nuestro salón <strong>{$reservacion['salon']}</strong> ha sido <strong>confirmada</strong>.</p>
                
                <p><strong>Detalles de la reservación:</strong></p>
                <ul>
                    <li>Número de reservación: #{$id_reservacion}</li>
                    <li>Tipo de evento: {$reservacion['tipo_evento']}</li>
                    <li>Salón: {$reservacion['salon']}</li>
                    <li>Fecha: " . date('d/m/Y', strtotime($reservacion['fecha_evento'])) . "</li>
                    <li>Horario: " . date('H:i', strtotime($reservacion['hora_inicio'])) . " - " . 
                    date('H:i', strtotime($reservacion['hora_fin'])) . "</li>
                    <li>Número de invitados: {$reservacion['num_invitados']}</li>
                </ul>
                
                <p>Si tiene alguna pregunta o necesita realizar cambios en su reservación, no dude en contactarnos
                respondiendo a este correo o llamando a nuestro número de atención al cliente.</p>
                
                <p>Agradecemos su confianza y esperamos que disfrute de su evento.</p>
                
                <p>Saludos cordiales,<br>
                El equipo de EVENTIFY</p>
            </div>
            <div class='footer'>
                <p>Este es un correo automático, por favor no responda a este mensaje.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Headers para enviar email en formato HTML
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: EVENTIFY <no-reply@eventify.com>" . "\r\n";
    
    // Enviar email
    mail($to, $subject, $message, $headers);
    
    // Registrar la acción en el log del sistema (si existe esa funcionalidad)
    // log_activity($_SESSION['id_usuario'], 'Confirmó la reservación #' . $id_reservacion);
    
    // Redireccionar con mensaje de éxito
    $_SESSION['success'] = "La reservación #" . $id_reservacion . " ha sido confirmada exitosamente y se ha enviado un correo de confirmación al cliente.";
    header("Location: ver_reservacion.php?id=" . $id_reservacion);
    exit();
} else {
    // Error al actualizar
    $_SESSION['error'] = "Hubo un error al confirmar la reservación. Por favor, inténtelo nuevamente.";
    header("Location: ver_reservacion.php?id=" . $id_reservacion);
    exit();
}
?>