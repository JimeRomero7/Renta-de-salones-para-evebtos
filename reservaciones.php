<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservaciones - EVENTIFY</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- FullCalendar CSS -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.0/main.min.css" rel="stylesheet">
    
    <!-- CSS personalizado -->
    <style>
        .salon-features {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        .salon-feature {
            background-color: #f8f9fa;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.9rem;
        }
        .salon-rating {
            color: #ffc107;
        }
        .salon-price {
            font-weight: bold;
            font-size: 1.2rem;
            color: #198754;
        }
        .section-title {
            position: relative;
            margin-bottom: 30px;
            padding-bottom: 15px;
        }
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background-color: #0d6efd;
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
                        <a class="nav-link" href="mis_reservaciones.php">Mis reservaciones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contacto.php">Contacto</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Banner principal -->
    <div class="bg-light py-5">
        <div class="container">
            <h1 class="text-center mb-4">Nuestros Salones</h1>
            <p class="text-center lead">Descubre espacios perfectos para todos tus eventos especiales</p>
        </div>
    </div>

    <!-- Contenido Principal -->
    <div class="container my-5">
        <h2 class="text-center section-title">Salones Disponibles</h2>
        
        <div class="row" id="salones-disponibles">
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

            // Recuperar los salones disponibles - Usando consulta preparada
            $sql = "SELECT * FROM salones WHERE disponible = 1";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                while($salon = $result->fetch_assoc()) {
                    // Obtener calificación promedio del salón - Usando consulta preparada
                    $sql_rating = "SELECT AVG(calificacion) as rating FROM comentarios WHERE id_salon = ?";
                    $stmt_rating = $conn->prepare($sql_rating);
                    $stmt_rating->bind_param("i", $salon['id_salon']);
                    $stmt_rating->execute();
                    $result_rating = $stmt_rating->get_result();
                    $rating = $result_rating->fetch_assoc()['rating'] ?? 0;
                    $rating = round($rating, 1);

                    // Obtener imágenes del salón - Usando consulta preparada
                    $sql_imagen = "SELECT url_imagen FROM galeria WHERE id_salon = ? LIMIT 1";
                    $stmt_imagen = $conn->prepare($sql_imagen);
                    $stmt_imagen->bind_param("i", $salon['id_salon']);
                    $stmt_imagen->execute();
                    $result_imagen = $stmt_imagen->get_result();
                    $imagen = ($result_imagen->num_rows > 0) ? $result_imagen->fetch_assoc()['url_imagen'] : $salon['imagen'];
                    
                    // Si no hay imagen disponible, usar una imagen predeterminada
                    if (empty($imagen)) {
                        $imagen = "imagenes/salones/default.jpg";
                    }
            ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100 shadow-sm">
                    <img src="<?php echo htmlspecialchars($imagen); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($salon['nombre']); ?>" style="height: 200px; object-fit: cover;">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($salon['nombre']); ?></h5>
                        <p class="card-text"><?php echo substr(htmlspecialchars($salon['descripcion']), 0, 100) . '...'; ?></p>
                        
                        <div class="salon-features">
                            <span class="salon-feature"><i class="bi bi-people"></i> <?php echo $salon['capacidad']; ?> personas</span>
                            <?php if($salon['wifi']): ?>
                            <span class="salon-feature"><i class="bi bi-wifi"></i> WiFi</span>
                            <?php endif; ?>
                            <?php if($salon['estacionamiento']): ?>
                            <span class="salon-feature"><i class="bi bi-car-front"></i> Estacionamiento</span>
                            <?php endif; ?>
                            <?php if($salon['catering']): ?>
                            <span class="salon-feature"><i class="bi bi-cup-hot"></i> Catering</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="salon-rating">
                                <?php 
                                for($i = 1; $i <= 5; $i++) {
                                    if($i <= $rating) {
                                        echo '<i class="bi bi-star-fill"></i>';
                                    } else if($i-0.5 <= $rating) {
                                        echo '<i class="bi bi-star-half"></i>';
                                    } else {
                                        echo '<i class="bi bi-star"></i>';
                                    }
                                }
                                ?>
                                <span class="ms-1">(<?php echo $rating; ?>)</span>
                            </div>
                            <span class="salon-price">$<?php echo number_format($salon['precio'], 2); ?></span>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="d-grid gap-2">
                            <a href="salon_detalle.php?id=<?php echo $salon['id_salon']; ?>" class="btn btn-outline-secondary">Ver detalles</a>
                            <button class="btn btn-primary reservar-btn" data-id="<?php echo $salon['id_salon']; ?>" data-precio="<?php echo $salon['precio']; ?>" data-capacidad="<?php echo $salon['capacidad']; ?>" data-bs-toggle="modal" data-bs-target="#reservaModal">Reservar ahora</button>
                        </div>
                    </div>
                </div>
            </div>
            <?php
                }
            } else {
                echo '<div class="col-12"><div class="alert alert-info">No hay salones disponibles actualmente.</div></div>';
            }
            ?>
        </div>

        <div class="container my-5">
            <h2 class="text-center section-title">Calendario de Disponibilidad</h2>
            <div class="card">
                <div class="card-body">
                    <div id="calendar"></div>
                </div>
            </div>
        </div>

        <!-- Modal de Reservación -->
        <div class="modal fade" id="reservaModal" tabindex="-1" aria-labelledby="reservaModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="reservaModalLabel">Reservar Salón</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="reservaForm" action="procesar_reservacion.php" method="POST">
                            <input type="hidden" name="id_salon" id="id_salon">
                            <input type="hidden" name="precio_base" id="precio_base">
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="fecha_evento" class="form-label">Fecha del Evento</label>
                                    <input type="date" class="form-control" id="fecha_evento" name="fecha_evento" required>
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
                                <input type="number" class="form-control" id="num_invitados" name="num_invitados" min="1" required>
                                <div class="form-text" id="capacidad-maxima">La capacidad máxima del salón seleccionado se mostrará aquí.</div>
                            </div>
                            
                            <h5 class="mt-4 mb-3">Servicios Adicionales</h5>
                            <div class="row" id="servicios-adicionales">
                                <?php
                                // Obtener servicios adicionales - Usando consulta preparada
                                $sql_servicios = "SELECT * FROM servicios_adicionales WHERE disponible = 1";
                                $result_servicios = $conn->query($sql_servicios);
                                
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
                                $conn->close();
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
                                    <h4 id="precio-total">$0.00</h4>
                                </div>
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="bi bi-info-circle"></i> Al reservar, se requiere un anticipo del 50% para confirmar la fecha.
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" form="reservaForm" class="btn btn-primary">Confirmar Reservación</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
    <!-- FullCalendar -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.0/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.0/locales/es.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Verificar si FullCalendar está cargado
        if (typeof FullCalendar !== 'undefined') {
            // Inicializar FullCalendar
            var calendarEl = document.getElementById('calendar');
            if (calendarEl) {
                var calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    locale: 'es',
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek'
                    },
                    events: 'get_eventos.php', // Este archivo deberá devolver los eventos en formato JSON
                    eventClick: function(info) {
                        alert('Este día ya está reservado para un evento');
                    },
                    dateClick: function(info) {
                        // Llenar la fecha al hacer clic en un día del calendario
                        var fechaEventoInput = document.getElementById('fecha_evento');
                        if (fechaEventoInput) {
                            fechaEventoInput.value = info.dateStr;
                            var reservaModal = new bootstrap.Modal(document.getElementById('reservaModal'));
                            reservaModal.show();
                        }
                    }
                });
                calendar.render();
            }
        } else {
            console.error('FullCalendar no está cargado. Asegúrese de incluir la biblioteca.');
        }
        
        // Funcionalidad para el botón de reserva
        var reservarBtns = document.querySelectorAll('.reservar-btn');
        reservarBtns.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var salonId = this.getAttribute('data-id');
                var precioBruto = parseFloat(this.getAttribute('data-precio'));
                var capacidad = parseInt(this.getAttribute('data-capacidad'));
                
                document.getElementById('id_salon').value = salonId;
                document.getElementById('precio_base').value = precioBruto;
                
                // Actualizar información de capacidad
                var capacidadMaxima = document.getElementById('capacidad-maxima');
                if (capacidadMaxima) {
                    capacidadMaxima.textContent = 'Capacidad máxima: ' + capacidad + ' personas';
                }
                
                // Actualizar el campo de número de invitados con la capacidad máxima
                var numInvitadosInput = document.getElementById('num_invitados');
                if (numInvitadosInput) {
                    numInvitadosInput.max = capacidad;
                    numInvitadosInput.placeholder = 'Máximo ' + capacidad + ' personas';
                }
                
                // Actualizar precio base
                precioBase = precioBruto;
                calcularPrecioTotal();
            });
        });
        
        // Calcular precio total al seleccionar/deseleccionar servicios
        var serviciosChecks = document.querySelectorAll('.servicio-check');
        var precioBaseEl = document.getElementById('precio-total');
        var precioBase = 0;
        
        serviciosChecks.forEach(function(check) {
            check.addEventListener('change', calcularPrecioTotal);
        });
        
        function calcularPrecioTotal() {
            var total = precioBase;
            serviciosChecks.forEach(function(check) {
                if (check.checked) {
                    total += parseFloat(check.getAttribute('data-precio') || 0);
                }
            });
            if (precioBaseEl) {
                precioBaseEl.textContent = '$' + total.toFixed(2);
            }
        }
        
        // Validación de hora de inicio y fin
        var horaInicioInput = document.getElementById('hora_inicio');
        var horaFinInput = document.getElementById('hora_fin');
        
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
        
        // Validación del formulario antes de enviar
        var reservaForm = document.getElementById('reservaForm');
        if (reservaForm) {
            reservaForm.addEventListener('submit', function(event) {
                var numInvitados = parseInt(document.getElementById('num_invitados').value);
                var capacidadMaxima = parseInt(document.getElementById('num_invitados').max);
                
                if (numInvitados > capacidadMaxima) {
                    event.preventDefault();
                    alert('El número de invitados no puede exceder la capacidad máxima del salón (' + capacidadMaxima + ' personas)');
                    return false;
                }
                
                if (horaInicioInput.value && horaFinInput.value && horaFinInput.value <= horaInicioInput.value) {
                    event.preventDefault();
                    alert('La hora de finalización debe ser posterior a la hora de inicio');
                    return false;
                }
                
                return true;
            });
        }
    });
    </script>
</body>
</html>