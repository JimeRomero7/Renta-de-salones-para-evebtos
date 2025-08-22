<?php
// Iniciar sesión
session_start();

// Verificar si el usuario ya está logueado, si es así, redirigir según su tipo
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    // Redirigir según el tipo de usuario
    if($_SESSION["tipo_usuario"] === "admin"){
        header("location: dashboard.php");
    } else {
        header("location: index.php");
    }
    exit;
}

// Incluir archivo de configuración
require_once "config.php";

// Variables para los mensajes de error
$email_err = $password_err = $login_err = "";
$email = "";

// Definir el tipo de login por defecto (cliente o admin)
$login_type = isset($_GET['type']) ? $_GET['type'] : 'cliente';

// Procesamiento del formulario cuando se envía
if($_SERVER["REQUEST_METHOD"] == "POST"){
    
    // Capturar el tipo de login desde el formulario
    $login_type = $_POST['login_type'] ?? 'cliente';
    
    // Validar el email
    if(empty(trim($_POST["email"]))){
        $email_err = "Por favor ingresa tu correo electrónico.";
    } else{
        $email = trim($_POST["email"]);
    }
    
    // Validar la contraseña
    if(empty(trim($_POST["password"]))){
        $password_err = "Por favor ingresa tu contraseña.";
    } else{
        $password = trim($_POST["password"]);
    }
    
    // Verificar credenciales
    if(empty($email_err) && empty($password_err)){
        // Preparar la consulta SQL
        $sql = "SELECT id_usuario, nombre, apellido, email, password, tipo_usuario FROM usuarios WHERE email = ?";
        
        if($stmt = $conn->prepare($sql)){
            // Vincular parámetros
            $stmt->bind_param("s", $param_email);
            $param_email = $email;
            
            // Ejecutar la consulta
            if($stmt->execute()){
                // Almacenar resultado
                $stmt->store_result();
                
                // Verificar si el email existe, si es así verificar la contraseña
                if($stmt->num_rows == 1){
                    // Vincular las variables de resultado
                    $stmt->bind_result($id_usuario, $nombre, $apellido, $email_db, $hashed_password, $tipo_usuario);
                    if($stmt->fetch()){
                        // Verificamos la contraseña
                        if(password_verify($password, $hashed_password)){
                            // Verificar si el tipo de usuario coincide con el formulario de inicio de sesión
                            if($login_type === 'admin' && $tipo_usuario !== 'admin'){
                                $login_err = "Este usuario no tiene permisos de administrador.";
                            } 
                            else {
                                // La contraseña es correcta, crear variables de sesión
                                $_SESSION["loggedin"] = true;
                                $_SESSION["id_usuario"] = $id_usuario;
                                $_SESSION["email"] = $email_db;
                                $_SESSION["nombre"] = $nombre;
                                $_SESSION["apellido"] = $apellido;
                                $_SESSION["tipo_usuario"] = $tipo_usuario;
                                
                                // Forzar escritura de la sesión
                                session_write_close();
                                
                                // Redirigir según el tipo de usuario
                                if($tipo_usuario === "admin"){
                                    header("location: dashboard.php");
                                } else {
                                    header("location: index.php");
                                }
                                exit;
                            }
                        } else{
                            // La contraseña no es válida
                            $login_err = "El correo electrónico o la contraseña son incorrectos.";
                        }
                    }
                } else{
                    // El email no existe
                    $login_err = "El correo electrónico no está registrado.";
                }
            } else{
                $login_err = "Ocurrió un error al ejecutar la consulta.";
            }
            
            // Cerrar la sentencia
            $stmt->close();
        } else {
            $login_err = "Error en la preparación de la consulta.";
        }
    }
    
    // Cerrar la conexión
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EVENTIFY - Iniciar Sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --primary-dark: #2980b9;
            --secondary-color: #2c3e50;
            --admin-color: #e74c3c;
            --admin-dark: #c0392b;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-form {
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            width: 100%;
        }
        
        .logo {
            font-weight: 700;
            font-size: 24px;
            text-align: center;
            margin-bottom: 20px;
            color: var(--secondary-color);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .btn-danger {
            background-color: var(--admin-color);
            border-color: var(--admin-color);
        }
        
        .btn-danger:hover {
            background-color: var(--admin-dark);
            border-color: var(--admin-dark);
        }
        
        .nav-tabs .nav-link {
            color: var(--secondary-color);
            font-weight: 500;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .nav-tabs .nav-link.admin {
            color: var(--admin-color);
        }
        
        .nav-tabs .nav-link.admin.active {
            color: var(--admin-color);
            border-color: var(--admin-color) var(--admin-color) #fff;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="login-form">
                    <div class="logo">EVENTIFY</div>
                    
                    <!-- Pestañas de navegación -->
                    <ul class="nav nav-tabs mb-4" id="loginTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?php echo ($login_type === 'cliente') ? 'active' : ''; ?>" 
                                    id="cliente-tab" data-bs-toggle="tab" 
                                    data-bs-target="#cliente-tab-pane" type="button" 
                                    role="tab" aria-controls="cliente-tab-pane" 
                                    aria-selected="<?php echo ($login_type === 'cliente') ? 'true' : 'false'; ?>">
                                <i class="fas fa-user me-2"></i>Cliente
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link admin <?php echo ($login_type === 'admin') ? 'active' : ''; ?>" 
                                    id="admin-tab" data-bs-toggle="tab" 
                                    data-bs-target="#admin-tab-pane" type="button" 
                                    role="tab" aria-controls="admin-tab-pane" 
                                    aria-selected="<?php echo ($login_type === 'admin') ? 'true' : 'false'; ?>">
                                <i class="fas fa-user-shield me-2"></i>Administrador
                            </button>
                        </li>
                    </ul>
                    
                    <!-- Contenido de las pestañas -->
                    <div class="tab-content" id="loginTabContent">
                        <!-- Pestaña de Cliente -->
                        <div class="tab-pane fade <?php echo ($login_type === 'cliente') ? 'show active' : ''; ?>" 
                             id="cliente-tab-pane" role="tabpanel" 
                             aria-labelledby="cliente-tab" tabindex="0">
                            
                            <h4 class="text-center mb-4">Iniciar Sesión como Cliente</h4>
                            
                            <?php if(!empty($login_err) && $login_type === 'cliente'): ?>
                                <div class="alert alert-danger"><?php echo $login_err; ?></div>
                            <?php endif; ?>
                            
                            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                                <input type="hidden" name="login_type" value="cliente">
                                <div class="mb-3">
                                    <label for="email-cliente" class="form-label">Correo Electrónico</label>
                                    <input type="email" name="email" id="email-cliente" class="form-control <?php echo (!empty($email_err) && $login_type === 'cliente') ? 'is-invalid' : ''; ?>" value="<?php echo ($login_type === 'cliente') ? $email : ''; ?>">
                                    <span class="invalid-feedback"><?php echo $email_err; ?></span>
                                </div>
                                <div class="mb-3">
                                    <label for="password-cliente" class="form-label">Contraseña</label>
                                    <input type="password" name="password" id="password-cliente" class="form-control <?php echo (!empty($password_err) && $login_type === 'cliente') ? 'is-invalid' : ''; ?>">
                                    <span class="invalid-feedback"><?php echo $password_err; ?></span>
                                </div>
                                <div class="mb-3">
                                    <button type="submit" class="btn btn-primary w-100">Iniciar Sesión</button>
                                </div>
                                <p class="text-center">¿No tienes una cuenta? <a href="registro.php">Regístrate aquí</a>.</p>
                            </form>
                        </div>
                        
                        <!-- Pestaña de Administrador -->
                        <div class="tab-pane fade <?php echo ($login_type === 'admin') ? 'show active' : ''; ?>" 
                             id="admin-tab-pane" role="tabpanel" 
                             aria-labelledby="admin-tab" tabindex="0">
                            
                            <h4 class="text-center mb-4">Iniciar Sesión como Administrador</h4>
                            
                            <?php if(!empty($login_err) && $login_type === 'admin'): ?>
                                <div class="alert alert-danger"><?php echo $login_err; ?></div>
                            <?php endif; ?>
                            
                            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                                <input type="hidden" name="login_type" value="admin">
                                <div class="mb-3">
                                    <label for="email-admin" class="form-label">Correo Electrónico</label>
                                    <input type="email" name="email" id="email-admin" class="form-control <?php echo (!empty($email_err) && $login_type === 'admin') ? 'is-invalid' : ''; ?>" value="<?php echo ($login_type === 'admin') ? $email : ''; ?>">
                                    <span class="invalid-feedback"><?php echo $email_err; ?></span>
                                </div>
                                <div class="mb-3">
                                    <label for="password-admin" class="form-label">Contraseña</label>
                                    <input type="password" name="password" id="password-admin" class="form-control <?php echo (!empty($password_err) && $login_type === 'admin') ? 'is-invalid' : ''; ?>">
                                    <span class="invalid-feedback"><?php echo $password_err; ?></span>
                                </div>
                                <div class="mb-3">
                                    <button type="submit" class="btn btn-danger w-100">Iniciar Sesión como Admin</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mantener la pestaña activa después del envío del formulario
        document.addEventListener('DOMContentLoaded', function() {
            const triggerTabList = [].slice.call(document.querySelectorAll('#loginTab button'));
            triggerTabList.forEach(function(triggerEl) {
                const tabTrigger = new bootstrap.Tab(triggerEl);
                triggerEl.addEventListener('click', function(event) {
                    event.preventDefault();
                    tabTrigger.show();
                    // Actualizar el valor del campo oculto según la pestaña seleccionada
                    const forms = document.querySelectorAll('form');
                    forms.forEach(form => {
                        const hiddenInput = form.querySelector('input[name="login_type"]');
                        if (hiddenInput) {
                            hiddenInput.value = this.id.replace('-tab', '');
                        }
                    });
                });
            });
        });
    </script>
</body>
</html>