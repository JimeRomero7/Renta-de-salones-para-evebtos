<!-- Footer -->
<footer class="py-5" style="background-color: #2C3E50; color: white;">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <h5 style="color: #18BC9C; font-weight: 600;">EVENTIFY</h5>
                <p class="mt-3">Sistema de gestión de salones para eventos</p>
                <div class="mt-4">
                    <a href="#" class="text-white me-3"><i class="fas fa-facebook fa-lg"></i></a>
                    <a href="#" class="text-white me-3"><i class="fas fa-instagram fa-lg"></i></a>
                    <a href="#" class="text-white me-3"><i class="fas fa-twitter fa-lg"></i></a>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <h5 style="color: #18BC9C; font-weight: 600;">Enlaces Rápidos</h5>
                <ul class="list-unstyled mt-3">
                    <li class="mb-2"><a href="index.php" class="text-white text-decoration-none hover-effect"><i class="fas fa-angle-right me-2" style="color: #18BC9C;"></i>Inicio</a></li>
                    <li class="mb-2"><a href="salones.php" class="text-white text-decoration-none hover-effect"><i class="fas fa-angle-right me-2" style="color: #18BC9C;"></i>Salones</a></li>
                    <li class="mb-2"><a href="servicios.php" class="text-white text-decoration-none hover-effect"><i class="fas fa-angle-right me-2" style="color: #18BC9C;"></i>Servicios</a></li>
                    <li class="mb-2"><a href="contacto.php" class="text-white text-decoration-none hover-effect"><i class="fas fa-angle-right me-2" style="color: #18BC9C;"></i>Contacto</a></li>
                </ul>
            </div>
            <div class="col-md-4 mb-4">
                <h5 style="color: #18BC9C; font-weight: 600;">Contacto</h5>
                <ul class="list-unstyled mt-3">
                    <li class="mb-3 d-flex align-items-start">
                        <i class="fas fa-map-marker-alt mt-1 me-3" style="color: #18BC9C;"></i>
                        <span>Av. Principal #123, Ciudad</span>
                    </li>
                    <li class="mb-3 d-flex align-items-start">
                        <i class="fas fa-phone mt-1 me-3" style="color: #18BC9C;"></i>
                        <span>(123) 456-7890</span>
                    </li>
                    <li class="mb-3 d-flex align-items-start">
                        <i class="fas fa-envelope mt-1 me-3" style="color: #18BC9C;"></i>
                        <span>info@eventify.com</span>
                    </li>
                </ul>
            </div>
        </div>
        <hr style="border-color: rgba(255,255,255,0.1);">
        <div class="text-center">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> EVENTIFY. Todos los derechos reservados.</p>
        </div>
    </div>
</footer>

<!-- Estilo adicional para el hover en enlaces -->
<style>
    .hover-effect:hover {
        color: #18BC9C !important;
        transition: color 0.3s ease;
    }
    
    footer a:hover {
        color: #18BC9C !important;
        transition: color 0.3s ease;
    }
</style>