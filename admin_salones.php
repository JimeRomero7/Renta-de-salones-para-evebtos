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

// Consulta para obtener todos los salones
$sql = "SELECT * FROM salones ORDER BY nombre";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Salones - EVENTIFY</title>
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
        .btn-primary {
            background-color: #2C3E50;
            border: none;
        }
        .btn-primary:hover {
            background-color: #1A252F;
        }
        .card-salon {
            transition: transform 0.3s;
        }
        .card-salon:hover {
            transform: translateY(-5px);
        }
        .feature-icon {
            display: inline-block;
            width: 30px;
            height: 30px;
            line-height: 30px;
            text-align: center;
            border-radius: 50%;
            background-color: rgba(0,0,0,0.1);
            margin-right: 5px;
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
                            <a href="admin_salones.php" class="nav-link active">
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
                        <h2>Administración de Salones</h2>
                        <a href="agregar_salon.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Nuevo Salón
                        </a>
                    </div>
                    
                    <!-- Mensajes de estado -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['success']; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['error']; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>
                    
                    <!-- Grid de Salones -->
                    <div class="row">
                        <?php if ($result->num_rows > 0): ?>
                            <?php while ($salon = $result->fetch_assoc()): ?>
                                <div class="col-xl-4 col-md-6 mb-4">
                                    <div class="card card-salon h-100">
                                        <?php if (!empty($salon['imagen']) && file_exists($salon['imagen'])): ?>
                                            <img src="<?php echo $salon['imagen']; ?>" class="card-img-top" alt="<?php echo $salon['nombre']; ?>" style="height: 200px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-light text-center py-5">
                                                <i class="bi bi-building" style="font-size: 3rem;"></i>
                                                <p>Sin imagen</p>
                                            </div>
                                        <?php endif; ?>
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h5 class="card-title"><?php echo $salon['nombre']; ?></h5>
                                                <span class="badge <?php echo $salon['disponible'] ? 'bg-success' : 'bg-danger'; ?>">
                                                    <?php echo $salon['disponible'] ? 'Disponible' : 'No disponible'; ?>
                                                </span>
                                            </div>
                                            <p class="card-text"><?php echo substr($salon['descripcion'], 0, 100) . '...'; ?></p>
                                            <div class="d-flex justify-content-between mb-3">
                                                <div>
                                                    <strong>Capacidad:</strong> <?php echo $salon['capacidad']; ?> personas
                                                </div>
                                                <div>
                                                    <strong>Precio:</strong> $<?php echo number_format($salon['precio'], 2); ?>
                                                </div>
                                            </div>
                                            <!-- Características -->
                                            <div class="mb-3">
                                                <?php if ($salon['wifi']): ?>
                                                    <span class="feature-icon" title="Wi-Fi"><i class="bi bi-wifi"></i></span>
                                                <?php endif; ?>
                                                <?php if ($salon['estacionamiento']): ?>
                                                    <span class="feature-icon" title="Estacionamiento"><i class="bi bi-p-circle"></i></span>
                                                <?php endif; ?>
                                                <?php if ($salon['catering']): ?>
                                                    <span class="feature-icon" title="Catering"><i class="bi bi-cup-hot"></i></span>
                                                <?php endif; ?>
                                                <?php if ($salon['aire_acondicionado']): ?>
                                                    <span class="feature-icon" title="Aire acondicionado"><i class="bi bi-snow"></i></span>
                                                <?php endif; ?>
                                                <?php if ($salon['proyector']): ?>
                                                    <span class="feature-icon" title="Proyector"><i class="bi bi-projector"></i></span>
                                                <?php endif; ?>
                                                <?php if ($salon['sonido']): ?>
                                                    <span class="feature-icon" title="Sistema de sonido"><i class="bi bi-music-note-beamed"></i></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="card-footer d-flex justify-content-between">
                                            <button class="btn btn-sm btn-outline-primary btn-editar-salon" data-id="<?php echo $salon['id_salon']; ?>">Editar</button>
                                            <a href="galeria_salon.php?id=<?php echo $salon['id_salon']; ?>" class="btn btn-sm btn-outline-secondary">Galería</a>
                                            <button class="btn btn-sm btn-outline-danger toggle-disponibilidad" data-id="<?php echo $salon['id_salon']; ?>" data-disponible="<?php echo $salon['disponible']; ?>">
                                                <?php echo $salon['disponible'] ? 'Desactivar' : 'Activar'; ?>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="alert alert-info">
                                    No hay salones registrados. <a href="agregar_salon.php">Agregar un nuevo salón</a>.
                                </div>
                            </div>
                        <?php endif; ?>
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
                        // Actualizar la interfaz y actualizar la página
                        alert(data.message);
                        location.reload();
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
        
        // Código para abrir el modal de edición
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
    });
    </script>
</body>
</html>