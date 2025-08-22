<?php
session_start();
require_once "config.php";

// Consulta para obtener todos los salones disponibles
$sql = "SELECT * FROM salones WHERE disponible = 1";
$result = $conn->query($sql);

// Título de la página
$titulo = "Salones disponibles - EVENTIFY";
include("includes/header.php");
?>

<div class="container py-5">
    <h1 class="mb-4">Nuestros Salones</h1>
    
    <div class="row">
        <?php
        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                // Obtener primera imagen del salón para mostrar como principal
                $sql_img = "SELECT url_imagen FROM galeria WHERE id_salon = ? LIMIT 1";
                $stmt_img = $conn->prepare($sql_img);
                $stmt_img->bind_param("i", $row["id_salon"]);
                $stmt_img->execute();
                $img_result = $stmt_img->get_result();
                $imagen = "assets/img/salon-default.jpg"; // Imagen por defecto
                
                if ($img_result->num_rows > 0) {
                    $img_row = $img_result->fetch_assoc();
                    $imagen = $img_row["url_imagen"];
                }
                
                // Mostrar tarjeta del salón
                echo '<div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="'.$imagen.'" class="card-img-top" alt="'.$row["nombre"].'" style="height: 200px; object-fit: cover;">
                        <div class="card-body">
                            <h5 class="card-title">'.$row["nombre"].'</h5>
                            <p class="card-text">'.substr($row["descripcion"], 0, 100).'...</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="h5 mb-0">$'.number_format($row["precio"], 2).'</span>
                                <span>Capacidad: '.$row["capacidad"].' personas</span>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="d-grid">
                                <a href="salon_detalle.php?id='.$row["id_salon"].'" class="btn btn-primary">Ver detalles</a>
                            </div>
                        </div>
                    </div>
                </div>';
            }
        } else {
            echo '<div class="col-12"><p class="alert alert-info">No hay salones disponibles actualmente.</p></div>';
        }
        ?>
    </div>
</div>

<?php
include("includes/footer.php");
$conn->close();
?>