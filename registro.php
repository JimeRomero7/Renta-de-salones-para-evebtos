<?php
// registro.php - Script para procesar el registro de usuarios

// Iniciar sesión
session_start();

// Verificar si el usuario ya ha iniciado sesión
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: index.php");
    exit;
}

// Incluir archivo de configuración
require_once "config.php";

// Definir variables e inicializar con valores vacíos
$nombre = $apellido = $email = $telefono = $password = $confirm_password = $tipo_usuario = "";
$nombre_err = $apellido_err = $email_err = $telefono_err = $password_err = $confirm_password_err = $tipo_usuario_err = "";

// Procesar datos del formulario cuando se envía
if($_SERVER["REQUEST_METHOD"] == "POST"){
 
    // Validar nombre
    if(empty(trim($_POST["nombre"]))){
        $nombre_err = "Por favor ingrese su nombre.";
    } else{
        $nombre = trim($_POST["nombre"]);
    }
    
    // Validar apellido
    if(empty(trim($_POST["apellido"]))){
        $apellido_err = "Por favor ingrese su apellido.";
    } else{
        $apellido = trim($_POST["apellido"]);
    }
    
    // Validar email
    if(empty(trim($_POST["email"]))){
        $email_err = "Por favor ingrese un email.";
    } else{
        // Preparar consulta
        $sql = "SELECT id_usuario FROM usuarios WHERE email = ?";
        
        if($stmt = mysqli_prepare($conn, $sql)){
            // Vincular variables a la consulta preparada como parámetros
            mysqli_stmt_bind_param($stmt, "s", $param_email);
            
            // Establecer parámetros
            $param_email = trim($_POST["email"]);
            
            // Intentar ejecutar la consulta preparada
            if(mysqli_stmt_execute($stmt)){
                /* almacenar resultado */
                mysqli_stmt_store_result($stmt);
                
                if(mysqli_stmt_num_rows($stmt) == 1){
                    $email_err = "Este email ya está en uso.";
                } else{
                    $email = trim($_POST["email"]);
                }
            } else{
                echo "¡Ups! Algo salió mal. Por favor, inténtalo de nuevo más tarde.";
            }

            // Cerrar declaración
            mysqli_stmt_close($stmt);
        }
    }
    
    // Validar teléfono
    $telefono = trim($_POST["telefono"]);
    
    // Validar contraseña
    if(empty(trim($_POST["password"]))){
        $password_err = "Por favor ingrese una contraseña.";     
    } elseif(strlen(trim($_POST["password"])) < 6){
        $password_err = "La contraseña debe tener al menos 6 caracteres.";
    } else{
        $password = trim($_POST["password"]);
    }
    
    // Validar confirmación de contraseña
    if(empty(trim($_POST["confirm_password"]))){
        $confirm_password_err = "Por favor confirme la contraseña.";     
    } else{
        $confirm_password = trim($_POST["confirm_password"]);
        if(empty($password_err) && ($password != $confirm_password)){
            $confirm_password_err = "Las contraseñas no coinciden.";
        }
    }

    // Validar tipo de usuario
    if(isset($_POST["tipo_usuario"])){
        $tipo_usuario = trim($_POST["tipo_usuario"]);
        if($tipo_usuario !== "cliente" && $tipo_usuario !== "admin"){
            $tipo_usuario_err = "Tipo de usuario no válido.";
        }
    } else {
        $tipo_usuario = "cliente"; // Por defecto
    }
    
    // Verificar errores de entrada antes de insertar en la base de datos
    if(empty($nombre_err) && empty($apellido_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err) && empty($tipo_usuario_err)){
        
        // Preparar consulta de inserción
        $sql = "INSERT INTO usuarios (nombre, apellido, email, telefono, password, tipo_usuario) VALUES (?, ?, ?, ?, ?, ?)";
         
        if($stmt = mysqli_prepare($conn, $sql)){
            // Vincular variables a la consulta preparada como parámetros
            mysqli_stmt_bind_param($stmt, "ssssss", $param_nombre, $param_apellido, $param_email, $param_telefono, $param_password, $param_tipo_usuario);
            
            // Establecer parámetros
            $param_nombre = $nombre;
            $param_apellido = $apellido;
            $param_email = $email;
            $param_telefono = $telefono;
            $param_password = password_hash($password, PASSWORD_DEFAULT); // Crea un hash de la contraseña
            $param_tipo_usuario = $tipo_usuario;
            
            // Intentar ejecutar la consulta preparada
            if(mysqli_stmt_execute($stmt)){
                // Redireccionar a la página de inicio de sesión
                header("location: login.php");
            } else{
                echo "¡Ups! Algo salió mal. Por favor, inténtalo de nuevo más tarde.";
            }

            // Cerrar declaración
            mysqli_stmt_close($stmt);
        }
    }
    
    // Cerrar conexión
    mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - EVENTIFY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .register-container {
            max-width: 550px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0px 0px 20px rgba(0, 0, 0, 0.1);
        }
        .btn-primary {
            background-color: #2C3E50;
            border: none;
        }
        .btn-primary:hover {
            background-color: #1A252F;
        }
        .logo {
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-container">
            <div class="logo">
                <h2>EVENTIFY</h2>
                <p class="text-muted">Crear una nueva cuenta</p>
            </div>
            
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control <?php echo (!empty($nombre_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $nombre; ?>" id="nombre" required>
                        <span class="invalid-feedback"><?php echo $nombre_err; ?></span>
                    </div>
                    <div class="col-md-6">
                        <label for="apellido" class="form-label">Apellido</label>
                        <input type="text" name="apellido" class="form-control <?php echo (!empty($apellido_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $apellido; ?>" id="apellido" required>
                        <span class="invalid-feedback"><?php echo $apellido_err; ?></span>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label">Correo Electrónico</label>
                    <input type="email" name="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $email; ?>" id="email" placeholder="ejemplo@correo.com" required>
                    <span class="invalid-feedback"><?php echo $email_err; ?></span>
                </div>
                
                <div class="mb-3">
                    <label for="telefono" class="form-label">Teléfono</label>
                    <input type="tel" name="telefono" class="form-control <?php echo (!empty($telefono_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $telefono; ?>" id="telefono" placeholder="(+34) 123 456 789">
                    <span class="invalid-feedback"><?php echo $telefono_err; ?></span>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $password; ?>" id="password" required>
                    <span class="invalid-feedback"><?php echo $password_err; ?></span>
                    <div class="form-text">La contraseña debe tener al menos 6 caracteres.</div>
                </div>
                
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirmar Contraseña</label>
                    <input type="password" name="confirm_password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $confirm_password; ?>" id="confirm_password" required>
                    <span class="invalid-feedback"><?php echo $confirm_password_err; ?></span>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Tipo de Usuario</label>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="tipo_usuario" id="tipo_cliente" value="cliente" <?php echo (empty($tipo_usuario) || $tipo_usuario === "cliente") ? "checked" : ""; ?>>
                        <label class="form-check-label" for="tipo_cliente">
                            Cliente
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="tipo_usuario" id="tipo_admin" value="admin" <?php echo ($tipo_usuario === "admin") ? "checked" : ""; ?>>
                        <label class="form-check-label" for="tipo_admin">
                            Administrador
                        </label>
                    </div>
                    <?php if(!empty($tipo_usuario_err)): ?>
                        <div class="text-danger"><?php echo $tipo_usuario_err; ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="d-grid gap-2 mb-3">
                    <button type="submit" class="btn btn-primary btn-lg">Registrarse</button>
                </div>
                
                <p class="text-center">¿Ya tienes una cuenta? <a href="login.php">Inicia sesión aquí</a></p>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>