<?php
session_start();
require_once "config.php";

// Verificar si es administrador
if (!isset($_SESSION["id_usuario"]) || $_SESSION["tipo_usuario"] != "admin") {
    header("location: login.php");
    exit;
}

$mensaje = "";
$error = "";

// Procesar formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Obtener datos del formulario
    $nombre = trim($_POST["nombre"]);
    $descripcion = trim($_POST["descripcion"]);
    $capacidad = (int)$_POST["capacidad"];
    $precio = (float)$_POST["precio"];
    $disponible = isset($_POST["disponible"]) ? 1 : 0;
    $wifi = isset($_POST["wifi"]) ? 1 : 0;
    $estacionamiento = isset($_POST["estacionamiento"]) ? 1 : 0;
    $catering = isset($_POST["catering"]) ? 1 : 0;
    $aire_acondicionado = isset($_POST["aire_acondicionado"]) ? 1 : 0;
    $proyector = isset($_POST["proyector"]) ? 1 : 0;
    $sonido = isset($_POST["sonido"]) ? 1 : 0;
    
    // Validar datos
    if (empty($nombre) || empty($descripcion) || $capacidad <= 0 || $precio <= 0) {
        $error = "Por favor, completa todos los campos requeridos correctamente.";
    } else {
        // Insertar nuevo salón
        $sql = "INSERT INTO salones (nombre, descripcion, capacidad, precio, disponible, wifi, estacionamiento, catering, aire_acondicionado, proyector, sonido) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssiiiiiiiii", $nombre, $descripcion, $capacidad, $precio, $disponible, $wifi, $estacionamiento, $catering, $aire_acondicionado, $proyector, $sonido);
        
        if ($stmt->execute()) {
            $id_salon = $stmt->insert_id;
            $mensaje = "Salón agregado correctamente.";
            
            // Procesar imagen si se subió
            if (isset($_FILES["imagen"]) && $_FILES["imagen"]["error"] == 0) {
                $target_dir = "imagenes/salones/";
                
                // Crear directorio si no existe
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES["imagen"]["name"], PATHINFO_EXTENSION);
                $new_filename = "salon_" . $id_salon . "_" . time() . "." . $file_extension;
                $target_file = $target_dir . $new_filename;
                
                // Verificar si es una imagen real
                $check = getimagesize($_FILES["imagen"]["tmp_name"]);
                if ($check !== false) {
                    // Intentar subir el archivo
                    if (move_uploaded_file($_FILES["imagen"]["tmp_name"], $target_file)) {
                        // Actualizar ruta de imagen en la base de datos
                        $sql_img = "UPDATE salones SET imagen = ? WHERE id_salon = ?";
                        $stmt_img = $conn->prepare($sql_img);
                        $stmt_img->bind_param("si", $target_file, $id_salon);
                        
                        if ($stmt_img->execute()) {
                            $mensaje .= " La imagen se ha subido correctamente.";
                        } else {
                            $error .= " Error al actualizar la imagen en la base de datos.";
                        }
                    } else {
                        $error .= " Error al subir la imagen al servidor.";
                    }
                } else {
                    $error .= " El archivo subido no es una imagen válida.";
                }
            }
            
            // Redireccionar después de agregar correctamente
            if (empty($error)) {
                header("location: editar_salon.php?id=" . $id_salon);
                exit;
            }
        } else {
            $error = "Error al agregar el salón: " . $conn->error;
        }
    }
}

// Título de la página
$titulo = "Agregar Nuevo Salón - EVENTIFY";
include("includes/header.php");
?>

<div class="container py-5">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">Agregar Nuevo Salón</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($mensaje)): ?>
                        <div class="alert alert-success"><?php echo $mensaje; ?></div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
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
                            <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*">
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <label class="form-label">Características</label>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="disponible" name="disponible" checked>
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
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">Agregar Salón</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include("includes/footer.php");
$conn->close();
?>