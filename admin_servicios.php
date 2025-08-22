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

// Consulta para obtener todos los servicios
$sql = "SELECT * FROM servicios_adicionales ORDER BY nombre";
$result = $conn->query($sql);

// Si se envió el formulario para agregar o editar un servicio
if (isset($_POST['submit'])) {
    // Obtener datos del formulario
    $id_servicio = isset($_POST['id_servicio']) ? (int)$_POST['id_servicio'] : 0;
    $nombre = trim($_POST['nombre']);
    $descripcion = trim($_POST['descripcion']);
    $precio = (float)$_POST['precio'];
    $disponible = isset($_POST['disponible']) ? 1 : 0;
    
    // Validación básica
    if (empty($nombre) || empty($descripcion) || $precio <= 0) {
        $error = "Por favor complete todos los campos correctamente.";
    } else {
        // Determinar si es una actualización o inserción
        if ($id_servicio > 0) {
            // Actualizar servicio existente
            $sql = "UPDATE servicios_adicionales SET nombre = ?, descripcion = ?, precio = ?, disponible = ? WHERE id_servicio = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdii", $nombre, $descripcion, $precio, $disponible, $id_servicio);
            
            if ($stmt->execute()) {
                $success = "Servicio actualizado correctamente.";
                // Refrescar la página para actualizar la lista
                header("Location: admin_servicios.php?success=updated");
                exit();
            } else {
                $error = "Error al actualizar el servicio: " . $conn->error;
            }
        } else {
            // Insertar nuevo servicio
            $sql = "INSERT INTO servicios_adicionales (nombre, descripcion, precio, disponible) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdi", $nombre, $descripcion, $precio, $disponible);
            
            if ($stmt->execute()) {
                $success = "Servicio agregado correctamente.";
                // Refrescar la página para actualizar la lista
                header("Location: admin_servicios.php?success=added");
                exit();
            } else {
                $error = "Error al agregar el servicio: " . $conn->error;
            }
        }
    }

    // Si hay un error, volvemos a cargar la lista de servicios
    if (isset($error)) {
        $result = $conn->query("SELECT * FROM servicios ORDER BY nombre");
    }
}

// Si se solicita la eliminación de un servicio
if (isset($_GET['delete']) && $_GET['delete'] > 0) {
    $id_servicio = (int)$_GET['delete'];
    
    // Verificar si el servicio está siendo utilizado en reservaciones
    $sql_check = "SELECT COUNT(*) as count FROM reservacion_servicios WHERE id_servicio = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $id_servicio);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row_check = $result_check->fetch_assoc();
    
    if ($row_check['count'] > 0) {
        // El servicio está en uso, no se puede eliminar
        header("Location: admin_servicios.php?error=inuse");
        exit();
    } else {
        // Eliminar el servicio
        $sql_delete = "DELETE FROM servicios WHERE id_servicio = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("i", $id_servicio);
        
        if ($stmt_delete->execute()) {
            header("Location: admin_servicios.php?success=deleted");
            exit();
        } else {
            header("Location: admin_servicios.php?error=delete");
            exit();
        }
    }
}

// Mensajes de operaciones
$success_msg = '';
$error_msg = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'added':
            $success_msg = 'El servicio se ha agregado correctamente.';
            break;
        case 'updated':
            $success_msg = 'El servicio se ha actualizado correctamente.';
            break;
        case 'deleted':
            $success_msg = 'El servicio se ha eliminado correctamente.';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'inuse':
            $error_msg = 'No se puede eliminar el servicio porque está siendo utilizado en reservaciones.';
            break;
        case 'delete':
            $error_msg = 'Error al eliminar el servicio. Por favor, inténtelo de nuevo.';
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Servicios - EVENTIFY</title>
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
        .btn-primary {
            background-color: #2C3E50;
            border: none;
        }
        .btn-primary:hover {
            background-color: #1A252F;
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
                            <a href="admin_reservaciones.php" class="nav-link">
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
                            <a href="admin_servicios.php" class="nav-link active">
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
                        <h2>Administración de Servicios</h2>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#serviceModal">
                            <i class="bi bi-plus-circle"></i> Nuevo Servicio
                        </button>
                    </div>
                    
                    <!-- Mensajes de éxito o error -->
                    <?php if (!empty($success_msg)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $success_msg; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error_msg)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error_msg; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Tabla de Servicios -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Listado de Servicios</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nombre</th>
                                            <th>Descripción</th>
                                            <th>Precio</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result->num_rows > 0): ?>
                                            <?php while ($servicio = $result->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo $servicio['id_servicio']; ?></td>
                                                    <td><?php echo $servicio['nombre']; ?></td>
                                                    <td><?php echo substr($servicio['descripcion'], 0, 100) . (strlen($servicio['descripcion']) > 100 ? '...' : ''); ?></td>
                                                    <td>$<?php echo number_format($servicio['precio'], 2); ?></td>
                                                    <td>
                                                        <span class="badge <?php echo $servicio['disponible'] ? 'bg-success' : 'bg-danger'; ?>">
                                                            <?php echo $servicio['disponible'] ? 'Disponible' : 'No disponible'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <button type="button" class="btn btn-sm btn-outline-primary edit-btn" 
                                                                data-id="<?php echo $servicio['id_servicio']; ?>"
                                                                data-nombre="<?php echo htmlspecialchars($servicio['nombre']); ?>"
                                                                data-descripcion="<?php echo htmlspecialchars($servicio['descripcion']); ?>"
                                                                data-precio="<?php echo $servicio['precio']; ?>"
                                                                data-disponible="<?php echo $servicio['disponible']; ?>">
                                                                Editar
                                                            </button>
                                                            <a href="admin_servicios.php?delete=<?php echo $servicio['id_servicio']; ?>" 
                                                                class="btn btn-sm btn-outline-danger" 
                                                                onclick="return confirm('¿Está seguro de eliminar este servicio?');">
                                                                Eliminar
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center">No hay servicios registrados</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Agregar/Editar Servicio -->
    <div class="modal fade" id="serviceModal" tabindex="-1" aria-labelledby="serviceModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="serviceModalLabel">Agregar Servicio</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="admin_servicios.php">
                    <div class="modal-body">
                        <input type="hidden" name="id_servicio" id="id_servicio" value="0">
                        
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre del servicio</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="3" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="precio" class="form-label">Precio ($)</label>
                            <input type="number" class="form-control" id="precio" name="precio" step="0.01" min="0" required>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="disponible" name="disponible" checked>
                            <label class="form-check-label" for="disponible">Disponible</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Modal para editar servicio
        const serviceModal = new bootstrap.Modal(document.getElementById('serviceModal'));
        const editButtons = document.querySelectorAll('.edit-btn');
        
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const nombre = this.getAttribute('data-nombre');
                const descripcion = this.getAttribute('data-descripcion');
                const precio = this.getAttribute('data-precio');
                const disponible = this.getAttribute('data-disponible') === '1';
                
                // Llenar el formulario con los datos del servicio
                document.getElementById('serviceModalLabel').textContent = 'Editar Servicio';
                document.getElementById('id_servicio').value = id;
                document.getElementById('nombre').value = nombre;
                document.getElementById('descripcion').value = descripcion;
                document.getElementById('precio').value = precio;
                document.getElementById('disponible').checked = disponible;
                
                // Mostrar el modal
                serviceModal.show();
            });
        });
        
        // Resetear el formulario cuando se cierra el modal
        document.getElementById('serviceModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('serviceModalLabel').textContent = 'Agregar Servicio';
            document.getElementById('id_servicio').value = '0';
            document.getElementById('nombre').value = '';
            document.getElementById('descripcion').value = '';
            document.getElementById('precio').value = '';
            document.getElementById('disponible').checked = true;
        });
    });
    </script>
</body>
</html>