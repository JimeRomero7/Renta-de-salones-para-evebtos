<?php
// Iniciar sesión para manejar datos del usuario
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['id_usuario'])) {
    // Redirigir al login si no hay sesión activa
    header("Location: login.php?redirect=realizar_pago.php");
    exit;
}

// Verificar si se recibió el ID de reservación
if (!isset($_GET['id_reservacion']) || empty($_GET['id_reservacion'])) {
    $_SESSION['error_mensaje'] = "No se ha especificado una reservación para el pago.";
    header("Location: mis_reservaciones.php");
    exit;
}

$id_reservacion = intval($_GET['id_reservacion']);

// Conexión a la base de datos
$db_host = "localhost";
$db_user = "root";
$db_password = "";
$db_name = "EVENTIFY";

$conn = new mysqli($db_host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Obtener información de la reservación - Usar consulta preparada
$sql = "SELECT r.*, s.nombre as nombre_salon, s.imagen as imagen_salon 
        FROM reservaciones r 
        INNER JOIN salones s ON r.id_salon = s.id_salon 
        WHERE r.id_reservacion = ? AND r.id_usuario = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $id_reservacion, $_SESSION['id_usuario']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error_mensaje'] = "La reservación especificada no existe o no pertenece a tu cuenta.";
    header("Location: mis_reservaciones.php");
    exit;
}

$reservacion = $result->fetch_assoc();

// Verificar si ya se completó el pago
if ($reservacion['estado_pago'] == 'Completado') {
    $_SESSION['error_mensaje'] = "Esta reservación ya ha sido pagada completamente.";
    header("Location: mis_reservaciones.php");
    exit;
}

// Calcular total y anticipo
$total = $reservacion['precio_total'];
$anticipo = $total * 0.5; // 50% de anticipo

// Obtener servicios adicionales de la reservación
$servicios = [];
$sql_servicios = "SELECT s.nombre, s.precio 
                 FROM detalle_servicios ds 
                 INNER JOIN servicios_adicionales s ON ds.id_servicio = s.id_servicio 
                 WHERE ds.id_reservacion = ?";
$stmt_servicios = $conn->prepare($sql_servicios);
$stmt_servicios->bind_param("i", $id_reservacion);
$stmt_servicios->execute();
$result_servicios = $stmt_servicios->get_result();

while ($servicio = $result_servicios->fetch_assoc()) {
    $servicios[] = $servicio;
}

// Procesar el formulario de pago
$mensaje = "";
$tipo_mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar datos del formulario
    $metodo_pago = $_POST['metodo_pago'] ?? '';
    $monto_pago = floatval($_POST['monto_pago'] ?? 0);
    $numero_tarjeta = $_POST['numero_tarjeta'] ?? '';
    $nombre_tarjeta = $_POST['nombre_tarjeta'] ?? '';
    $fecha_expiracion = $_POST['fecha_expiracion'] ?? '';
    $cvv = $_POST['cvv'] ?? '';
    
    // Validaciones básicas
    $errores = [];
    
    if (empty($metodo_pago)) {
        $errores[] = "Debe seleccionar un método de pago.";
    }
    
    if ($monto_pago <= 0) {
        $errores[] = "El monto de pago debe ser mayor a cero.";
    }
    
    if ($monto_pago > $total) {
        $errores[] = "El monto de pago no puede ser mayor al total de la reservación.";
    }
    
    // Validaciones específicas para tarjeta
    if ($metodo_pago == "Tarjeta") {
        if (empty($numero_tarjeta) || strlen(preg_replace('/\s+/', '', $numero_tarjeta)) < 15) {
            $errores[] = "El número de tarjeta no es válido.";
        }
        
        if (empty($nombre_tarjeta)) {
            $errores[] = "Debe ingresar el nombre del titular de la tarjeta.";
        }
        
        if (empty($fecha_expiracion) || !preg_match('/^\d{2}\/\d{2}$/', $fecha_expiracion)) {
            $errores[] = "La fecha de expiración debe tener el formato MM/YY.";
        }
        
        if (empty($cvv) || !preg_match('/^\d{3,4}$/', $cvv)) {
            $errores[] = "El código CVV debe tener entre 3 y 4 dígitos.";
        }
    }
    
    // Si no hay errores, procesar el pago
    if (empty($errores)) {
        // Generar un número de referencia de pago único
        $referencia_pago = "PAY-" . time() . "-" . rand(1000, 9999);
        
        // Insertar registro de pago - Usar consulta preparada
        $sql_pago = "INSERT INTO pagos (id_reservacion, monto, metodo_pago, referencia, fecha_pago) 
                    VALUES (?, ?, ?, ?, NOW())";
        $stmt_pago = $conn->prepare($sql_pago);
        $stmt_pago->bind_param("idss", $id_reservacion, $monto_pago, $metodo_pago, $referencia_pago);
        
        if ($stmt_pago->execute()) {
            // Actualizar estado de la reservación
            $nuevo_estado = ($monto_pago >= $total) ? 'Completado' : 'Parcial';
            
            $sql_update = "UPDATE reservaciones SET 
                          estado_pago = ?,
                          ultima_actualizacion = NOW() 
                          WHERE id_reservacion = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("si", $nuevo_estado, $id_reservacion);
            
            if ($stmt_update->execute()) {
                // Redirigir a la página de confirmación
                $_SESSION['success_mensaje'] = "El pago se ha procesado correctamente. Referencia: " . $referencia_pago;
                header("Location: confirmacion_pago.php?ref=" . $referencia_pago);
                exit;
            } else {
                $mensaje = "Error al actualizar el estado de la reservación: " . $stmt_update->error;
                $tipo_mensaje = "danger";
            }
        } else {
            $mensaje = "Error al procesar el pago: " . $stmt_pago->error;
            $tipo_mensaje = "danger";
        }
    } else {
        $mensaje = "Por favor corrija los siguientes errores:<br>" . implode("<br>", $errores);
        $tipo_mensaje = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Realizar Pago - EVENTIFY</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        .payment-card {
            border: 1px solid #ddd;
            border-radius: 10px;
            overflow: hidden;
        }
        .payment-card-header {
            background-color: #f8f9fa;
            padding: 15px;
            border-bottom: 1px solid #ddd;
        }
        .payment-icon {
            font-size: 24px;
            margin-right: 10px;
        }
        .payment-summary {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
        .payment-detail {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .payment-detail:last-child {
            border-bottom: none;
        }
        .payment-method {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .payment-method.selected {
            border-color: #0d6efd;
            background-color: #f0f7ff;
        }
        .card-input {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            width: 100%;
            margin-bottom: 15px;
        }
        .cc-icon {
            position: absolute;
            right: 25px;
            top: 42px;
            font-size: 24px;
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
                        <a class="nav-link" href="reservaciones.php">Reservaciones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="mis_reservaciones.php">Mis reservaciones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contacto.php">Contacto</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenido Principal -->
    <div class="container my-5">
        <h1 class="text-center mb-4">Realizar Pago</h1>
        
        <?php if (!empty($mensaje)): ?>
        <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
            <?php echo $mensaje; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Detalles de la reservación -->
            <div class="col-md-5">
                <div class="payment-summary mb-4">
                    <h4 class="mb-4">Resumen de la Reservación</h4>
                    
                    <div class="card mb-3">
                        <div class="row g-0">
                            <div class="col-md-4">
                                <img src="<?php echo htmlspecialchars($reservacion['imagen_salon'] ?? 'imagenes/salones/default.jpg'); ?>" class="img-fluid rounded-start h-100" alt="Salón" style="object-fit: cover;">
                            </div>
                            <div class="col-md-8">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($reservacion['nombre_salon']); ?></h5>
                                    <p class="card-text mb-1">
                                        <i class="bi bi-calendar-event"></i> 
                                        <?php echo date('d/m/Y', strtotime($reservacion['fecha_evento'])); ?>
                                    </p>
                                    <p class="card-text mb-1">
                                        <i class="bi bi-clock"></i> 
                                        <?php echo date('H:i', strtotime($reservacion['hora_inicio'])); ?> - 
                                        <?php echo date('H:i', strtotime($reservacion['hora_fin'])); ?>
                                    </p>
                                    <p class="card-text">
                                        <i class="bi bi-people"></i> 
                                        <?php echo $reservacion['num_invitados']; ?> invitados
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <h5 class="mb-3">Detalle del Precio</h5>
                    
                    <div class="payment-detail">
                        <span>Precio base del salón</span>
                        <span>$<?php echo number_format($reservacion['precio_base'], 2); ?></span>
                    </div>
                    
                    <?php if (!empty($servicios)): ?>
                        <?php foreach ($servicios as $servicio): ?>
                        <div class="payment-detail">
                            <span><?php echo htmlspecialchars($servicio['nombre']); ?></span>
                            <span>$<?php echo number_format($servicio['precio'], 2); ?></span>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <div class="payment-detail">
                        <strong>Total</strong>
                        <strong>$<?php echo number_format($total, 2); ?></strong>
                    </div>
                    
                    <div class="payment-detail text-primary">
                        <strong>Anticipo requerido (50%)</strong>
                        <strong>$<?php echo number_format($anticipo, 2); ?></strong>
                    </div>
                    
                    <?php if ($reservacion['estado_pago'] == 'Pendiente'): ?>
                        <div class="alert alert-warning mt-3">
                            <i class="bi bi-exclamation-triangle"></i> 
                            Se requiere un anticipo de al menos el 50% para confirmar su reservación.
                        </div>
                    <?php elseif ($reservacion['estado_pago'] == 'Parcial'): ?>
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle"></i> 
                            Ha realizado un pago parcial. Puede completar el pago restante cuando lo desee.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Formulario de pago -->
            <div class="col-md-7">
                <div class="payment-card">
                    <div class="payment-card-header">
                        <h4 class="mb-0"><i class="bi bi-credit-card payment-icon"></i> Información de Pago</h4>
                    </div>
                    <div class="card-body">
                        <form id="paymentForm" method="POST" action="">
                            <div class="mb-4">
                                <label class="form-label">Seleccione el método de pago:</label>
                                
                                <div class="payment-method" data-method="Tarjeta">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="metodo_pago" id="metodoPagoTarjeta" value="Tarjeta" required>
                                        <label class="form-check-label" for="metodoPagoTarjeta">
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-credit-card me-2"></i>
                                                <div>
                                                    <strong>Tarjeta de Crédito/Débito</strong>
                                                    <div class="small text-muted">Visa, Mastercard, American Express</div>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="payment-method" data-method="PayPal">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="metodo_pago" id="metodoPagoPayPal" value="PayPal" required>
                                        <label class="form-check-label" for="metodoPagoPayPal">
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-paypal me-2"></i>
                                                <div>
                                                    <strong>PayPal</strong>
                                                    <div class="small text-muted">Pague de forma segura con su cuenta PayPal</div>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="payment-method" data-method="Transferencia">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="metodo_pago" id="metodoPagoTransferencia" value="Transferencia" required>
                                        <label class="form-check-label" for="metodoPagoTransferencia">
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-bank me-2"></i>
                                                <div>
                                                    <strong>Transferencia Bancaria</strong>
                                                    <div class="small text-muted">Transferencia directa a nuestra cuenta bancaria</div>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Campos para Tarjeta de Crédito -->
                            <div id="tarjetaFields" class="payment-fields" style="display: none;">
                                <div class="mb-3 position-relative">
                                    <label for="numeroTarjeta" class="form-label">Número de Tarjeta</label>
                                    <input type="text" class="form-control" id="numeroTarjeta" name="numero_tarjeta" placeholder="1234 5678 9012 3456">
                                    <span class="cc-icon"><i class="bi bi-credit-card"></i></span>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="nombreTitular" class="form-label">Nombre del Titular</label>
                                    <input type="text" class="form-control" id="nombreTitular" name="nombre_tarjeta" placeholder="Como aparece en la tarjeta">
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="fechaExpiracion" class="form-label">Fecha de Expiración</label>
                                        <input type="text" class="form-control" id="fechaExpiracion" name="fecha_expiracion" placeholder="MM/YY">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="cvv" class="form-label">CVV</label>
                                        <input type="password" class="form-control" id="cvv" name="cvv" placeholder="123">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Campos para PayPal -->
                            <div id="paypalFields" class="payment-fields" style="display: none;">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> 
                                    Será redirigido al sitio de PayPal para completar su pago de forma segura.
                                </div>
                            </div>
                            
                            <!-- Campos para Transferencia Bancaria -->
                            <div id="transferenciaFields" class="payment-fields" style="display: none;">
                                <div class="alert alert-info">
                                    <p><strong>Datos para la transferencia:</strong></p>
                                    <p>Banco: BANCOPPEL</p>
                                    <p>Titular: EVENTIFY S.A. DE C.V.</p>
                                    <p>CLABE: 137 XXX XXX XXX XXX XX</p>
                                    <p>Referencia: RES-<?php echo $id_reservacion; ?></p>
                                    <p class="mb-0"><small>Por favor, envíe el comprobante de pago a pagos@eventify.com</small></p>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="montoPago" class="form-label">Monto a pagar</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="montoPago" name="monto_pago" min="<?php echo $anticipo; ?>" max="<?php echo $total; ?>" value="<?php echo $anticipo; ?>" step="0.01">
                                </div>
                                <div class="form-text">
                                    Monto mínimo requerido: $<?php echo number_format($anticipo, 2); ?> (50% de anticipo)
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">Procesar Pago</button>
                                <a href="mis_reservaciones.php" class="btn btn-outline-secondary">Cancelar</a>
                            </div>
                        </form>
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
                        <li><a href="contacto.php" class="text-white">Contacto</a></li>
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
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Manejo de los métodos de pago
        const paymentMethods = document.querySelectorAll('.payment-method');
        const paymentFields = document.querySelectorAll('.payment-fields');
        const radioButtons = document.querySelectorAll('input[name="metodo_pago"]');
        
        // Función para mostrar los campos del método seleccionado
        function showPaymentFields(method) {
            // Ocultar todos los campos de pago
            paymentFields.forEach(field => {
                field.style.display = 'none';
            });
            
            // Mostrar los campos correspondientes al método seleccionado
            if (method === 'Tarjeta') {
                document.getElementById('tarjetaFields').style.display = 'block';
            } else if (method === 'PayPal') {
                document.getElementById('paypalFields').style.display = 'block';
            } else if (method === 'Transferencia') {
                document.getElementById('transferenciaFields').style.display = 'block';
            }
        }
        
        // Event listeners para los métodos de pago
        paymentMethods.forEach(method => {
            method.addEventListener('click', function() {
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;
                
                // Quitar la clase 'selected' de todos los métodos
                paymentMethods.forEach(m => m.classList.remove('selected'));
                
                // Añadir la clase 'selected' al método seleccionado
                this.classList.add('selected');
                
                // Mostrar los campos correspondientes
                showPaymentFields(radio.value);
            });
        });
        
        // Event listener para los radio buttons
        radioButtons.forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.checked) {
                    showPaymentFields(this.value);
                }
            });
        });
        
        // Formatear el número de tarjeta mientras se escribe
        const numeroTarjeta = document.getElementById('numeroTarjeta');
        if (numeroTarjeta) {
            numeroTarjeta.addEventListener('input', function(e) {
                // Eliminar espacios y caracteres no numéricos
                let value = this.value.replace(/\D/g, '');
                
                // Insertar un espacio cada 4 dígitos
                if (value.length > 0) {
                    value = value.match(new RegExp('.{1,4}', 'g')).join(' ');
                }
                
                this.value = value;
                
                // Determinar el tipo de tarjeta basado en el primer dígito
                const firstDigit = value.charAt(0);
                const icon = document.querySelector('.cc-icon i');
                
                if (firstDigit === '4') {
                    icon.className = 'bi bi-credit-card-2-front';
                    icon.setAttribute('title', 'Visa');
                } else if (firstDigit === '5') {
                    icon.className = 'bi bi-credit-card-2-back';
                    icon.setAttribute('title', 'Mastercard');
                } else if (firstDigit === '3') {
                    icon.className = 'bi bi-credit-card';
                    icon.setAttribute('title', 'American Express');
                } else {
                    icon.className = 'bi bi-credit-card';
                    icon.removeAttribute('title');
                }
            });
        }
        
        // Formatear la fecha de expiración mientras se escribe
        const fechaExpiracion = document.getElementById('fechaExpiracion');
        if (fechaExpiracion) {
            fechaExpiracion.addEventListener('input', function(e) {
                let value = this.value.replace(/\D/g, '');
                
                if (value.length > 2) {
                    value = value.substring(0, 2) + '/' + value.substring(2, 4);
                }
                
                this.value = value;
            });
        }
        
        // Validar el formulario antes de enviar
        const paymentForm = document.getElementById('paymentForm');
        if (paymentForm) {
            paymentForm.addEventListener('submit', function(e) {
                const metodoPago = document.querySelector('input[name="metodo_pago"]:checked');
                const montoPago = document.getElementById('montoPago');
                
                if (!metodoPago) {
                    e.preventDefault();
                    alert('Por favor, seleccione un método de pago');
                    return;
                }
                
                if (!montoPago.value || parseFloat(montoPago.value) < parseFloat(montoPago.min)) {
                    e.preventDefault();
                    alert('El monto de pago debe ser al menos el 50% del total de la reservación');
                    return;
                }
                
                // Validar campos específicos del método de pago
                if (metodoPago.value === 'Tarjeta') {
                    const numeroTarjeta = document.getElementById('numeroTarjeta');
                    const nombreTitular = document.getElementById('nombreTitular');
                    const fechaExpiracion = document.getElementById('fechaExpiracion');
                    const cvv = document.getElementById('cvv');
                    
                    if (!numeroTarjeta.value || numeroTarjeta.value.replace(/\s/g, '').length < 15) {
                        e.preventDefault();
                        alert('Por favor, ingrese un número de tarjeta válido');
                        return;
                    }
                    
                    if (!nombreTitular.value) {
                        e.preventDefault();
                        alert('Por favor, ingrese el nombre del titular de la tarjeta');
                        return;
                    }
                    
                    if (!fechaExpiracion.value || !fechaExpiracion.value.match(/^\d{2}\/\d{2}$/)) {
                        e.preventDefault();
                        alert('Por favor, ingrese una fecha de expiración válida (MM/YY)');
                        return;
                    }
                    
                    if (!cvv.value || !cvv.value.match(/^\d{3,4}$/)) {
                        e.preventDefault();
                        alert('Por favor, ingrese un código CVV válido');
                        return;
                    }
                }
            });
        }
    });
    </script>
</body>
</html>