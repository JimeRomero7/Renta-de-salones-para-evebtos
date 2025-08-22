<?php
// Iniciar sesión
session_start();

// Verificar si el usuario ha iniciado sesión, si no, redirigir a la página de login
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// Obtener datos del usuario
$nombre_usuario = $_SESSION["nombre"] ?? '';
$apellido_usuario = $_SESSION["apellido"] ?? '';
$tipo_usuario = $_SESSION["tipo_usuario"] ?? 'cliente';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EVENTIFY - Panel Principal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --primary-dark: #2980b9;
            --secondary-color: #2c3e50;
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
        
        .hero-section {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('imag/hero-bg.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            margin-bottom: 40px;
        }
        
        .welcome-badge {
            background-color: rgba(255, 255, 255, 0.2);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            margin-bottom: 15px;
            display: inline-block;
        }
        
        .service-card {
            border: none;
            border-radius: 10px;
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
        }
        
        .service-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        
        .service-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--primary-color);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .stats-section {
            background-color: var(--secondary-color);
            color: white;
            padding: 50px 0;
        }
        
        .stat-item {
            text-align: center;
            padding: 20px;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--primary-color);
        }
        
        .next-events {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }
        
        .event-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        
        .event-item:last-child {
            border-bottom: none;
        }
        
        .event-date {
            background-color: var(--primary-color);
            color: white;
            border-radius: 8px;
            text-align: center;
            padding: 8px;
            width: 60px;
            margin-right: 15px;
        }
        
        .event-day {
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1;
        }
        
        .event-month {
            font-size: 0.8rem;
            text-transform: uppercase;
        }
        
        .event-details {
            flex-grow: 1;
        }
        
        .event-name {
            font-weight: 600;
            margin: 0;
        }
        
        .event-location {
            color: #777;
            font-size: 0.9rem;
            margin: 0;
        }
        
        footer {
            background-color: var(--secondary-color);
            color: white;
            padding: 30px 0;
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
        
        .user-dropdown {
            margin-left: 15px;
        }
        
        @media (max-width: 767px) {
            .hero-section {
                padding: 60px 0;
            }
            
            .service-card {
                margin-bottom: 20px;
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
                <li class="nav-item"><a class="nav-link active" href="index.php"><i class="fas fa-home"></i> Inicio</a></li>
                <li class="nav-item"><a class="nav-link" href="reservaciones.php"><i class="fas fa-calendar-plus"></i> Reservar</a></li>
                <li class="nav-item"><a class="nav-link" href="mis_reservaciones.php"><i class="fas fa-list-check"></i> Mis Reservaciones</a></li>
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

<header class="hero-section text-center">
    <div class="container">
        <div class="welcome-badge">
            <i class="fas fa-star"></i> Bienvenido, <?php echo htmlspecialchars($nombre_usuario); ?>!
        </div>
        <h1 class="display-4 fw-bold mb-4">Tu Plataforma de Reservación de Eventos</h1>
        <p class="lead mb-5">Reserva salones para tus eventos de manera rápida y sencilla.</p>
        <a href="reservaciones.php" class="btn btn-primary btn-lg">Reservar Ahora <i class="fas fa-arrow-right ms-2"></i></a>
    </div>
</header>

<section class="container mb-5">
    <h2 class="text-center mb-4">Nuestros Servicios</h2>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card service-card">
                <div class="card-body text-center p-4">
                    <div class="service-icon">
                        <i class="fas fa-glass-cheers"></i>
                    </div>
                    <h5 class="card-title">Bodas</h5>
                    <p class="card-text">Espacios elegantes y cuidadosamente diseñados para el día más importante de tu vida.</p>
                    <a href="reservaciones.php?tipo=bodas" class="btn btn-outline-primary">Ver Opciones</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card service-card">
                <div class="card-body text-center p-4">
                    <div class="service-icon">
                        <i class="fas fa-birthday-cake"></i>
                    </div>
                    <h5 class="card-title">Fiestas</h5>
                    <p class="card-text">Celebra tus cumpleaños, aniversarios o cualquier ocasión especial en nuestros salones.</p>
                    <a href="reservaciones.php?tipo=fiestas" class="btn btn-outline-primary">Ver Opciones</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card service-card">
                <div class="card-body text-center p-4">
                    <div class="service-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h5 class="card-title">Conferencias</h5>
                    <p class="card-text">Espacios profesionales para reuniones empresariales, conferencias y capacitaciones.</p>
                    <a href="reservaciones.php?tipo=conferencias" class="btn btn-outline-primary">Ver Opciones</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="stats-section">
    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <div class="stat-item">
                    <div class="stat-number">15+</div>
                    <div class="stat-name">Salones de Eventos</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-item">
                    <div class="stat-number">500+</div>
                    <div class="stat-name">Eventos Realizados</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-item">
                    <div class="stat-number">98%</div>
                    <div class="stat-name">Clientes Satisfechos</div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container my-5">
    <div class="row">
        <div class="col-lg-6">
            <h3 class="mb-4">Próximos Eventos</h3>
            <div class="next-events">
                <?php
                // Aquí normalmente cargarías eventos desde la base de datos
                // Esto es solo un ejemplo estático
                $eventos = [
                    ['dia' => '15', 'mes' => 'ABR', 'nombre' => 'Feria de Bodas 2025', 'ubicacion' => 'Salón Cristal'],
                    ['dia' => '22', 'mes' => 'ABR', 'nombre' => 'Exposición Gastronómica', 'ubicacion' => 'Salón Diamante'],
                    ['dia' => '30', 'mes' => 'ABR', 'nombre' => 'Conferencia Empresarial', 'ubicacion' => 'Salón Ejecutivo']
                ];
                
                foreach ($eventos as $evento):
                ?>
                <div class="event-item">
                    <div class="event-date">
                        <div class="event-day"><?php echo $evento['dia']; ?></div>
                        <div class="event-month"><?php echo $evento['mes']; ?></div>
                    </div>
                    <div class="event-details">
                        <h5 class="event-name"><?php echo $evento['nombre']; ?></h5>
                        <p class="event-location"><i class="fas fa-map-marker-alt me-1"></i> <?php echo $evento['ubicacion']; ?></p>
                    </div>
                    <a href="#" class="btn btn-sm btn-outline-primary ms-2">Ver más</a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-lg-6">
            <h3 class="mb-4">Mis Próximas Reservaciones</h3>
            <div class="next-events">
                <?php
                // Aquí normalmente cargarías las reservaciones del usuario desde la base de datos
                // Esto es solo un ejemplo estático
                $mis_reservaciones = [
                    ['dia' => '18', 'mes' => 'ABR', 'nombre' => 'Reunión Familiar', 'ubicacion' => 'Salón Jardín', 'status' => 'confirmada'],
                ];
                
                if (empty($mis_reservaciones)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <p>No tienes reservaciones próximas.</p>
                        <a href="reservaciones.php" class="btn btn-primary">¡Haz tu primera reservación!</a>
                    </div>
                <?php else:
                    foreach ($mis_reservaciones as $reserva):
                        $statusClass = $reserva['status'] == 'confirmada' ? 'text-success' : 'text-warning';
                        $statusIcon = $reserva['status'] == 'confirmada' ? 'fas fa-check-circle' : 'fas fa-clock';
                ?>
                <div class="event-item">
                    <div class="event-date">
                        <div class="event-day"><?php echo $reserva['dia']; ?></div>
                        <div class="event-month"><?php echo $reserva['mes']; ?></div>
                    </div>
                    <div class="event-details">
                        <h5 class="event-name"><?php echo $reserva['nombre']; ?> <span class="<?php echo $statusClass; ?> fs-6 ms-2"><i class="<?php echo $statusIcon; ?>"></i></span></h5>
                        <p class="event-location"><i class="fas fa-map-marker-alt me-1"></i> <?php echo $reserva['ubicacion']; ?></p>
                    </div>
                    <a href="mis_reservaciones.php" class="btn btn-sm btn-outline-primary ms-2">Gestionar</a>
                </div>
                <?php endforeach;
                endif; ?>
                
                <div class="text-center mt-3">
                    <a href="mis_reservaciones.php" class="btn btn-sm btn-link">Ver todas mis reservaciones <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>
</section>

<footer>
    <div class="container">
        <div class="row">
            <div class="col-md-6 text-center text-md-start">
                <h4>EVENTIFY</h4>
                <p class="mb-0">Reserva salones para tus eventos de manera rápida y sencilla.</p>
            </div>
            <div class="col-md-6 text-center text-md-end">
                <div class="footer-links">
                    <a href="#">Sobre Nosotros</a>
                    <a href="#">Contacto</a>
                    <a href="#">Términos</a>
                    <a href="#">Privacidad</a>
                </div>
                <p class="mt-3">&copy; 2025 EVENTIFY - Todos los derechos reservados.</p>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>