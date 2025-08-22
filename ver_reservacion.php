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

// Obtener información de la reservación
$sql = "SELECT r.*, 
        CONCAT(u.nombre, ' ', u.apellido) as cliente, u.email, u.telefono,
        s.nombre as salon, s.capacidad, s.ubicacion
        FROM reservaciones r
        JOIN usuarios u ON r.id_usuario = u.id_usuario
        JOIN salones s ON r.id_salon = s.id_salon
        WHERE r.id_reservacion = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_reservacion);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: admin_reservaciones.php");
    exit();
}

$reservacion = $result->fetch_assoc();

// Obtener los servicios de la reservación
$sql_servicios = "SELECT s.nombre, s.precio
                 FROM reservacion_servicios rs
                 JOIN servicios_adicionales s ON rs.id_servicio = s.id_servicio
                 WHERE rs.id_reservacion = ?";

$stmt_servicios = $conn->prepare($sql_servicios);
$stmt_servicios->bind_param("i", $id_reservacion);
$stmt_servicios->execute();
$result_servicios = $stmt_servicios->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Reservación - EVENTIFY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .sidebar {
            background-color: #2C3E50;
            min-height: 100vh;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 10px 20px;
            margin-bottom: 5px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }
        .sidebar .nav-link i {
            margin-right: 10px;
        }
        .content-section {
            padding: 20px;
        }
        .card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .reservation-status {
            font-size: 1.1rem;
            padding: 5px 15px;
            border-radius: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2 col-md-3 sidebar p-0">
                <div class="d-flex flex-column p-3">
                    <h4 class="text-center mb-4">EVENTIFY</h4>
                    <span class="text-center mb-4">Panel de Administrador</span>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a href="dashboard.php" class="nav-link">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_reservaciones.php" class="nav-link active">
                                <i class="bi bi-calendar-event"></i> Reservaciones
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_salones.php" class="nav-link">
                                <i class="bi bi-building"></i> Salones
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_usuarios.php" class="nav-link">
                                <i class="bi bi-people"></i> Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_servicios.php" class="nav-link">
                                <i class="bi bi-box-seam"></i> Servicios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_config.php" class="nav-link">
                                <i class="bi bi-gear"></i> Configuración
                            </a>
                        </li>
                        <li class="nav-item mt-5">
                            <a href="logout.php" class="nav-link">
                                <i class="bi bi-box-arrow-left"></i> Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-10 col-md-9">
                <div class="content-section">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>Detalles de la Reservación #<?php echo $id_reservacion; ?></h2>
                        <div>
                            <a href="admin_reservaciones.php" class="btn btn-outline-secondary me-2"><i class="bi bi-arrow-left"></i> Volver</a>
                            <a href="editar_reservacion.php?id=<?php echo $id_reservacion; ?>" class="btn btn-primary"><i class="bi bi-pencil"></i> Editar</a>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-lg-8">
                            <!-- Detalles de Reservación -->
                            <div class="card mb-4">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Información de la Reservación</h5>
                                    <?php 
                                    $badge_class = '';
                                    switch ($reservacion['estado']) {
                                        case 'confirmada':
                                            $badge_class = 'bg-success';
                                            break;
                                        case 'pendiente':
                                            $badge_class = 'bg-warning text-dark';
                                            break;
                                        case 'cancelada':
                                            $badge_class = 'bg-danger';
                                            break;
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?> reservation-status">
                                        <?php echo ucfirst($reservacion['estado']); ?>
                                    </span>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-3">
                                        <div class="col-md-6 mb-3">
                                            <h6 class="text-muted">Evento</h6>
                                            <p class="fs-5"><?php echo $reservacion['tipo_evento']; ?></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <h6 class="text-muted">Salón</h6>
                                            <p class="fs-5"><?php echo $reservacion['salon']; ?></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <h6 class="text-muted">Fecha del Evento</h6>
                                            <p><?php echo date('d/m/Y', strtotime($reservacion['fecha_evento'])); ?></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <h6 class="text-muted">Horario</h6>
                                            <p><?php echo date('H:i', strtotime($reservacion['hora_inicio'])); ?> - <?php echo date('H:i', strtotime($reservacion['hora_fin'])); ?></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <h6 class="text-muted">Número de Invitados</h6>
                                            <p><?php echo $reservacion['num_invitados']; ?> personas</p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <h6 class="text-muted">Fecha de Reservación</h6>
                                            <p><?php echo date('d/m/Y H:i', strtotime($reservacion['fecha_reservacion'])); ?></p>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <h6 class="text-muted">comentarios</h6>
                                            <p><?php echo $reservacion['comentarios'] ?: 'No hay observaciones'; ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Servicios Adicionales -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Servicios Adicionales</h5>
                                </div>
                                <div class="card-body">
                                    <?php if ($result_servicios->num_rows > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Servicio</th>
                                                    <th class="text-end">Precio</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 
                                                $total_servicios = 0;
                                                while ($servicio = $result_servicios->fetch_assoc()): 
                                                    $total_servicios += $servicio['precio'];
                                                ?>
                                                <tr>
                                                    <td><?php echo $servicio['nombre']; ?></td>
                                                    <td class="text-end">$<?php echo number_format($servicio['precio'], 2); ?></td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php else: ?>
                                    <p class="mb-0">No se contrataron servicios adicionales.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4">
                            <!-- Información del Cliente -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Información del Cliente</h5>
                                </div>
                                <div class="card-body">
                                    <h5 class="mb-3"><?php echo $reservacion['cliente']; ?></h5>
                                    <p><i class="bi bi-envelope me-2"></i> <?php echo $reservacion['email']; ?></p>
                                    <p><i class="bi bi-telephone me-2"></i> <?php echo $reservacion['telefono']; ?></p>
                                    <hr>
                                    <a href="admin_usuarios.php?id=<?php echo $reservacion['id_usuario']; ?>" class="btn btn-outline-primary w-100">Ver Perfil</a>
                                </div>
                            </div>
                            
                            <!-- Resumen de Pago -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Resumen de Pago</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Precio del Salón:</span>
                                        <span>$<?php echo number_format($reservacion['precio_total'] - ($total_servicios ?? 0), 2); ?></span>
                                    </div>
                                    <?php if (isset($total_servicios) && $total_servicios > 0): ?>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Servicios Adicionales:</span>
                                        <span>$<?php echo number_format($total_servicios, 2); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <hr>
                                    <div class="d-flex justify-content-between fw-bold">
                                        <span>Total:</span>
                                        <span>$<?php echo number_format($reservacion['precio_total'], 2); ?></span>
                                    </div>
                                    
                                    <?php if ($reservacion['estado'] == 'pendiente'): ?>
                                    <div class="mt-4">
                                        <a href="confirmar_reservacion.php?id=<?php echo $id_reservacion; ?>" class="btn btn-success w-100 mb-2">Confirmar Reservación</a>
                                        <a href="cancelar_recervacion.php?id=<?php echo $id_reservacion; ?>" class="btn btn-danger w-100">Cancelar Reservación</a>
                                    </div>
                                    <?php elseif ($reservacion['estado'] == 'confirmada'): ?>
                                    <div class="mt-4">
                                        <a href="cancelar_recervacion.php?id=<?php echo $id_reservacion; ?>" class="btn btn-danger w-100">Cancelar Reservación</a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>