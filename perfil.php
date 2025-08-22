<?php
// Iniciar sesión
session_start();

// Verificar si el usuario ha iniciado sesión, si no, redirigir a la página de login
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// Incluir archivo de configuración
require_once "config.php";

// Definir variables e inicializar con valores vacíos
$nombre = $apellido = $email = $telefono = "";
$nombre_err = $apellido_err = $email_err = $telefono_err = $password_err = $password_confirm_err = "";
$id_usuario = $_SESSION["id"] ?? 0;
$mensaje = "";
$mensaje_tipo = "";

// Obtener datos actuales del usuario
if($id_usuario > 0) {
    $sql = "SELECT nombre, apellido, email, telefono FROM usuarios WHERE id = ?";
    
    if($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $id_usuario);
        
        if(mysqli_stmt_execute($stmt)) {
            mysqli_stmt_store_result($stmt);
            
            if(mysqli_stmt_num_rows($stmt) == 1) {
                mysqli_stmt_bind_result($stmt, $nombre, $apellido, $email, $telefono);
                mysqli_stmt_fetch($stmt);
            } else {
                $mensaje = "Error: No se encontró el usuario en la base de datos.";
                $mensaje_tipo = "danger";
            }
        } else {
            $mensaje = "Error: No se pudo ejecutar la consulta.";
            $mensaje_tipo = "danger";
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $mensaje = "Error: No se pudo preparar la consulta.";
        $mensaje_tipo = "danger";
    }
}

// Procesar datos del formulario cuando se envía
if($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validar nombre
    if(empty(trim($_POST["nombre"]))) {
        $nombre_err = "Por favor ingrese su nombre.";
    } else {
        $nombre = trim($_POST["nombre"]);
    }
    
    // Validar apellido
    if(empty(trim($_POST["apellido"]))) {
        $apellido_err = "Por favor ingrese su apellido.";
    } else {
        $apellido = trim($_POST["apellido"]);
    }
    
    // Validar email
    if(empty(trim($_POST["email"]))) {
        $email_err = "Por favor ingrese su email.";
    } else {
        // Preparar una declaración select
        $sql = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
        
        if($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "si", $param_email, $id_usuario);
            
            $param_email = trim($_POST["email"]);
            
            if(mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);
                
                if(mysqli_stmt_num_rows($stmt) == 1) {
                    $email_err = "Este email ya está en uso.";
                } else {
                    $email = trim($_POST["email"]);
                }
            } else {
                $mensaje = "Algo salió mal al verificar el email. Por favor, inténtelo de nuevo.";
                $mensaje_tipo = "danger";
            }
            
            mysqli_stmt_close($stmt);
        }
    }
    
    // Validar teléfono
    $telefono = trim($_POST["telefono"]);
    
    // Validar contraseña
    $new_password = trim($_POST["new_password"] ?? "");
    $confirm_password = trim($_POST["confirm_password"] ?? "");
    
    if(!empty($new_password)) {
        if(strlen($new_password) < 6) {
            $password_err = "La contraseña debe tener al menos 6 caracteres.";
        } elseif($new_password != $confirm_password) {
            $password_confirm_err = "Las contraseñas no coinciden.";
        }
    }
    
    // Verificar errores de entrada antes de actualizar en la base de datos
    if(empty($nombre_err) && empty($apellido_err) && empty($email_err) && empty($password_err) && empty($password_confirm_err)) {
        
        // Preparar la consulta SQL según se actualice o no la contraseña
        if(empty($new_password)) {
            $sql = "UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, telefono = ? WHERE id = ?";
            $params = "ssssi";
            $param_values = [$nombre, $apellido, $email, $telefono, $id_usuario];
        } else {
            $sql = "UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, telefono = ?, password = ? WHERE id = ?";
            $params = "sssssi";
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $param_values = [$nombre, $apellido, $email, $telefono, $hashed_password, $id_usuario];
        }
        
        if($stmt = mysqli_prepare($link, $sql)) {
            // Vincular parámetros de manera dinámica
            mysqli_stmt_bind_param($stmt, $params, ...$param_values);
            
            // Intentar ejecutar la declaración preparada
            if(mysqli_stmt_execute($stmt)) {
                // Actualizar las variables de sesión
                $_SESSION["nombre"] = $nombre;
                $_SESSION["apellido"] = $apellido;
                $_SESSION["email"] = $email;
                
                $mensaje = "Perfil actualizado con éxito.";
                $mensaje_tipo = "success";
            } else {
                $mensaje = "Error al actualizar el perfil: " . mysqli_error($link);
                $mensaje_tipo = "danger";
            }
            
            // Cerrar declaración
            mysqli_stmt_close($stmt);
        } else {
            $mensaje = "Error al preparar la consulta: " . mysqli_error($link);
            $mensaje_tipo = "danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EVENTIFY - Editar Perfil</title>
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
        
        .profile-header {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('imag/hero-bg.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
        }
        
        .profile-form {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        footer {
            background-color: var(--secondary-color);
            color: white;
            padding: 30px 0;
            margin-top: 50px;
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
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home"></i> Inicio</a></li>
                <li class="nav-item"><a class="nav-link" href="reservaciones.php"><i class="fas fa-calendar-plus"></i> Reservar</a></li>
                <li class="nav-item"><a class="nav-link" href="mis_reservaciones.php"><i class="fas fa-list-check"></i> Mis Reservaciones</a></li>
                <?php if(isset($_SESSION["tipo_usuario"]) && $_SESSION["tipo_usuario"] == 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="admin_panel.php"><i class="fas fa-cogs"></i> Panel Admin</a></li>
                <?php endif; ?>
            </ul>
            <div class="dropdown user-dropdown">
                <button class="btn btn-outline-light dropdown-toggle" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION["nombre"] . ' ' . $_SESSION["apellido"]); ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                    <li><a class="dropdown-item active" href="perfil.php"><i class="fas fa-user-edit"></i> Editar Perfil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<header class="profile-header text-center">
    <div class="container">
        <h1 class="display-4 fw-bold">Editar Perfil</h1>
        <p class="lead">Actualiza tu información personal</p>
    </div>
</header>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <?php if(!empty($mensaje)): ?>
                <div class="alert alert-<?php echo $mensaje_tipo ?: 'success'; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <div class="profile-form">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="nombre" class="form-label">Nombre</label>
                            <input type="text" name="nombre" id="nombre" class="form-control <?php echo (!empty($nombre_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($nombre); ?>">
                            <div class="invalid-feedback"><?php echo $nombre_err; ?></div>
                        </div>
                        <div class="col-md-6">
                            <label for="apellido" class="form-label">Apellido</label>
                            <input type="text" name="apellido" id="apellido" class="form-control <?php echo (!empty($apellido_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($apellido); ?>">
                            <div class="invalid-feedback"><?php echo $apellido_err; ?></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($email); ?>">
                        <div class="invalid-feedback"><?php echo $email_err; ?></div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="tel" name="telefono" id="telefono" class="form-control" value="<?php echo htmlspecialchars($telefono); ?>">
                    </div>
                    
                    <hr class="my-4">
                    <h5>Cambiar Contraseña</h5>
                    <p class="text-muted small">Deja estos campos en blanco si no deseas cambiar tu contraseña.</p>
                    
                    <div class="mb-3">
                        <label for="new_password" class="form-label">Nueva Contraseña</label>
                        <input type="password" name="new_password" id="new_password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                        <div class="invalid-feedback"><?php echo $password_err; ?></div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirmar Nueva Contraseña</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control <?php echo (!empty($password_confirm_err)) ? 'is-invalid' : ''; ?>">
                        <div class="invalid-feedback"><?php echo $password_confirm_err; ?></div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                        <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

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
<script>
// Script para mostrar mensajes de alerta y ocultarlos después de 5 segundos
document.addEventListener('DOMContentLoaded', function() {
    // Obtener todos los alerts dismissibles
    var alerts = document.querySelectorAll('.alert-dismissible');
    
    // Para cada alerta, configurar un temporizador para ocultarla
    alerts.forEach(function(alert) {
        setTimeout(function() {
            var closeButton = alert.querySelector('.btn-close');
            if (closeButton) {
                closeButton.click();
            }
        }, 5000); // 5000 ms = 5 segundos
    });
});
</script>
</body>
</html>