<?php
// Iniciar sesión
session_start();

// Verificar si el usuario ha iniciado sesión, si no, redirigir a la página de login
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// Obtener datos del usuario
$id_usuario = $_SESSION["id_usuario"] ?? 0;
$nombre_usuario = $_SESSION["nombre"] ?? '';
$apellido_usuario = $_SESSION["apellido"] ?? '';
$tipo_usuario = $_SESSION["tipo_usuario"] ?? 'cliente';

// Conexión a la base de datos
$db_host = "localhost";
$db_user = "root";
$db_password = "";
$db_name = "EVENTIFY";

$conn = new mysqli($db_host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Aplicar filtros si existen
$where_clause = "WHERE r.id_usuario = $id_usuario";

if (isset($_GET['estado']) && !empty($_GET['estado'])) {
    $estado = $conn->real_escape_string($_GET['estado']);
    $where_clause .= " AND r.estado = '$estado'";
}

if (isset($_GET['tipo_evento']) && !empty($_GET['tipo_evento'])) {
    $tipo_evento = $conn->real_escape_string($_GET['tipo_evento']);
    $where_clause .= " AND r.tipo_evento LIKE '%$tipo_evento%'";
}

if (isset($_GET['fecha']) && !empty($_GET['fecha'])) {
    $fecha = $conn->real_escape_string($_GET['fecha']);
    $year_month = explode('-', $fecha);
    $where_clause .= " AND YEAR(r.fecha_evento) = '{$year_month[0]}' AND MONTH(r.fecha_evento) = '{$year_month[1]}'";
}

// Consulta para obtener las reservaciones del usuario
$sql = "SELECT r.*, s.nombre as salon_nombre
        FROM reservaciones r
        JOIN salones s ON r.id_salon = s.id_salon
        $where_clause
        ORDER BY r.fecha_evento DESC";

$result = $conn->query($sql);

// Obtener tipos de eventos únicos para el filtro
$sql_tipos = "SELECT DISTINCT tipo_evento FROM reservaciones WHERE id_usuario = $id_usuario ORDER BY tipo_evento";
$result_tipos = $conn->query($sql_tipos);

$reservaciones = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $reservaciones[] = [
            'id' => $row['id_reservacion'],
            'salon' => $row['salon_nombre'],
            'fecha' => date('d/m/Y', strtotime($row['fecha_evento'])),
            'hora' => date('H:i', strtotime($row['hora_inicio'])),
            'invitados' => $row['num_invitados'],
            'estado' => $row['estado'],
            'tipo_evento' => $row['tipo_evento'],
            'precio' => number_format($row['precio_total'], 2),
            'fecha_reservacion' => date('d/m/Y', strtotime($row['fecha_reservacion'])),
            'comentarios' => $row['comentarios']
        ];
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Reservaciones - EVENTIFY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --primary-dark: #2980b9;
            --secondary-color: #2c3e50;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .navbar-brand {
            font-weight: 700;
            letter-spacing: 1px;
        }
        
        .navbar-dark {
            background-color: var(--secondary-color) !important;
        }
        
        .page-header {
            background-color: var(--secondary-color);
            color: white;
            padding: 40px 0;
            margin-bottom: 40px;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .reservacion-card {
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }
        
        .reservacion-card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
        }
        
        .reservacion-id {
            font-weight: 600;
        }
        
        .reservacion-estado {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .estado-confirmada {
            background-color: rgba(46, 204, 113, 0.15);
            color: var(--success-color);
        }
        
        .estado-pendiente {
            background-color: rgba(243, 156, 18, 0.15);
            color: var(--warning-color);
        }
        
        .estado-cancelada {
            background-color: rgba(231, 76, 60, 0.15);
            color: var(--danger-color);
        }
        
        .card-body {
            padding: 20px;
        }
        
        .reservacion-details {
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            margin-right: 25px;
            margin-bottom: 10px;
        }
        
        .detail-icon {
            margin-right: 8px;
            color: var(--primary-color);
        }
        
        .card-footer {
            background-color: #f8f9fa;
            border-top: 1px solid #eee;
            padding: 15px 20px;
        }
        
        .reservacion-price {
            font-weight: 700;
            font-size: 1.2rem;
            color: var(--secondary-color);
        }
        
        .filters-card {
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .filters-header {
            background-color: var(--primary-color);
            color: white;
            padding: 15px 20px;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .empty-icon {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 20px;
        }
        
        .user-dropdown {
            margin-left: 15px;
        }
        
        footer {
            background-color: var(--secondary-color);
            color: white;
            padding: 30px 0;
            margin-top: 50px;
        }
        
        .footer-links a {
            color: rgba(255, 255, 255, 0.7);
            margin: 0 10px;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-links a:hover {
            color: white;
        }
        
        .pagination {
            justify-content: center;
            margin-top: 30px;
        }
        
        .page-link {
            color: var(--primary-color);
        }
        
        .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        @media (max-width: 767px) {
            .reservacion-details {
                flex-direction: column;
            }
            
            .detail-item {
                margin-right: 0;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="#">EVENTIFY</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home"></i> Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="reservaciones.php"><i class="fas fa-calendar-plus"></i> Reservar</a></li>
                    <li class="nav-item"><a class="nav-link active" href="mis_reservaciones.php"><i class="fas fa-list-check"></i> Mis Reservaciones</a></li>
                    <?php if($tipo_usuario == 'admin'): ?>
                    <li class="nav-item"><a class="nav-link" href="admin_panel.php"><i class="fas fa-cogs"></i> Panel Admin</a></li>
                    <?php endif; ?>
                </ul>
                <div class="dropdown user-dropdown">
                    <button class="btn btn-outline-light dropdown-toggle" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($nombre_usuario . ' ' . $apellido_usuario); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                        <li><a class="dropdown-item" href="perfil.php"><i class="fas fa-user-edit"></i> Editar Perfil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    
    <header class="page-header">
        <div class="container text-center">
            <h1><i class="fas fa-list-check me-2"></i>Mis Reservaciones</h1>
            <p class="lead">Gestiona todas tus reservaciones desde este panel</p>
        </div>
    </header>
    
    <div class="container">
        <div class="row">
            <div class="col-lg-3">
                <div class="filters-card mb-4">
                    <div class="filters-header">
                        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filtros</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="mis_reservaciones.php">
                            <div class="mb-3">
                                <label class="form-label">Estado</label>
                                <select class="form-select" name="estado">
                                    <option value="">Todos</option>
                                    <option value="confirmada" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'confirmada') ? 'selected' : ''; ?>>Confirmadas</option>
                                    <option value="pendiente" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'pendiente') ? 'selected' : ''; ?>>Pendientes</option>
                                    <option value="cancelada" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'cancelada') ? 'selected' : ''; ?>>Canceladas</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Tipo de Evento</label>
                                <select class="form-select" name="tipo_evento">
                                    <option value="">Todos</option>
                                    <?php if ($result_tipos && $result_tipos->num_rows > 0): ?>
                                        <?php while($tipo = $result_tipos->fetch_assoc()): ?>
                                            <option value="<?php echo htmlspecialchars($tipo['tipo_evento']); ?>" <?php echo (isset($_GET['tipo_evento']) && $_GET['tipo_evento'] == $tipo['tipo_evento']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($tipo['tipo_evento']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <option value="boda">Bodas</option>
                                        <option value="cumpleaños">Cumpleaños</option>
                                        <option value="conferencia">Conferencias</option>
                                        <option value="otro">Otros</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Fecha</label>
                                <input type="month" class="form-control" name="fecha" value="<?php echo isset($_GET['fecha']) ? htmlspecialchars($_GET['fecha']) : ''; ?>">
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Aplicar Filtros</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-lightbulb me-2 text-warning"></i>Consejo rápido</h5>
                        <p class="card-text">Recuerda que puedes cancelar o modificar tus reservaciones hasta 48 horas antes del evento.</p>
                        <a href="#" class="btn btn-sm btn-outline-primary">Ver políticas completas</a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-9">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="h4 mb-0">Tus Reservaciones</h2>
                    <a href="reservaciones.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Nueva Reservación
                    </a>
                </div>
                
                <?php if(empty($reservaciones)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times empty-icon"></i>
                    <h3>No tienes reservaciones aún</h3>
                    <p class="text-muted mb-4">Parece que aún no has realizado ninguna reservación. ¡Es momento de planear tu próximo evento!</p>
                    <a href="reservaciones.php" class="btn btn-primary btn-lg">Hacer mi primera reservación</a>
                </div>
                <?php else: ?>
                    <?php foreach($reservaciones as $reserva): 
                        $estado_class = '';
                        $estado_icon = '';
                        
                        switch($reserva['estado']) {
                            case 'confirmada':
                                $estado_class = 'estado-confirmada';
                                $estado_icon = 'fa-check-circle';
                                break;
                            case 'pendiente':
                                $estado_class = 'estado-pendiente';
                                $estado_icon = 'fa-clock';
                                break;
                            case 'cancelada':
                                $estado_class = 'estado-cancelada';
                                $estado_icon = 'fa-times-circle';
                                break;
                        }
                    ?>
                    <div class="card reservacion-card">
                        <div class="card-header">
                            <span class="reservacion-id">#<?php echo $reserva['id']; ?> - <?php echo $reserva['tipo_evento']; ?></span>
                            <span class="reservacion-estado <?php echo $estado_class; ?>">
                                <i class="fas <?php echo $estado_icon; ?> me-1"></i>
                                <?php echo ucfirst($reserva['estado']); ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo $reserva['salon']; ?></h5>
                            <div class="reservacion-details">
                                <div class="detail-item">
                                    <span class="detail-icon"><i class="fas fa-calendar-day"></i></span>
                                    <span><?php echo $reserva['fecha']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-icon"><i class="fas fa-clock"></i></span>
                                    <span><?php echo $reserva['hora']; ?> hrs</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-icon"><i class="fas fa-users"></i></span>
                                    <span><?php echo $reserva['invitados']; ?> invitados</span>
                                </div>
                            </div>
                            
                            <?php if($reserva['estado'] != 'cancelada'): ?>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#detallesModal<?php echo $reserva['id']; ?>">
                                    <i class="fas fa-eye me-1"></i> Ver detalles
                                </button>
                                <?php if($reserva['estado'] == 'pendiente'): ?>
                                <a href="realizar_pago.php?id=<?php echo $reserva['id']; ?>" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-money-bill-wave me-1"></i> Pagar
                                </a>
                                <?php endif; ?>
                                <?php if($reserva['estado'] != 'confirmada'): ?>
                                <a href="modificar_reservacion.php?id=<?php echo $reserva['id']; ?>" class="btn btn-outline-warning btn-sm">
                                    <i class="fas fa-edit me-1"></i> Modificar
                                </a>
                                <?php else: ?>
                                <button type="button" class="btn btn-outline-warning btn-sm" disabled>
                                    <i class="fas fa-edit me-1"></i> Modificar
                                </button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelarModal<?php echo $reserva['id']; ?>">
                                    <i class="fas fa-times me-1"></i> Cancelar
                                </button>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-danger mt-3 mb-0">
                                <i class="fas fa-info-circle me-2"></i> Esta reservación ha sido cancelada.
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer d-flex justify-content-between align-items-center">
                            <span class="text-muted">Reservado el <?php echo $reserva['fecha_reservacion']; ?></span>
                            <span class="reservacion-price">$<?php echo $reserva['precio']; ?></span>
                        </div>
                    </div>
                    
                    <!-- Modal de detalles -->
                    <div class="modal fade" id="detallesModal<?php echo $reserva['id']; ?>" tabindex="-1" aria-labelledby="detallesModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="detallesModalLabel">Detalles de la Reservación #<?php echo $reserva['id']; ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Información del Evento</h6>
                                            <ul class="list-group list-group-flush mb-4">
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span>Tipo de Evento:</span>
                                                    <span class="fw-bold"><?php echo $reserva['tipo_evento']; ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span>Salón:</span>
                                                    <span class="fw-bold"><?php echo $reserva['salon']; ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span>Fecha:</span>
                                                    <span class="fw-bold"><?php echo $reserva['fecha']; ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span>Hora:</span>
                                                    <span class="fw-bold"><?php echo $reserva['hora']; ?> hrs</span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span>Invitados:</span>
                                                    <span class="fw-bold"><?php echo $reserva['invitados']; ?> personas</span>
                                                </li>
                                                <?php if (!empty($reserva['comentarios'])): ?>
                                                <li class="list-group-item">
                                                    <span class="d-block fw-bold mb-1">Comentarios:</span>
                                                    <span><?php echo nl2br(htmlspecialchars($reserva['comentarios'])); ?></span>
                                                </li>
                                                <?php endif; ?>
                                            </ul>
                                            
                                            <h6>Servicios Incluidos</h6>
                                            <ul class="list-group list-group-flush">
                                                <li class="list-group-item">
                                                    <i class="fas fa-check-circle text-success me-2"></i> Servicio de meseros
                                                </li>
                                                <li class="list-group-item">
                                                    <i class="fas fa-check-circle text-success me-2"></i> Equipo de sonido básico
                                                </li>
                                                <li class="list-group-item">
                                                    <i class="fas fa-check-circle text-success me-2"></i> Decoración estándar
                                                </li>
                                                <li class="list-group-item">
                                                    <i class="fas fa-times-circle text-danger me-2"></i> DJ (servicio adicional)
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Desglose de Costos</h6>
                                            <ul class="list-group list-group-flush mb-4">
                                                <?php
                                                // Ejemplo de cálculo de costos basado en el total
                                                $precio_total = floatval(str_replace(',', '', $reserva['precio']));
                                                $costo_salon = round($precio_total * 0.6, 2);
                                                $costo_comida = round($precio_total * 0.3, 2);
                                                $costo_decoracion = round($precio_total * 0.1, 2);
                                                ?>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span>Renta del salón:</span>
                                                    <span>$<?php echo number_format($costo_salon, 2); ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span>Servicio de comida (<?php echo $reserva['invitados']; ?> personas):</span>
                                                    <span>$<?php echo number_format($costo_comida, 2); ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span>Decoración:</span>
                                                    <span>$<?php echo number_format($costo_decoracion, 2); ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between fw-bold">
                                                    <span>Total:</span>
                                                    <span>$<?php echo $reserva['precio']; ?></span>
                                                </li>
                                            </ul>
                                            
                                            <h6>Estado del Pago</h6>
                                            <?php if($reserva['estado'] == 'confirmada'): ?>
                                            <div class="alert alert-success">
                                                <i class="fas fa-check-circle me-2"></i> Pago completo realizado
                                            </div>
                                            <?php elseif($reserva['estado'] == 'pendiente'): ?>
                                            <div class="alert alert-warning">
                                                <i class="fas fa-exclamation-circle me-2"></i> Se requiere pago del 50% para confirmar
                                            </div>
                                            <a href="realizar_pago.php?id=<?php echo $reserva['id']; ?>" class="btn btn-primary btn-sm">
                                                <i class="fas fa-money-bill-wave me-2"></i> Realizar pago
                                            </a>
                                            <?php else: ?>
                                            <div class="alert alert-danger">
                                                <i class="fas fa-times-circle me-2"></i> Reservación cancelada
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                    <a href="generar_pdf.php?id=<?php echo $reserva['id']; ?>" class="btn btn-primary" target="_blank">
                                        <i class="fas fa-file-pdf me-2"></i>Descargar PDF
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Modal de cancelación -->
                    <div class="modal fade" id="cancelarModal<?php echo $reserva['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header bg-danger text-white">
                                    <h5 class="modal-title">Cancelar Reservación</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <p>¿Estás seguro de que deseas cancelar tu reservación para <strong><?php echo $reserva['tipo_evento']; ?></strong> en <strong><?php echo $reserva['salon']; ?></strong> el día <strong><?php echo $reserva['fecha']; ?></strong>?</p>
                                    
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Importante:</strong> Las cancelaciones pueden estar sujetas a cargos según nuestra política:
                                        <ul class="mt-2 mb-0">
                                            <li>Más de 30 días antes: Reembolso del 90%</li>
                                            <li>Entre 15-30 días antes: Reembolso del 50%</li>
                                            <li>Menos de 15 días antes: Sin reembolso</li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No, mantener reservación</button>
                                    <form action="cancelar_reservacion.php" method="POST">
    <input type="hidden" name="id_reservacion" value="<?php echo $reserva['id']; ?>">
    <button type="submit" class="btn btn-danger">Sí, cancelar reservación</button>
</form>
</div>
</div>
</div>
<?php endforeach; ?>

<!-- Paginación simple si hay muchas reservaciones -->
<nav aria-label="Paginación de reservaciones">
    <ul class="pagination">
        <li class="page-item disabled">
            <a class="page-link" href="#" tabindex="-1" aria-disabled="true">Anterior</a>
        </li>
        <li class="page-item active"><a class="page-link" href="#">1</a></li>
        <li class="page-item"><a class="page-link" href="#">2</a></li>
        <li class="page-item"><a class="page-link" href="#">3</a></li>
        <li class="page-item">
            <a class="page-link" href="#">Siguiente</a>
        </li>
    </ul>
</nav>
<?php endif; ?>
</div>
</div>
</div>

<footer class="mt-5 py-4 bg-dark text-white">
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <h5>EVENTIFY</h5>
                <p>Tu plataforma para reservar los mejores salones para eventos.</p>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="footer-links">
                    <a href="quienes_somos.php">Quiénes Somos</a>
                    <a href="contacto.php">Contacto</a>
                    <a href="terminos.php">Términos y Condiciones</a>
                    <a href="privacidad.php">Política de Privacidad</a>
                </div>
                <p class="mt-3">© <?php echo date('Y'); ?> EVENTIFY. Todos los derechos reservados.</p>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>