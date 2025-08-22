<?php
// Iniciar sesión si aún no está iniciada
session_start();

// Establecer título para la plantilla
$titulo = "Contacto - EVENTIFY";

// Procesar formulario de contacto si se envió
$mensaje_enviado = false;
$error_mensaje = false;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['enviar_contacto'])) {
    // Validar campos
    $nombre = filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $asunto = filter_input(INPUT_POST, 'asunto', FILTER_SANITIZE_STRING);
    $mensaje = filter_input(INPUT_POST, 'mensaje', FILTER_SANITIZE_STRING);
    
    // Verificar que todos los campos estén completos
    if (!empty($nombre) && !empty($email) && !empty($asunto) && !empty($mensaje)) {
        // En una aplicación real, aquí enviarías el email
        // Por ahora solo indicamos que el mensaje fue enviado
        $mensaje_enviado = true;
        
        // También podrías guardar el mensaje en la base de datos
        // ...código para guardar en la base de datos
    } else {
        $error_mensaje = "Por favor complete todos los campos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">EVENTIFY</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="salones.php">Salones</a>
                    </li>
                    <?php if(isset($_SESSION["tipo_usuario"]) && $_SESSION["tipo_usuario"] == "admin"): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="administrar_salones.php">Administrar Salones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="administrar_usuarios.php">Administrar Usuarios</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reportes.php">Reportes</a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link active" href="contacto.php">Contacto</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if(isset($_SESSION["id_usuario"])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user"></i> <?php echo $_SESSION["nombre"]; ?>
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                                <li><a class="dropdown-item" href="perfil.php">Mi Perfil</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Cerrar Sesión</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Iniciar Sesión</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="registro.php">Registrarse</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Banner de contacto -->
    <div class="hero-section">
        <div class="container text-center">
            <h1 class="fade-in">Contáctanos</h1>
            <p class="lead fade-in">Estamos aquí para ayudarte con cualquier consulta sobre nuestros servicios.</p>
        </div>
    </div>
    
    <!-- Contenido principal -->
    <main class="container py-5">
        <?php if($mensaje_enviado): ?>
            <div class="alert alert-success" role="alert">
                <i class="fas fa-check-circle me-2"></i> ¡Tu mensaje ha sido enviado correctamente! Nos pondremos en contacto contigo pronto.
            </div>
        <?php endif; ?>
        
        <?php if($error_mensaje): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_mensaje; ?>
            </div>
        <?php endif; ?>
        
        <!-- Información de contacto -->
        <section class="mb-5">
            <h2 class="section-title">Información de Contacto</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card contact-info-card">
                        <i class="fas fa-map-marker-alt"></i>
                        <h5>Dirección</h5>
                        <p>Av. Principal #123<br>Ciudad, CP 12345</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card contact-info-card">
                        <i class="fas fa-phone"></i>
                        <h5>Teléfono</h5>
                        <p>(123) 456-7890<br>(123) 098-7654</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card contact-info-card">
                        <i class="fas fa-envelope"></i>
                        <h5>Email</h5>
                        <p>info@eventify.com<br>soporte@eventify.com</p>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- Formulario de contacto y mapa -->
        <div class="row">
            <!-- Formulario de contacto -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="m-0"><i class="fas fa-paper-plane me-2"></i>Envíanos un mensaje</h3>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre completo</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Correo electrónico</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="asunto" class="form-label">Asunto</label>
                                <input type="text" class="form-control" id="asunto" name="asunto" required>
                            </div>
                            <div class="mb-3">
                                <label for="mensaje" class="form-label">Mensaje</label>
                                <textarea class="form-control" id="mensaje" name="mensaje" rows="5" required></textarea>
                            </div>
                            <button type="submit" name="enviar_contacto" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Enviar mensaje
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Mapa -->
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="m-0"><i class="fas fa-map-marked-alt me-2"></i>Encuéntranos</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="map-container">
                            <!-- Aquí iría el iframe del mapa de Google Maps -->
                            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3719.6777480214644!2d-99.1331759!3d19.4326077!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMznCsDI1JzU3LjQiTiA5OcKwMDcnNTkuNCJX!5e0!3m2!1ses!2smx!4v1617242378452!5m2!1ses!2smx" width="100%" height="400" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- FAQ Section -->
        <section class="mt-5">
            <h2 class="section-title">Preguntas Frecuentes</h2>
            <div class="accordion" id="accordionFAQ">
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingOne">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                            ¿Cómo puedo reservar un salón?
                        </button>
                    </h2>
                    <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne" data-bs-parent="#accordionFAQ">
                        <div class="accordion-body">
                            Para reservar un salón, primero debes crear una cuenta en nuestra plataforma. Una vez registrado, puedes navegar por nuestros salones disponibles, seleccionar el que te interese y hacer clic en "Reservar". Sigue los pasos para completar tu reserva.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingTwo">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                            ¿Cuál es la política de cancelación?
                        </button>
                    </h2>
                    <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#accordionFAQ">
                        <div class="accordion-body">
                            Las cancelaciones realizadas con más de 30 días de anticipación recibirán un reembolso del 90% del depósito. Las cancelaciones entre 15 y 30 días antes del evento recibirán un 50% del depósito. Para cancelaciones con menos de 15 días de anticipación, no se realizarán reembolsos.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingThree">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                            ¿Ofrecen servicios adicionales como catering?
                        </button>
                    </h2>
                    <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordionFAQ">
                        <div class="accordion-body">
                            Sí, ofrecemos servicios adicionales como catering, decoración, equipos audiovisuales, personal de servicio y más. Estos servicios se pueden solicitar durante el proceso de reserva o contactándonos directamente para personalizarlos según tus necesidades.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingFour">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                            ¿Cuál es el horario de atención?
                        </button>
                    </h2>
                    <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingFour" data-bs-parent="#accordionFAQ">
                        <div class="accordion-body">
                            Nuestro horario de atención para consultas y visitas a los salones es de lunes a viernes de 9:00 AM a 6:00 PM, y sábados de 10:00 AM a 2:00 PM. Para consultas urgentes fuera de este horario, puede contactarnos por correo electrónico.
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
    
    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>EVENTIFY</h5>
                    <p>Sistema de gestión de salones para eventos</p>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-md-4">
                    <h5>Enlaces Rápidos</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-white">Inicio</a></li>
                        <li><a href="salones.php" class="text-white">Salones</a></li>
                        <li><a href="contacto.php" class="text-white">Contacto</a></li>
                        <li><a href="nosotros.php" class="text-white">Sobre Nosotros</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contacto</h5>
                    <address>
                        <p><i class="fas fa-map-marker-alt me-2"></i> Dirección: Av. Principal #123, Ciudad</p>
                        <p><i class="fas fa-phone me-2"></i> Teléfono: (123) 456-7890</p>
                        <p><i class="fas fa-envelope me-2"></i> Email: info@eventify.com</p>
                    </address>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p>&copy; <?php echo date('Y'); ?> EVENTIFY. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>
    
    <!-- Bootstrap JS y Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Script personalizado -->
    <script src="js/script.js"></script>
</body>
</html>