<?php
// Iniciar sesión
session_start();

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Incluir archivo de funciones del dashboard
require_once 'func_dashboard.php';

// Obtener datos para el dashboard
$total_reservaciones = obtenerTotalReservaciones();
$incremento_reservaciones = obtenerIncrementoReservaciones();
$total_salones = obtenerTotalSalones();
$total_usuarios = obtenerTotalUsuarios();
$incremento_usuarios = obtenerIncrementoUsuarios();
$total_ingresos = obtenerTotalIngresos();
$incremento_ingresos = obtenerIncrementoIngresos();

// Obtener reservaciones recientes
$reservaciones_recientes = obtenerReservacionesRecientes();

// Obtener salones
$salones = obtenerSalones();

// Obtener próximos eventos
$proximos_eventos = obtenerProximosEventos();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administrador - EVENTIFY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        /*.sidebar {
           background-color: #2C3E50;
            min-height: 100vh;
            color: white;
        }*/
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
        .stat-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .card-icon {
            font-size: 2rem;
            padding: 15px;
            border-radius: 50%;
            margin-bottom: 15px;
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
                            <a href="dashboard.php" class="nav-link active">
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
                        <h2>Dashboard</h2>
                        <span class="text-muted">Bienvenido, <?php echo $_SESSION['nombre']; ?></span>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <div class="card-icon bg-primary text-white mx-auto">
                                        <i class="bi bi-calendar-check"></i>
                                    </div>
                                    <h5>Reservaciones</h5>
                                    <h2 class="mb-0"><?php echo $total_reservaciones; ?></h2>
                                    <p class="<?php echo $incremento_reservaciones >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <i class="bi bi-arrow-<?php echo $incremento_reservaciones >= 0 ? 'up' : 'down'; ?>"></i> 
                                        <?php echo abs($incremento_reservaciones); ?>% este mes
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <div class="card-icon bg-success text-white mx-auto">
                                        <i class="bi bi-building"></i>
                                    </div>
                                    <h5>Salones</h5>
                                    <h2 class="mb-0"><?php echo $total_salones; ?></h2>
                                    <p class="text-muted">Total disponibles</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <div class="card-icon bg-info text-white mx-auto">
                                        <i class="bi bi-people"></i>
                                    </div>
                                    <h5>Usuarios</h5>
                                    <h2 class="mb-0"><?php echo $total_usuarios; ?></h2>
                                    <p class="<?php echo $incremento_usuarios >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <i class="bi bi-arrow-<?php echo $incremento_usuarios >= 0 ? 'up' : 'down'; ?>"></i> 
                                        <?php echo abs($incremento_usuarios); ?>% este mes
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <div class="card-icon bg-warning text-white mx-auto">
                                        <i class="bi bi-star"></i>
                                    </div>
                                    <h5>Ingresos</h5>
                                    <h2 class="mb-0">$<?php echo number_format($total_ingresos, 2); ?></h2>
                                    <p class="<?php echo $incremento_ingresos >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <i class="bi bi-arrow-<?php echo $incremento_ingresos >= 0 ? 'up' : 'down'; ?>"></i> 
                                        <?php echo abs($incremento_ingresos); ?>% este mes
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Reservations -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Reservaciones Recientes</h5>
                            <a href="admin_reservaciones.php" class="btn btn-sm btn-primary">Ver Todas</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Cliente</th>
                                            <th>Salón</th>
                                            <th>Fecha</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($reservacion = $reservaciones_recientes->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $reservacion['id_reservacion']; ?></td>
                                            <td><?php echo $reservacion['cliente']; ?></td>
                                            <td><?php echo $reservacion['salon']; ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($reservacion['fecha_evento'])); ?></td>
                                            <td>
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
                                                <span class="badge <?php echo $badge_class; ?>">
                                                    <?php echo ucfirst($reservacion['estado']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="ver_reservacion.php?id=<?php echo $reservacion['id_reservacion']; ?>" class="btn btn-sm btn-outline-primary">Ver</a>
                                                <a href="editar_reservacion.php?id=<?php echo $reservacion['id_reservacion']; ?>" class="btn btn-sm btn-outline-secondary">Editar</a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Salon Management -->
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Administración de Salones</h5>
                                    <a href="agregar_salon.php" class="btn btn-sm btn-primary">Agregar Salón</a>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Nombre</th>
                                                    <th>Capacidad</th>
                                                    <th>Precio</th>
                                                    <th>Estado</th>
                                                    <th>Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($salon = $salones->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo $salon['nombre']; ?></td>
                                                    <td><?php echo $salon['capacidad']; ?> personas</td>
                                                    <td>$<?php echo number_format($salon['precio'], 2); ?></td>
                                                    <td>
                                                        <span class="badge <?php echo $salon['disponible'] ? 'bg-success' : 'bg-danger'; ?>">
                                                            <?php echo $salon['disponible'] ? 'Disponible' : 'No disponible'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="#" class="btn btn-sm btn-outline-secondary btn-editar-salon" data-id="<?php echo $salon['id_salon'] ?? ''; ?>">Editar</a>
                                                        <button class="btn btn-sm btn-outline-danger toggle-disponibilidad" data-id="<?php echo $salon['id_salon'] ?? ''; ?>" data-disponible="<?php echo $salon['disponible']; ?>">
                                                            <?php echo $salon['disponible'] ? 'Desactivar' : 'Activar'; ?>
                                                        </button>
                                                    </td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Próximos eventos</h5>
                                </div>
                                <div class="card-body">
                                    <ul class="list-group list-group-flush">
                                        <?php while ($evento = $proximos_eventos->fetch_assoc()): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?php echo $evento['nombre_evento']; ?></strong>
                                                <div class="text-muted"><?php echo date('d/m/Y', strtotime($evento['fecha_evento'])); ?></div>
                                            </div>
                                            <span class="badge bg-primary rounded-pill"><?php echo $evento['dias_restantes']; ?> día<?php echo $evento['dias_restantes'] != 1 ? 's' : ''; ?></span>
                                        </li>
                                        <?php endwhile; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

     <!-- Modal Editar Salón -->
     <div class="modal fade" id="editarSalonModal" tabindex="-1" aria-labelledby="editarSalonModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="editarSalonModalLabel">Editar Salón</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="mensajeResultado"></div>
                    <form id="formEditarSalon" enctype="multipart/form-data">
                        <input type="hidden" name="id_salon" id="id_salon">
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3">
                                <label for="nombre" class="form-label">Nombre del Salón</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="capacidad" class="form-label">Capacidad (personas)</label>
                                <input type="number" class="form-control" id="capacidad" name="capacidad" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="4" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="precio" class="form-label">Precio (MXN)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" class="form-control" id="precio" name="precio" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="imagen" class="form-label">Imagen Principal</label>
                            <div class="mb-2" id="imagen-actual-container">
                                <img id="imagen-actual" src="" alt="" class="img-thumbnail" style="max-height: 150px;">
                            </div>
                            <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*">
                            <small class="text-muted">Deja en blanco para mantener la imagen actual</small>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <label class="form-label">Características</label>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="disponible" name="disponible">
                                    <label class="form-check-label" for="disponible">Disponible</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="wifi" name="wifi">
                                    <label class="form-check-label" for="wifi">Wi-Fi</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="estacionamiento" name="estacionamiento">
                                    <label class="form-check-label" for="estacionamiento">Estacionamiento</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="catering" name="catering">
                                    <label class="form-check-label" for="catering">Catering</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="aire_acondicionado" name="aire_acondicionado">
                                    <label class="form-check-label" for="aire_acondicionado">Aire Acondicionado</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="proyector" name="proyector">
                                    <label class="form-check-label" for="proyector">Proyector</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="sonido" name="sonido">
                                    <label class="form-check-label" for="sonido">Sistema de Sonido</label>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnGuardarCambios">Guardar Cambios</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Manejador para los botones de activar/desactivar salón
        const toggleButtons = document.querySelectorAll('.toggle-disponibilidad');
        
        toggleButtons.forEach(button => {
            button.addEventListener('click', function() {
                const salonId = this.getAttribute('data-id');
                const disponible = this.getAttribute('data-disponible') === '1' ? 0 : 1;
                
                // Enviar solicitud AJAX para cambiar disponibilidad
                fetch('toggle_disponibilidad.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id_salon=${salonId}&disponible=${disponible}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Actualizar el botón y el badge
                        this.innerHTML = disponible ? 'Desactivar' : 'Activar';
                        this.setAttribute('data-disponible', disponible);
                        
                        const badge = this.parentElement.previousElementSibling.querySelector('.badge');
                        badge.className = `badge ${disponible ? 'bg-success' : 'bg-danger'}`;
                        badge.innerHTML = disponible ? 'Disponible' : 'No disponible';
                        
                        // Mostrar mensaje de éxito
                        alert(data.message);
                    } else {
                        // Mostrar mensaje de error
                        alert('Error al cambiar la disponibilidad: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ocurrió un error al procesar la solicitud.');
                });
            });
        });
    });
    
    // Código para activar el modal de edición
    document.querySelectorAll('.btn-editar-salon').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const salonId = this.getAttribute('data-id');
            cargarDatosSalon(salonId);
        });
    });
    
    // Función para cargar los datos del salón en el modal
    function cargarDatosSalon(salonId) {
        // Mostrar cargador o spinner
        document.getElementById('mensajeResultado').innerHTML = '<div class="alert alert-info">Cargando datos, por favor espere...</div>';
        
        // Hacer petición AJAX para obtener los datos del salón
        fetch('obtener_salon.php?id=' + salonId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const salon = data.salon;
                    
                    // Rellenar el formulario con los datos
                    document.getElementById('id_salon').value = salon.id_salon;
                    document.getElementById('nombre').value = salon.nombre;
                    document.getElementById('descripcion').value = salon.descripcion;
                    document.getElementById('capacidad').value = salon.capacidad;
                    document.getElementById('precio').value = salon.precio;
                    
                    // Checkboxes
                    document.getElementById('disponible').checked = salon.disponible == 1;
                    document.getElementById('wifi').checked = salon.wifi == 1;
                    document.getElementById('estacionamiento').checked = salon.estacionamiento == 1;
                    document.getElementById('catering').checked = salon.catering == 1;
                    document.getElementById('aire_acondicionado').checked = salon.aire_acondicionado == 1;
                    document.getElementById('proyector').checked = salon.proyector == 1;
                    document.getElementById('sonido').checked = salon.sonido == 1;
                    
                    // Mostrar imagen actual si existe
                    const imgContainer = document.getElementById('imagen-actual-container');
                    const imgElement = document.getElementById('imagen-actual');
                    
                    if (salon.imagen && salon.imagen !== '') {
                        imgElement.src = salon.imagen;
                        imgElement.alt = salon.nombre;
                        imgContainer.style.display = 'block';
                    } else {
                        imgContainer.style.display = 'none';
                    }
                    
                    // Limpiar mensaje
                    document.getElementById('mensajeResultado').innerHTML = '';
                    
                    // Mostrar el modal
                    const modal = new bootstrap.Modal(document.getElementById('editarSalonModal'));
                    modal.show();
                } else {
                    // Mostrar mensaje de error
                    document.getElementById('mensajeResultado').innerHTML = 
                        `<div class="alert alert-danger">Error al cargar los datos: ${data.message}</div>`;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('mensajeResultado').innerHTML = 
                    '<div class="alert alert-danger">Error al conectar con el servidor</div>';
            });
    }
    
    // Manejar el envío del formulario
    document.getElementById('btnGuardarCambios').addEventListener('click', function() {
        const form = document.getElementById('formEditarSalon');
        const formData = new FormData(form);
        
        // Mensaje de carga
        document.getElementById('mensajeResultado').innerHTML = 
            '<div class="alert alert-info">Guardando cambios, por favor espere...</div>';
        
        fetch('guardar_salon.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('mensajeResultado').innerHTML = 
                    `<div class="alert alert-success">${data.message}</div>`;
                
                // Recargar la página después de 2 segundos para ver los cambios
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            } else {
                document.getElementById('mensajeResultado').innerHTML = 
                    `<div class="alert alert-danger">Error: ${data.message}</div>`;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('mensajeResultado').innerHTML = 
                '<div class="alert alert-danger">Error al conectar con el servidor</div>';
        });
    });
    </script>
</body>
</html>