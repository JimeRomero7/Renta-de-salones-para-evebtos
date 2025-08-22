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
$mensaje = '';
$tipo_mensaje = '';

// Si el formulario ha sido enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recoger datos del formulario
    $tipo_evento = $_POST['tipo_evento'] ?? '';
    $id_salon = $_POST['id_salon'] ?? '';
    $fecha_evento = $_POST['fecha_evento'] ?? '';
    $hora_inicio = $_POST['hora_inicio'] ?? '';
    $hora_fin = $_POST['hora_fin'] ?? '';
    $num_invitados = $_POST['num_invitados'] ?? '';
    $estado = $_POST['estado'] ?? '';
    $comentarios = $_POST['comentarios'] ?? '';
    
    // Validar campos requeridos
    if (empty($tipo_evento) || empty($id_salon) || empty($fecha_evento) || 
        empty($hora_inicio) || empty($hora_fin) || empty($num_invitados) || empty($estado)) {
        $mensaje = "Todos los campos marcados con * son obligatorios.";
        $tipo_mensaje = "danger";
    } else {
        // Actualizar la información de la reservación
        $sql_update = "UPDATE reservaciones SET 
                      tipo_evento = ?,
                      id_salon = ?,
                      fecha_evento = ?,
                      hora_inicio = ?,
                      hora_fin = ?,
                      num_invitados = ?,
                      estado = ?,
                      comentarios = ?
                      WHERE id_reservacion = ?";
        
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sisssissi", $tipo_evento, $id_salon, $fecha_evento, 
                              $hora_inicio, $hora_fin, $num_invitados, $estado, $comentarios, $id_reservacion);
        
        if ($stmt_update->execute()) {
            // Actualizar servicios adicionales si es necesario
            if (isset($_POST['servicios']) && is_array($_POST['servicios'])) {
                // Primero eliminamos los servicios actuales
                $sql_delete = "DELETE FROM reservacion_servicios WHERE id_reservacion = ?";
                $stmt_delete = $conn->prepare($sql_delete);
                $stmt_delete->bind_param("i", $id_reservacion);
                $stmt_delete->execute();
                
                // Ahora insertamos los nuevos servicios seleccionados
                foreach ($_POST['servicios'] as $id_servicio) {
                    $sql_insert = "INSERT INTO reservacion_servicios (id_reservacion, id_servicio) VALUES (?, ?)";
                    $stmt_insert = $conn->prepare($sql_insert);
                    $stmt_insert->bind_param("ii", $id_reservacion, $id_servicio);
                    $stmt_insert->execute();
                }
            } else {
                // Si no hay servicios seleccionados, eliminamos todos
                $sql_delete = "DELETE FROM reservacion_servicios WHERE id_reservacion = ?";
                $stmt_delete = $conn->prepare($sql_delete);
                $stmt_delete->bind_param("i", $id_reservacion);
                $stmt_delete->execute();
            }
            
            // Recalcular precio total
            // Primero obtenemos el precio base del salón
            $sql_precio_salon = "SELECT precio FROM salones WHERE id_salon = ?";
            $stmt_precio_salon = $conn->prepare($sql_precio_salon);
            $stmt_precio_salon->bind_param("i", $id_salon);
            $stmt_precio_salon->execute();
            $result_precio = $stmt_precio_salon->get_result();
            $precio_salon = $result_precio->fetch_assoc()['precio'];
            
            // Luego calculamos el total de servicios
            $precio_servicios = 0;
            if (isset($_POST['servicios']) && is_array($_POST['servicios'])) {
                $servicios_str = implode(',', array_map('intval', $_POST['servicios']));
                $sql_precios = "SELECT SUM(precio) as total FROM servicios_adicionales WHERE id_servicio IN ($servicios_str)";
                $result_precios = $conn->query($sql_precios);
                if ($result_precios && $row = $result_precios->fetch_assoc()) {
                    $precio_servicios = $row['total'] ?? 0;
                }
            }
            
            // Actualizamos el precio total
            $precio_total = $precio_salon + $precio_servicios;
            $sql_precio = "UPDATE reservaciones SET precio_total = ? WHERE id_reservacion = ?";
            $stmt_precio = $conn->prepare($sql_precio);
            $stmt_precio->bind_param("di", $precio_total, $id_reservacion);
            $stmt_precio->execute();
            
            $mensaje = "La reservación ha sido actualizada correctamente.";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al actualizar la reservación: " . $conn->error;
            $tipo_mensaje = "danger";
        }
    }
}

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
$sql_servicios_reserv = "SELECT id_servicio FROM reservacion_servicios WHERE id_reservacion = ?";
$stmt_servicios_reserv = $conn->prepare($sql_servicios_reserv);
$stmt_servicios_reserv->bind_param("i", $id_reservacion);
$stmt_servicios_reserv->execute();
$result_servicios_reserv = $stmt_servicios_reserv->get_result();

$servicios_seleccionados = [];
while ($row = $result_servicios_reserv->fetch_assoc()) {
    $servicios_seleccionados[] = $row['id_servicio'];
}

// Obtener todos los salones disponibles
$sql_salones = "SELECT id_salon, nombre, capacidad, precio FROM salones ORDER BY nombre";
$result_salones = $conn->query($sql_salones);

// Obtener todos los servicios adicionales
$sql_servicios = "SELECT id_servicio, nombre, descripcion, precio FROM servicios_adicionales ORDER BY nombre";
$result_servicios = $conn->query($sql_servicios);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Reservación - EVENTIFY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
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
        .service-card {
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .service-card.selected {
            border: 2px solid #007bff;
            background-color: rgba(0, 123, 255, 0.1);
        }
        .form-check-input:checked ~ .form-check-label {
            font-weight: bold;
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
                        <h2>Editar Reservación #<?php echo $id_reservacion; ?></h2>
                        <a href="ver_reservacion.php?id=<?php echo $id_reservacion; ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Volver
                        </a>
                    </div>
                    
                    <?php if (!empty($mensaje)): ?>
                    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                        <?php echo $mensaje; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="row">
                            <!-- Información básica -->
                            <div class="col-lg-8">
                                <div class="card mb-4">
                                    <div class="card-header">
                                        <h5 class="mb-0">Información de la Reservación</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row mb-3">
                                            <div class="col-md-6 mb-3">
                                                <label for="cliente" class="form-label">Cliente</label>
                                                <input type="text" class="form-control" id="cliente" value="<?php echo $reservacion['cliente']; ?>" disabled>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="tipo_evento" class="form-label">Tipo de Evento *</label>
                                                <input type="text" class="form-control" id="tipo_evento" name="tipo_evento" value="<?php echo $reservacion['tipo_evento']; ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="id_salon" class="form-label">Salón *</label>
                                                <select class="form-select" id="id_salon" name="id_salon" required>
                                                    <?php while ($salon = $result_salones->fetch_assoc()): ?>
                                                    <option value="<?php echo $salon['id_salon']; ?>" <?php echo ($salon['id_salon'] == $reservacion['id_salon']) ? 'selected' : ''; ?>>
                                                        <?php echo $salon['nombre']; ?> (Capacidad: <?php echo $salon['capacidad']; ?> - $<?php echo number_format($salon['precio'], 2); ?>)
                                                    </option>
                                                    <?php endwhile; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="estado" class="form-label">Estado *</label>
                                                <select class="form-select" id="estado" name="estado" required>
                                                    <option value="pendiente" <?php echo ($reservacion['estado'] == 'pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                                                    <option value="confirmada" <?php echo ($reservacion['estado'] == 'confirmada') ? 'selected' : ''; ?>>Confirmada</option>
                                                    <option value="cancelada" <?php echo ($reservacion['estado'] == 'cancelada') ? 'selected' : ''; ?>>Cancelada</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="fecha_evento" class="form-label">Fecha del Evento *</label>
                                                <input type="date" class="form-control" id="fecha_evento" name="fecha_evento" value="<?php echo $reservacion['fecha_evento']; ?>" required>
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label for="hora_inicio" class="form-label">Hora de Inicio *</label>
                                                <input type="time" class="form-control" id="hora_inicio" name="hora_inicio" value="<?php echo $reservacion['hora_inicio']; ?>" required>
                                            </div>
                                            <div class="col-md-3 mb-3">
                                                <label for="hora_fin" class="form-label">Hora de Fin *</label>
                                                <input type="time" class="form-control" id="hora_fin" name="hora_fin" value="<?php echo $reservacion['hora_fin']; ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="num_invitados" class="form-label">Número de Invitados *</label>
                                                <input type="number" class="form-control" id="num_invitados" name="num_invitados" value="<?php echo $reservacion['num_invitados']; ?>" min="1" required>
                                            </div>
                                            <div class="col-12 mb-3">
                                                <label for="comentarios" class="form-label">Comentarios</label>
                                                <textarea class="form-control" id="comentarios" name="comentarios" rows="3"><?php echo $reservacion['comentarios']; ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Información adicional -->
                            <div class="col-lg-4">
                                <div class="card mb-4">
                                    <div class="card-header">
                                        <h5 class="mb-0">Servicios Adicionales</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php if ($result_servicios->num_rows > 0): ?>
                                            <div class="mb-3">
                                                <?php while ($servicio = $result_servicios->fetch_assoc()): ?>
                                                <div class="card mb-2 service-card <?php echo in_array($servicio['id_servicio'], $servicios_seleccionados) ? 'selected' : ''; ?>">
                                                    <div class="card-body">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="servicios[]" value="<?php echo $servicio['id_servicio']; ?>" id="servicio<?php echo $servicio['id_servicio']; ?>" <?php echo in_array($servicio['id_servicio'], $servicios_seleccionados) ? 'checked' : ''; ?>>
                                                            <label class="form-check-label" for="servicio<?php echo $servicio['id_servicio']; ?>">
                                                                <strong><?php echo $servicio['nombre']; ?></strong> - $<?php echo number_format($servicio['precio'], 2); ?>
                                                            </label>
                                                            <p class="text-muted small mb-0"><?php echo $servicio['descripcion']; ?></p>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endwhile; ?>
                                            </div>
                                        <?php else: ?>
                                            <p class="mb-0">No hay servicios adicionales disponibles.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="card mb-4">
                                    <div class="card-body">
                                        <button type="submit" class="btn btn-primary w-100 mb-2">Guardar Cambios</button>
                                        <a href="ver_reservacion.php?id=<?php echo $id_reservacion; ?>" class="btn btn-outline-secondary w-100">Cancelar</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Inicializar flatpickr para campos de fecha y hora
        flatpickr("#fecha_evento", {
            dateFormat: "Y-m-d",
            minDate: "today"
        });
        
        // Manejar selección de servicios
        document.querySelectorAll('.service-card').forEach(card => {
            card.addEventListener('click', function() {
                const checkbox = this.querySelector('input[type="checkbox"]');
                checkbox.checked = !checkbox.checked;
                this.classList.toggle('selected', checkbox.checked);
            });
        });
        
        // Evitar que al hacer clic en el checkbox se active el evento del card
        document.querySelectorAll('.form-check-input').forEach(checkbox => {
            checkbox.addEventListener('click', function(e) {
                e.stopPropagation();
                this.closest('.service-card').classList.toggle('selected', this.checked);
            });
        });
    </script>
</body>
</html>