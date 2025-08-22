<?php
// Conexión a la base de datos
$db_host = "localhost";
$db_user = "root";
$db_password = "";
$db_name = "EVENTIFY";

$conn = new mysqli($db_host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Configurar la zona horaria
date_default_timezone_set('America/Mexico_City');

// Parámetros de entrada (opcional)
$start = isset($_GET['start']) ? $_GET['start'] : date('Y-m-d', strtotime('-1 month'));
$end = isset($_GET['end']) ? $_GET['end'] : date('Y-m-d', strtotime('+1 month'));

// Preparar la consulta para obtener las reservaciones 
$sql = "SELECT r.id_reservacion, r.fecha_evento, r.hora_inicio, r.hora_fin, 
        r.tipo_evento, s.nombre as salon_nombre, s.id_salon 
        FROM reservaciones r 
        INNER JOIN salones s ON r.id_salon = s.id_salon 
        WHERE r.estado != 'cancelada' AND r.fecha_evento BETWEEN ? AND ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $start, $end);
$stmt->execute();
$result = $stmt->get_result();

$events = array();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Crear eventos para el calendario
        $evento = array(
            'id' => $row['id_reservacion'],
            'title' => $row['tipo_evento'] . ' - ' . $row['salon_nombre'],
            'start' => $row['fecha_evento'] . 'T' . $row['hora_inicio'],
            'end' => $row['fecha_evento'] . 'T' . $row['hora_fin'],
            'allDay' => false,
            'backgroundColor' => getEventColor($row['id_salon']),
            'url' => 'javascript:void(0);' // No redirigir, solo mostrar información
        );
        
        array_push($events, $evento);
    }
}

// Generar colores basados en el ID del salón
function getEventColor($salonId) {
    $colors = [
        '#3788d8', // Azul (FullCalendar default)
        '#28a745', // Verde
        '#dc3545', // Rojo
        '#ffc107', // Amarillo
        '#6f42c1', // Morado
        '#fd7e14', // Naranja
        '#20c997'  // Verde azulado
    ];
    
    return $colors[$salonId % count($colors)];
}

// Devolver eventos en formato JSON
header('Content-Type: application/json');
echo json_encode($events);

$stmt->close();
$conn->close();
?>