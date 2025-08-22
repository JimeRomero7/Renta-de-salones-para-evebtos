<?php
session_start();
require_once 'config.php';

// Verificar si se proporcionó un ID de salón
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: reservaciones.php');
    exit;
}

$id_salon = $_GET['id'];

$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);


if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Obtener información del salón
$sql = "SELECT * FROM salones WHERE id_salon = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_salon);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    // Si no se encuentra el salón, redirigir
    header('Location: reservaciones.php');
    exit;
}

$salon = $result->fetch_assoc();

// Obtener imágenes del salón
$sql_imagenes = "SELECT * FROM galeria WHERE id_salon = ?";
$stmt_imagenes = $conn->prepare($sql_imagenes);
$stmt_imagenes->bind_param("i", $id_salon);
$stmt_imagenes->execute();
$result_imagenes = $stmt_imagenes->get_result();

// Obtener comentarios y calificaciones
$sql_comentarios = "SELECT c.*, u.nombre, u.apellido FROM comentarios c 
                   JOIN usuarios u ON c.id_usuario = u.id_usuario 
                   WHERE c.id_salon = ? 
                   ORDER BY c.fecha DESC";
$stmt_comentarios = $conn->prepare($sql_comentarios);
$stmt_comentarios->bind_param("i", $id_salon);
$stmt_comentarios->execute();
$result_comentarios = $stmt_comentarios->get_result();

// Obtener calificación promedio
$sql_rating = "SELECT AVG(calificacion) as rating, COUNT(*) as total FROM comentarios WHERE id_salon = ?";
$stmt_rating = $conn->prepare($sql_rating);
$stmt_rating->bind_param("i", $id_salon);
$stmt_rating->execute();
$result_rating = $stmt_rating->get_result();
$rating_data = $result_rating->fetch_assoc();
$rating = round($rating_data['rating'] ?? 0, 1);
$total_reviews = $rating_data['total'] ?? 0;

// Obtener próximas fechas reservadas
$sql_reservas = "SELECT fecha_evento FROM reservaciones 
                WHERE id_salon = ? AND fecha_evento >= CURRENT_DATE() AND estado = 'confirmada'
                ORDER BY fecha_evento ASC";
$stmt_reservas = $conn->prepare($sql_reservas);
$stmt_reservas->bind_param("i", $id_salon);
$stmt_reservas->execute();
$result_reservas = $stmt_reservas->get_result();

// Obtener servicios adicionales disponibles
$sql_servicios = "SELECT * FROM servicios_adicionales WHERE disponible = 1";
$result_servicios = $conn->query($sql_servicios);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($salon['nombre']); ?> - EVENTIFY</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- LightGallery CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/css/lightgallery.min.css">
    
    <style>
        .carousel-item img {
            height: 400px;
            object-fit: cover;
        }
        .gallery-item {
            cursor: pointer;
            overflow: hidden;
            height: 150px;
        }
        .gallery-item img {
            transition: transform 0.3s;
            height: 100%;
            width: 100%;
            object-fit: cover;
        }
        .gallery-item:hover img {
            transform: scale(1.05);
        }
        .salon-features {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        .salon-feature {
            background-color: #f8f9fa;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .salon-rating {
            color: #ffc107;
        }
        .salon-price {
            font-weight: bold;
            font-size: 1.5rem;
            color: #198754;
        }
        .review-item {
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .amenity-icon {
            width: 24px;
            height: 24px;
            margin-right: 8px;
        }
        .date-badge {
            display: inline-block;
            background-color: #f8d7da;
            color: #721c24;
            padding: 5px 10px;
            border-radius: 4px;
            margin: 3px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <!-- Barra de navegación -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">EVENTIFY</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="reservaciones.php">Reservaciones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contacto.php">Contacto</a>
                    </li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <?php echo htmlspecialchars($_SESSION['nombre']); ?>
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                                <li><a class="dropdown-item" href="mis_reservaciones.php">Mis Reservaciones</a></li>
                                <li><a class="dropdown-item" href="editar_perfil.php">Editar Perfil</a></li>
                                <?php if($_SESSION['tipo_usuario'] == 'admin'): ?>
                                <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Cerrar Sesión</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Iniciar Sesión</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenido principal -->
    <div class="container my-5">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Inicio</a></li>
                <li class="breadcrumb-item"><a href="reservaciones.php">Salones</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($salon['nombre']); ?></li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-lg-8">
                <!-- Carrusel de imágenes -->
                <?php if($result_imagenes->num_rows > 0): ?>
                <div id="carouselSalon" class="carousel slide mb-4" data-bs-ride="carousel">
                    <div class="carousel-indicators">
                        <?php for($i = 0; $i < $result_imagenes->num_rows; $i++): ?>
                            <button type="button" data-bs-target="#carouselSalon" data-bs-slide-to="<?php echo $i; ?>" <?php echo ($i == 0) ? 'class="active"' : ''; ?>></button>
                        <?php endfor; ?>
                    </div>
                    <div class="carousel-inner rounded overflow-hidden">
                        <?php $first = true; while($imagen = $result_imagenes->fetch_assoc()): ?>
                            <div class="carousel-item <?php echo $first ? 'active' : ''; ?>">
                                <img src="<?php echo htmlspecialchars($imagen['url_imagen']); ?>" class="d-block w-100" alt="<?php echo htmlspecialchars($salon['nombre']); ?>">
                            </div>
                            <?php $first = false; ?>
                        <?php endwhile; ?>
                    </div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#carouselSalon" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Anterior</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#carouselSalon" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Siguiente</span>
                    </button>
                </div>
                <?php else: ?>
                    <img src="imagenes/salones/default.jpg" class="img-fluid rounded w-100 mb-4" alt="<?php echo htmlspecialchars($salon['nombre']); ?>" style="height: 400px; object-fit: cover;">
                <?php endif; ?>

                <!-- Galería de imágenes pequeñas -->
                <?php if($result_imagenes->num_rows > 4): ?>
                <div class="row mb-4" id="lightgallery">
                    <?php 
                    $result_imagenes->data_seek(0); // Reiniciar el puntero
                    $count = 0;
                    while($imagen = $result_imagenes->fetch_assoc()): 
                        if($count >= 4) break;
                    ?>
                        <div class="col-3 gallery-item" data-src="<?php echo htmlspecialchars($imagen['url_imagen']); ?>">
                            <img src="<?php echo htmlspecialchars($imagen['url_imagen']); ?>" class="img-fluid rounded" alt="Imagen del salón">
                        </div>
                    <?php 
                        $count++;
                    endwhile; 
                    ?>
                    <?php if($result_imagenes->num_rows > 4): ?>
                        <div class="col-12 text-center mt-2">
                            <button class="btn btn-outline-primary btn-sm" id="viewMoreImages">Ver todas las imágenes (<?php echo $result_imagenes->num_rows; ?>)</button>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Descripción del salón -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h1 class="card-title mb-3"><?php echo htmlspecialchars($salon['nombre']); ?></h1>
                        
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="salon-rating">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <?php if($i <= $rating): ?>
                                        <i class="bi bi-star-fill"></i>
                                    <?php elseif($i - 0.5 <= $rating): ?>
                                        <i class="bi bi-star-half"></i>
                                    <?php else: ?>
                                        <i class="bi bi-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                <span class="ms-1"><?php echo $rating; ?> (<?php echo $total_reviews; ?> reseñas)</span>
                            </div>
                            <span class="salon-price">$<?php echo number_format($salon['precio'], 2); ?></span>
                        </div>
                        
                        <h5 class="mb-3">Descripción</h5>
                        <p class="card-text mb-4"><?php echo nl2br(htmlspecialchars($salon['descripcion'])); ?></p>

                        <h5 class="mb-3">Características</h5>
                        <div class="salon-features mb-4">
                            <span class="salon-feature"><i class="bi bi-people"></i> Capacidad: <?php echo $salon['capacidad']; ?> personas</span>
                            <span class="salon-feature"><i class="bi bi-rulers"></i> Tamaño: <?php echo $salon['tamanio']; ?> m²</span>
                            <span class="salon-feature"><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($salon['ubicacion']); ?></span>
                            <?php if($salon['wifi']): ?>
                                <span class="salon-feature"><i class="bi bi-wifi"></i> WiFi</span>
                            <?php endif; ?>
                            <?php if($salon['estacionamiento']): ?>
                                <span class="salon-feature"><i class="bi bi-car-front"></i> Estacionamiento</span>
                            <?php endif; ?>
                            <?php if($salon['aire_acondicionado']): ?>
                                <span class="salon-feature"><i class="bi bi-thermometer-half"></i> Aire acondicionado</span>
                            <?php endif; ?>
                            <?php if($salon['catering']): ?>
                                <span class="salon-feature"><i class="bi bi-cup-hot"></i> Catering</span>
                            <?php endif; ?>
                        </div>

                        <h5 class="mb-3">Amenidades</h5>
                        <div class="row mb-4">
                            <?php 
                            $amenidades = [
                                'wifi' => ['WiFi', 'bi-wifi'],
                                'estacionamiento' => ['Estacionamiento', 'bi-car-front'],
                                'aire_acondicionado' => ['Aire acondicionado', 'bi-thermometer-half'],
                                'sonido' => ['Sistema de sonido', 'bi-music-note-beamed'],
                                'iluminacion' => ['Sistema de iluminación', 'bi-lightbulb'],
                                'catering' => ['Servicio de catering', 'bi-cup-hot'],
                                'mesas_sillas' => ['Mesas y sillas incluidas', 'bi-chair'],
                                'seguridad' => ['Seguridad', 'bi-shield-check'],
                                'personal' => ['Personal de servicio', 'bi-person-check'],
                                'pantalla' => ['Pantalla/Proyector', 'bi-projector']
                            ];
                            
                            foreach($amenidades as $key => $value):
                                if(isset($salon[$key]) && $salon[$key]):
                            ?>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi <?php echo $value[1]; ?> me-2" style="font-size: 1.2rem;"></i>
                                        <span><?php echo $value[0]; ?></span>
                                    </div>
                                </div>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>

                        <?php if($result_reservas->num_rows > 0): ?>
                            <h5 class="mb-3">Fechas reservadas próximamente</h5>
                            <div class="mb-4">
                                <?php while($reserva = $result_reservas->fetch_assoc()): ?>
                                    <span class="date-badge">
                                        <i class="bi bi-calendar-event"></i>
                                        <?php echo date("d/m/Y", strtotime($reserva['fecha_evento'])); ?>
                                    </span>
                                <?php endwhile; ?>
                            </div>
                        <?php endif; ?>

                        <div class="d-grid">
                            <button class="btn btn-primary btn-lg reservar-btn" data-id="<?php echo $salon['id_salon']; ?>" data-precio="<?php echo $salon['precio']; ?>" data-capacidad="<?php echo $salon['capacidad']; ?>" data-bs-toggle="modal" data-bs-target="#reservaModal">
                                Reservar ahora
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Sección de comentarios y reseñas -->
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title mb-4">Reseñas de clientes</h4>
                        
                        <?php if($result_comentarios->num_rows > 0): ?>
                            <?php while($comentario = $result_comentarios->fetch_assoc()): ?>
                                <div class="review-item">
                                    <div class="review-header">
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($comentario['nombre'] . ' ' . $comentario['apellido']); ?></h6>
                                            <small class="text-muted"><?php echo date("d/m/Y", strtotime($comentario['fecha_comentario'])); ?></small>
                                        </div>
                                        <div class="salon-rating">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <?php if($i <= $comentario['calificacion']): ?>
                                                    <i class="bi bi-star-fill"></i>
                                                <?php else: ?>
                                                    <i class="bi bi-star"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($comentario['comentario'])); ?></p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                Este salón aún no tiene reseñas. ¡Sé el primero en reservar y dejar tu opinión!
                            </div>
                        <?php endif; ?>
                        
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#reviewModal">
                                <i class="bi bi-pencil"></i> Escribir una reseña
                            </button>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <a href="login.php">Inicia sesión</a> para dejar una reseña sobre este salón.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <!-- Ubicación del salón -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title mb-3"><i class="bi bi-geo-alt-fill"></i> Ubicación</h5>
                        <p><?php echo htmlspecialchars($salon['ubicacion']); ?></p>
                        <div class="ratio ratio-4x3 mb-3">
                            <iframe
                                src="https://maps.google.com/maps?q=<?php echo urlencode($salon['ubicacion']); ?>&output=embed"
                                allowfullscreen=""
                                loading="lazy">
                            </iframe>
                        </div>
                        <a href="https://maps.google.com/?q=<?php echo urlencode($salon['ubicacion']); ?>" target="_blank" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-map"></i> Ver en Google Maps
                        </a>
                    </div>
                </div>
                
                <!-- Información de reserva -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Información para reservar</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <span>Precio base:</span>
                            <span class="fw-bold">$<?php echo number_format($salon['precio'], 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span>Capacidad máxima:</span>
                            <span class="fw-bold"><?php echo $salon['capacidad']; ?> personas</span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span>Horario disponible:</span>
                            <span class="fw-bold">8:00 AM - 12:00 AM</span>
                        </div>
                        <div class="alert alert-info mb-3">
                            <i class="bi bi-info-circle"></i> Se requiere un anticipo del 50% para confirmar la reservación.
                        </div>
                        <button class="btn btn-primary w-100 reservar-btn" data-id="<?php echo $salon['id_salon']; ?>" data-precio="<?php echo $salon['precio']; ?>" data-capacidad="<?php echo $salon['capacidad']; ?>" data-bs-toggle="modal" data-bs-target="#reservaModal">
                            Reservar este salón
                        </button>
                    </div>
                </div>
                
                <!-- Servicios adicionales -->
                <?php if($result_servicios->num_rows > 0): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Servicios adicionales disponibles</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <?php while($servicio = $result_servicios->fetch_assoc()): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($servicio['nombre']); ?></h6>
                                        <small class="text-muted"><?php echo htmlspecialchars($servicio['descripcion']); ?></small>
                                    </div>
                                    <span class="badge bg-primary rounded-pill">$<?php echo number_format($servicio['precio'], 2); ?></span>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Políticas del salón -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Políticas del salón</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i> Anticipo del 50% para confirmar</li>
                            <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i> Cancelación gratuita 30 días antes</li>
                            <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i> No se permiten mascotas</li>
                            <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i> Limpieza incluida en el precio</li>
                            <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i> Música hasta las 2:00 AM</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Reservación -->
    <div class="modal fade" id="reservaModal" tabindex="-1" aria-labelledby="reservaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="reservaModalLabel">Reservar: <?php echo htmlspecialchars($salon['nombre']); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <form id="reservaForm" action="procesar_reservacion.php" method="POST">
                            <input type="hidden" name="id_salon" id="id_salon" value="<?php echo $salon['id_salon']; ?>">
                            <input type="hidden" name="precio_base" id="precio_base" value="<?php echo $salon['precio']; ?>">
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="fecha_evento" class="form-label">Fecha del Evento</label>
                                    <input type="date" class="form-control" id="fecha_evento" name="fecha_evento" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="tipo_evento" class="form-label">Tipo de Evento</label>
                                    <select class="form-select" id="tipo_evento" name="tipo_evento" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="Boda">Boda</option>
                                        <option value="XV Años">XV Años</option>
                                        <option value="Fiesta de cumpleaños">Fiesta de cumpleaños</option>
                                        <option value="Conferencia">Conferencia</option>
                                        <option value="Reunión corporativa">Reunión corporativa</option>
                                        <option value="Otro">Otro</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="hora_inicio" class="form-label">Hora de Inicio</label>
                                    <input type="time" class="form-control" id="hora_inicio" name="hora_inicio" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="hora_fin" class="form-label">Hora de Finalización</label>
                                    <input type="time" class="form-control" id="hora_fin" name="hora_fin" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="num_invitados" class="form-label">Número de Invitados</label>
                                <input type="number" class="form-control" id="num_invitados" name="num_invitados" min="1" max="<?php echo $salon['capacidad']; ?>" required>
                                <div class="form-text">Capacidad máxima: <?php echo $salon['capacidad']; ?> personas</div>
                            </div>
                            
                            <h5 class="mt-4 mb-3">Servicios Adicionales</h5>
                            <div class="row">
                                <?php
                                $result_servicios->data_seek(0); // Reiniciar el puntero
                                if ($result_servicios->num_rows > 0) {
                                    while($servicio = $result_servicios->fetch_assoc()) {
                                ?>
                                <div class="col-md-6 mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input servicio-check" type="checkbox" id="servicio<?php echo $servicio['id_servicio']; ?>" name="servicios[]" value="<?php echo $servicio['id_servicio']; ?>" data-precio="<?php echo $servicio['precio']; ?>">
                                        <label class="form-check-label" for="servicio<?php echo $servicio['id_servicio']; ?>">
                                            <?php echo htmlspecialchars($servicio['nombre']); ?> - $<?php echo number_format($servicio['precio'], 2); ?>
                                        </label>
                                        <div class="form-text"><?php echo htmlspecialchars($servicio['descripcion']); ?></div>
                                    </div>
                                </div>
                                <?php
                                    }
                                } else {
                                    echo '<div class="col-12">No hay servicios adicionales disponibles.</div>';
                                }
                                ?>
                            </div>
                            
                            <div class="mb-3">
                                <label for="comentarios" class="form-label">Comentarios o Requisitos Especiales</label>
                                <textarea class="form-control" id="comentarios" name="comentarios" rows="3"></textarea>
                            </div>
                            
                            <div class="alert alert-info mt-4">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-1">Precio estimado:</h6>
                                        <p class="mb-0 small">Este es un cálculo preliminar, puede variar según servicios adicionales.</p>
                                    </div>
                                    <h4 id="precio-total">$<?php echo number_format($salon['precio'], 2); ?></h4>
                                </div>
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="bi bi-info-circle"></i> Al reservar, se requiere un anticipo del 50% para confirmar la fecha.
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-lock-fill" style="font-size: 3rem; color: #6c757d;"></i>
                            <h4 class="mt-3">Necesitas iniciar sesión para reservar</h4>
                            <p class="mb-4">Para realizar una reservación, debes tener una cuenta en nuestra plataforma.</p>
                            <a href="login.php" class="btn btn-primary me-2">Iniciar Sesión</a>
                            <a href="registro.php" class="btn btn-outline-secondary">Crear Cuenta</a>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if(isset($_SESSION['user_id'])): ?>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="reservaForm" class="btn btn-primary">Confirmar Reservación</button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal para escribir reseña -->
    <?php if(isset($_SESSION['user_id'])): ?>
    <div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="reviewModalLabel">Escribe una reseña</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="reviewForm" action="procesar_resena.php" method="POST">
                        <input type="hidden" name="id_salon" value="<?php echo $salon['id_salon']; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Tu calificación</label>
                            <div class="rating-stars fs-3">
                                <i class="bi bi-star rating-star" data-value="1"></i>
                                <i class="bi bi-star rating-star" data-value="2"></i>
                                <i class="bi bi-star rating-star" data-value="3"></i>
                                <i class="bi bi-star rating-star" data-value="4"></i>
                                <i class="bi bi-star rating-star" data-value="5"></i>
                            </div>
                            <input type="hidden" name="calificacion" id="calificacion" value="0" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="comentario" class="form-label">Tu comentario</label>
                            <textarea class="form-control" id="comentario" name="comentario" rows="4" required></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="reviewForm" class="btn btn-primary">Publicar reseña</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>EVENTIFY</h5>
                    <p>Tu plataforma para reservar los mejores salones para eventos.</p>
                </div>
                <div class="col-md-3">
                    <h5>Enlaces</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-white">Inicio</a></li>
                        <li><a href="reservaciones.php" class="text-white">Reservaciones</a></li>
                        <li><a href="contact.php" class="text-white">Contacto</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Síguenos</h5>
                    <div class="d-flex">
                        <a href="#" class="text-white me-3"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="text-white me-3"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="text-white"><i class="bi bi-twitter"></i></a>
                    </div>
                </div>
            </div>
            <div class="text-center mt-4">
                <p class="mb-0">© <?php echo date('Y'); ?> EVENTIFY. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightgallery/2.7.1/lightgallery.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Inicializar LightGallery para galerías de imágenes
        if (document.getElementById('lightgallery')) {
            lightGallery(document.getElementById('lightgallery'), {
                selector: '.gallery-item'
            });
        }
        
        // Funcionalidad de estrellas de calificación
        const ratingStars = document.querySelectorAll('.rating-star');
        const calificacionInput = document.getElementById('calificacion');
        
        if (ratingStars.length > 0 && calificacionInput) {
            ratingStars.forEach(star => {
                star.addEventListener('click', function() {
                    const value = parseInt(this.getAttribute('data-value'));
                    calificacionInput.value = value;
                    
                    // Actualizar visualización de estrellas
                    ratingStars.forEach(s => {
                        if (parseInt(s.getAttribute('data-value')) <= value) {
                            s.classList.remove('bi-star');
                            s.classList.add('bi-star-fill');
                            s.style.color = '#ffc107';
                        } else {
                            s.classList.remove('bi-star-fill');
                            s.classList.add('bi-star');
                            s.style.color = '';
                        }
                    });
                });
                
                star.addEventListener('mouseover', function() {
                    const value = parseInt(this.getAttribute('data-value'));
                    
                    ratingStars.forEach(s => {
                        if (parseInt(s.getAttribute('data-value')) <= value) {
                            s.classList.remove('bi-star');
                            s.classList.add('bi-star-fill');
                        } else {
                            s.classList.remove('bi-star-fill');
                            s.classList.add('bi-star');
                        }
                    });
                });
                
                star.addEventListener('mouseout', function() {
                    const selectedValue = parseInt(calificacionInput.value);
                    
                    ratingStars.forEach(s => {
                        if (parseInt(s.getAttribute('data-value')) <= selectedValue) {
                            s.classList.remove('bi-star');
                            s.classList.add('bi-star-fill');
                        } else {
                            s.classList.remove('bi-star-fill');
                            s.classList.add('bi-star');
                        }
                    });
                });
            });
        }
        
        // Calcular precio total al seleccionar/deseleccionar servicios
        const serviciosChecks = document.querySelectorAll('.servicio-check');
        const precioTotalEl = document.getElementById('precio-total');
        const precioBase = parseFloat(document.getElementById('precio_base')?.value || 0);
        
        if (serviciosChecks.length > 0 && precioTotalEl) {
            serviciosChecks.forEach(function(check) {
                check.addEventListener('change', calcularPrecioTotal);
            });
        }
        
        function calcularPrecioTotal() {
            let total = precioBase;
            serviciosChecks.forEach(function(check) {
                if (check.checked) {
                    total += parseFloat(check.getAttribute('data-precio') || 0);
                }
            });
            if (precioTotalEl) {
                precioTotalEl.textContent = '$' + total.toFixed(2);
            }
        }
        
        // Validación de hora de inicio y fin
        const horaInicioInput = document.getElementById('hora_inicio');
        const horaFinInput = document.getElementById('hora_fin');
        
        if (horaInicioInput && horaFinInput) {
            horaFinInput.addEventListener('change', function() {
                if (horaInicioInput.value && horaFinInput.value) {
                    if (horaFinInput.value <= horaInicioInput.value) {
                        alert('La hora de finalización debe ser posterior a la hora de inicio');
                        horaFinInput.value = '';
                    }
                }
            });
        }
        
        // Botón para ver más imágenes
        const viewMoreImagesBtn = document.getElementById('viewMoreImages');
        if (viewMoreImagesBtn) {
            viewMoreImagesBtn.addEventListener('click', function() {
                // Abrir el carrusel en la primera imagen
                const carouselElement = document.getElementById('carouselSalon');
                const carouselInstance = new bootstrap.Carousel(carouselElement);
                carouselInstance.to(0);
                
                // Desplazarse hasta el carrusel
                carouselElement.scrollIntoView({ behavior: 'smooth' });
            });
        }
    });
    </script>
</body>
</html>
<?php
// Cerrar conexiones
$stmt_rating->close();
$stmt_imagenes->close();
$stmt_comentarios->close();
$stmt_reservas->close();
$stmt->close();
$conn->close();
?>