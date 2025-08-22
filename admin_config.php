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

// Variable para mensaje de éxito o error
$mensaje = '';
$tipo_mensaje = '';

// Obtener configuraciones actuales
$sql_config = "SELECT * FROM configuracion ORDER BY nombre";
$result_config = $conn->query($sql_config);

// Si no existe la tabla, la creamos
if ($result_config === false) {
    $sql_create_table = "CREATE TABLE configuracion (
        id_config INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL UNIQUE,
        valor TEXT NOT NULL,
        descripcion TEXT,
        tipo VARCHAR(50) DEFAULT 'text',
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql_create_table) === TRUE) {
        // Insertar configuraciones iniciales
        $configuraciones_iniciales = [
            ["nombre" => "nombre_sitio", "valor" => "EVENTIFY", "descripcion" => "Nombre del sitio web", "tipo" => "text"],
            ["nombre" => "correo_contacto", "valor" => "info@eventify.com", "descripcion" => "Correo electrónico de contacto", "tipo" => "email"],
            ["nombre" => "telefono_contacto", "valor" => "+123456789", "descripcion" => "Teléfono de contacto", "tipo" => "text"],
            ["nombre" => "direccion", "valor" => "Av. Principal #123, Ciudad", "descripcion" => "Dirección física", "tipo" => "textarea"],
            ["nombre" => "horario_atencion", "valor" => "Lunes a Viernes: 9:00 - 18:00", "descripcion" => "Horario de atención", "tipo" => "text"],
            ["nombre" => "logo_url", "valor" => "img/logo.png", "descripcion" => "URL del logo", "tipo" => "text"],
            ["nombre" => "politica_cancelacion", "valor" => "Las cancelaciones realizadas con 72 horas de anticipación recibirán un reembolso del 100%. Las cancelaciones realizadas con menos de 72 horas de anticipación no son reembolsables.", "descripcion" => "Política de cancelación", "tipo" => "textarea"],
            ["nombre" => "terminos_condiciones", "valor" => "Términos y condiciones del servicio...", "descripcion" => "Términos y condiciones", "tipo" => "textarea"],
            ["nombre" => "moneda", "valor" => "USD", "descripcion" => "Moneda utilizada", "tipo" => "text"],
            ["nombre" => "impuesto", "valor" => "16", "descripcion" => "Porcentaje de impuesto aplicado", "tipo" => "number"],
            ["nombre" => "dias_anticipacion_reserva", "valor" => "7", "descripcion" => "Días mínimos de anticipación para realizar una reserva", "tipo" => "number"],
            ["nombre" => "facebook_url", "valor" => "https://facebook.com/eventify", "descripcion" => "URL de Facebook", "tipo" => "url"],
            ["nombre" => "instagram_url", "valor" => "https://instagram.com/eventify", "descripcion" => "URL de Instagram", "tipo" => "url"],
            ["nombre" => "twitter_url", "valor" => "https://twitter.com/eventify", "descripcion" => "URL de Twitter", "tipo" => "url"],
            ["nombre" => "color_primario", "valor" => "#2C3E50", "descripcion" => "Color primario del sitio", "tipo" => "color"],
            ["nombre" => "color_secundario", "valor" => "#18BC9C", "descripcion" => "Color secundario del sitio", "tipo" => "color"]
        ];
        
        foreach ($configuraciones_iniciales as $config) {
            $sql_insert = "INSERT INTO configuracion (nombre, valor, descripcion, tipo) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql_insert);
            $stmt->bind_param("ssss", $config["nombre"], $config["valor"], $config["descripcion"], $config["tipo"]);
            $stmt->execute();
        }
        
        // Obtener las configuraciones recién creadas
        $result_config = $conn->query("SELECT * FROM configuracion ORDER BY nombre");
    } else {
        $mensaje = "Error al crear la tabla de configuraciones: " . $conn->error;
        $tipo_mensaje = "danger";
    }
}

// Procesar formulario para actualizar configuraciones
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_config'])) {
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'config_') === 0) {
            $id_config = substr($key, 7);
            
            // Actualizar el valor
            $sql_update = "UPDATE configuracion SET valor = ? WHERE id_config = ?";
            $stmt = $conn->prepare($sql_update);
            $stmt->bind_param("si", $value, $id_config);
            
            if (!$stmt->execute()) {
                $mensaje = "Error al actualizar configuraciones: " . $conn->error;
                $tipo_mensaje = "danger";
                break;
            }
        }
    }
    
    if (empty($mensaje)) {
        $mensaje = "Configuraciones actualizadas correctamente.";
        $tipo_mensaje = "success";
        // Refrescar las configuraciones
        $result_config = $conn->query("SELECT * FROM configuracion ORDER BY nombre");
    }
}

// Procesar formulario para añadir nueva configuración
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nueva_config'])) {
    $nombre = $_POST['nombre'] ?? '';
    $valor = $_POST['valor'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $tipo = $_POST['tipo'] ?? 'text';
    
    if (empty($nombre) || empty($valor)) {
        $mensaje = "El nombre y el valor son obligatorios.";
        $tipo_mensaje = "danger";
    } else {
        // Verificar si ya existe una configuración con ese nombre
        $sql_check = "SELECT COUNT(*) as count FROM configuracion WHERE nombre = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("s", $nombre);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        $row_check = $result_check->fetch_assoc();
        
        if ($row_check['count'] > 0) {
            $mensaje = "Ya existe una configuración con ese nombre.";
            $tipo_mensaje = "danger";
        } else {
            // Insertar nueva configuración
            $sql_insert = "INSERT INTO configuracion (nombre, valor, descripcion, tipo) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql_insert);
            $stmt->bind_param("ssss", $nombre, $valor, $descripcion, $tipo);
            
            if ($stmt->execute()) {
                $mensaje = "Nueva configuración añadida correctamente.";
                $tipo_mensaje = "success";
                // Refrescar las configuraciones
                $result_config = $conn->query("SELECT * FROM configuracion ORDER BY nombre");
            } else {
                $mensaje = "Error al añadir nueva configuración: " . $conn->error;
                $tipo_mensaje = "danger";
            }
        }
    }
}

// Procesar eliminación de configuración
if (isset($_GET['eliminar']) && !empty($_GET['eliminar'])) {
    $id_eliminar = $_GET['eliminar'];
    
    $sql_delete = "DELETE FROM configuracion WHERE id_config = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("i", $id_eliminar);
    
    if ($stmt_delete->execute()) {
        $mensaje = "Configuración eliminada correctamente.";
        $tipo_mensaje = "success";
        // Refrescar las configuraciones
        $result_config = $conn->query("SELECT * FROM configuracion ORDER BY nombre");
    } else {
        $mensaje = "Error al eliminar configuración: " . $conn->error;
        $tipo_mensaje = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración del Sistema - EVENTIFY</title>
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
        position: fixed;
        width: 16.666667%; /* Equivalente a col-lg-2 */
        left: 0;
        top: 0;
        bottom: 0;
        z-index: 1000;
        }
        @media (min-width: 992px) {
        .col-lg-10 {
        margin-left: 16.666667%;
        }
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
            margin-bottom: 20px;
        }
        .config-item {
            border-bottom: 1px solid #eee;
            padding: 15px 0;
        }
        .config-item:last-child {
            border-bottom: none;
        }
        .badge-section {
            margin-top: 20px;
        }
        .table-responsive {
            overflow-x: auto;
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
                            <a href="admin_servicios.php" class="nav-link">
                                <i class="bi bi-box-seam"></i> Servicios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_config.php" class="nav-link active">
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
                        <h2>Configuración del Sistema</h2>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nuevaConfigModal">
                            <i class="bi bi-plus-circle"></i> Nueva Configuración
                        </button>
                    </div>
                    
                    <?php if (!empty($mensaje)): ?>
                    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                        <?php echo $mensaje; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-12">
                            <form method="POST" action="">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Configuraciones Generales</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 25%">Nombre</th>
                                                        <th style="width: 30%">Valor</th>
                                                        <th style="width: 30%">Descripción</th>
                                                        <th style="width: 15%">Acciones</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if ($result_config && $result_config->num_rows > 0): ?>
                                                        <?php while ($config = $result_config->fetch_assoc()): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($config['nombre']); ?></td>
                                                            <td>
                                                                <?php if ($config['tipo'] === 'textarea'): ?>
                                                                <textarea class="form-control" name="config_<?php echo $config['id_config']; ?>" rows="3"><?php echo htmlspecialchars($config['valor']); ?></textarea>
                                                                <?php elseif ($config['tipo'] === 'color'): ?>
                                                                <div class="input-group">
                                                                    <input type="color" class="form-control form-control-color" name="config_<?php echo $config['id_config']; ?>" value="<?php echo htmlspecialchars($config['valor']); ?>">
                                                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($config['valor']); ?>" onchange="this.previousElementSibling.value = this.value">
                                                                </div>
                                                                <?php else: ?>
                                                                <input type="<?php echo $config['tipo']; ?>" class="form-control" name="config_<?php echo $config['id_config']; ?>" value="<?php echo htmlspecialchars($config['valor']); ?>">
                                                                <?php endif; ?>
                                                            </td>
                                                            <td><?php echo htmlspecialchars($config['descripcion']); ?></td>
                                                            <td>
                                                                <button type="button" class="btn btn-sm btn-danger" onclick="confirmarEliminar(<?php echo $config['id_config']; ?>, '<?php echo addslashes($config['nombre']); ?>')">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                        <?php endwhile; ?>
                                                    <?php else: ?>
                                                        <tr>
                                                            <td colspan="4" class="text-center">No hay configuraciones disponibles.</td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="card-footer">
                                        <button type="submit" name="actualizar_config" class="btn btn-success">
                                            <i class="bi bi-save"></i> Guardar Cambios
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Respaldo y Restauración</h5>
                                </div>
                                <div class="card-body">
                                    <p class="text-muted">Realiza copias de seguridad de la base de datos o restaura desde un archivo.</p>
                                    <div class="d-grid gap-2">
                                        <a href="backup.php" class="btn btn-primary mb-2">
                                            <i class="bi bi-download"></i> Generar Respaldo
                                        </a>
                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#restaurarModal">
                                            <i class="bi bi-upload"></i> Restaurar Desde Archivo
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Información del Sistema</h5>
                                </div>
                                <div class="card-body">
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            Versión PHP
                                            <span class="badge bg-primary"><?php echo phpversion(); ?></span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            Servidor
                                            <span class="badge bg-primary"><?php echo $_SERVER['SERVER_SOFTWARE']; ?></span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            Base de Datos
                                            <span class="badge bg-primary"><?php echo $conn->server_info; ?></span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            Fecha del Servidor
                                            <span class="badge bg-primary"><?php echo date('d/m/Y H:i'); ?></span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para nueva configuración -->
    <div class="modal fade" id="nuevaConfigModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nueva Configuración</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre *</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                            <div class="form-text">Nombre único sin espacios (ej: correo_admin)</div>
                        </div>
                        <div class="mb-3">
                            <label for="valor" class="form-label">Valor *</label>
                            <input type="text" class="form-control" id="valor" name="valor" required>
                        </div>
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <input type="text" class="form-control" id="descripcion" name="descripcion">
                        </div>
                        <div class="mb-3">
                            <label for="tipo" class="form-label">Tipo de Campo</label>
                            <select class="form-select" id="tipo" name="tipo">
                                <option value="text">Texto</option>
                                <option value="textarea">Texto Largo</option>
                                <option value="number">Número</option>
                                <option value="email">Email</option>
                                <option value="url">URL</option>
                                <option value="color">Color</option>
                                <option value="date">Fecha</option>
                                <option value="time">Hora</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="nueva_config" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal para restaurar base de datos -->
    <div class="modal fade" id="restaurarModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Restaurar Base de Datos</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="restore.php" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle-fill"></i> ¡Advertencia! Esta acción sobrescribirá los datos actuales. Realiza un respaldo antes de continuar.
                        </div>
                        <div class="mb-3">
                            <label for="restaurar_archivo" class="form-label">Archivo SQL</label>
                            <input type="file" class="form-control" id="restaurar_archivo" name="restaurar_archivo" accept=".sql" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Restaurar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmarEliminar(id, nombre) {
            if (confirm('¿Estás seguro de que deseas eliminar la configuración "' + nombre + '"?')) {
                window.location.href = 'admin_config.php?eliminar=' + id;
            }
        }
        
        // Sincronizar los campos de color con sus inputs de texto
        document.querySelectorAll('input[type="color"]').forEach(colorInput => {
            colorInput.addEventListener('input', function() {
                this.nextElementSibling.value = this.value;
            });
        });
    </script>
</body>
</html>