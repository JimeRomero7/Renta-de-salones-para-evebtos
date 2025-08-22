<?php
// Incluir el archivo de configuración
require_once 'config.php';

/**
 * Obtiene el total de reservaciones
 * @return int Total de reservaciones
 */
function obtenerTotalReservaciones() {
    global $conn;
    $sql = "SELECT COUNT(*) as total FROM reservaciones";
    $result = $conn->query($sql);
    return $result->fetch_assoc()['total'];
}

/**
 * Calcula el incremento porcentual de reservaciones respecto al mes anterior
 * @return float Porcentaje de incremento
 */
function obtenerIncrementoReservaciones() {
    global $conn;
    
    // Mes actual
    $sql_actual = "SELECT COUNT(*) as total FROM reservaciones 
                   WHERE MONTH(fecha_reservacion) = MONTH(CURRENT_DATE())
                   AND YEAR(fecha_reservacion) = YEAR(CURRENT_DATE())";
    $result_actual = $conn->query($sql_actual);
    $total_actual = $result_actual->fetch_assoc()['total'];
    
    // Mes anterior
    $sql_anterior = "SELECT COUNT(*) as total FROM reservaciones 
                     WHERE MONTH(fecha_reservacion) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))
                     AND YEAR(fecha_reservacion) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))";
    $result_anterior = $conn->query($sql_anterior);
    $total_anterior = $result_anterior->fetch_assoc()['total'];
    
    // Calcular incremento
    if ($total_anterior > 0) {
        return round((($total_actual - $total_anterior) / $total_anterior) * 100, 1);
    } else {
        return 100; // Si no había reservaciones el mes anterior, el incremento es del 100%
    }
}

/**
 * Obtiene el total de salones
 * @return int Total de salones
 */
function obtenerTotalSalones() {
    global $conn;
    $sql = "SELECT COUNT(*) as total FROM salones";
    $result = $conn->query($sql);
    return $result->fetch_assoc()['total'];
}

/**
 * Obtiene el total de usuarios (clientes)
 * @return int Total de usuarios
 */
function obtenerTotalUsuarios() {
    global $conn;
    $sql = "SELECT COUNT(*) as total FROM usuarios WHERE tipo_usuario = 'cliente'";
    $result = $conn->query($sql);
    return $result->fetch_assoc()['total'];
}

/**
 * Calcula el incremento porcentual de usuarios respecto al mes anterior
 * @return float Porcentaje de incremento
 */
function obtenerIncrementoUsuarios() {
    global $conn;
    
    // Mes actual
    $sql_actual = "SELECT COUNT(*) as total FROM usuarios 
                   WHERE tipo_usuario = 'cliente'
                   AND MONTH(fecha_registro) = MONTH(CURRENT_DATE())
                   AND YEAR(fecha_registro) = YEAR(CURRENT_DATE())";
    $result_actual = $conn->query($sql_actual);
    $total_actual = $result_actual->fetch_assoc()['total'];
    
    // Mes anterior
    $sql_anterior = "SELECT COUNT(*) as total FROM usuarios 
                     WHERE tipo_usuario = 'cliente'
                     AND MONTH(fecha_registro) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))
                     AND YEAR(fecha_registro) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))";
    $result_anterior = $conn->query($sql_anterior);
    $total_anterior = $result_anterior->fetch_assoc()['total'];
    
    // Calcular incremento
    if ($total_anterior > 0) {
        return round((($total_actual - $total_anterior) / $total_anterior) * 100, 1);
    } else {
        return 100; // Si no había usuarios el mes anterior, el incremento es del 100%
    }
}

/**
 * Obtiene el total de ingresos de reservaciones confirmadas
 * @return float Total de ingresos
 */
function obtenerTotalIngresos() {
    global $conn;
    $sql = "SELECT SUM(precio_total) as total FROM reservaciones WHERE estado = 'confirmada'";
    $result = $conn->query($sql);
    $total = $result->fetch_assoc()['total'];
    return $total ?: 0;
}

/**
 * Calcula el incremento porcentual de ingresos respecto al mes anterior
 * @return float Porcentaje de incremento
 */
function obtenerIncrementoIngresos() {
    global $conn;
    
    // Mes actual
    $sql_actual = "SELECT SUM(precio_total) as total FROM reservaciones 
                   WHERE estado = 'confirmada'
                   AND MONTH(fecha_reservacion) = MONTH(CURRENT_DATE())
                   AND YEAR(fecha_reservacion) = YEAR(CURRENT_DATE())";
    $result_actual = $conn->query($sql_actual);
    $total_actual = $result_actual->fetch_assoc()['total'] ?: 0;
    
    // Mes anterior
    $sql_anterior = "SELECT SUM(precio_total) as total FROM reservaciones 
                     WHERE estado = 'confirmada'
                     AND MONTH(fecha_reservacion) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))
                     AND YEAR(fecha_reservacion) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))";
    $result_anterior = $conn->query($sql_anterior);
    $total_anterior = $result_anterior->fetch_assoc()['total'] ?: 0;
    
    // Calcular incremento
    if ($total_anterior > 0) {
        return round((($total_actual - $total_anterior) / $total_anterior) * 100, 1);
    } else {
        return $total_actual > 0 ? 100 : 0; // Si no había ingresos el mes anterior, el incremento es del 100%
    }
}

/**
 * Obtiene las reservaciones más recientes
 * @param int $limit Número de reservaciones a obtener
 * @return mysqli_result Resultado de la consulta
 */
function obtenerReservacionesRecientes($limit = 5) {
    global $conn;
    $sql = "SELECT r.id_reservacion, CONCAT(u.nombre, ' ', u.apellido) as cliente, 
            s.nombre as salon, r.fecha_evento, r.estado
            FROM reservaciones r
            JOIN usuarios u ON r.id_usuario = u.id_usuario
            JOIN salones s ON r.id_salon = s.id_salon
            ORDER BY r.fecha_reservacion DESC 
            LIMIT " . $limit;
    return $conn->query($sql);
}

/**
 * Obtiene la lista de salones
 * @param int $limit Número de salones a obtener
 * @return mysqli_result Resultado de la consulta
 */
function obtenerSalones($limit = 5) {
    global $conn;
    $sql = "SELECT id_salon, nombre, capacidad, precio, disponible
            FROM salones
            ORDER BY nombre
            LIMIT " . $limit;
    return $conn->query($sql);
}

/**
 * Obtiene los próximos eventos
 * @param int $limit Número de eventos a obtener
 * @return mysqli_result Resultado de la consulta
 */
function obtenerProximosEventos($limit = 5) {
    global $conn;
    $sql = "SELECT r.id_reservacion, r.tipo_evento as nombre_evento, r.fecha_evento,
            DATEDIFF(r.fecha_evento, CURDATE()) as dias_restantes
            FROM reservaciones r
            WHERE r.fecha_evento >= CURDATE() AND r.estado = 'confirmada'
            ORDER BY r.fecha_evento ASC
            LIMIT " . $limit;
    return $conn->query($sql);
}