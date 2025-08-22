<?php
// Iniciar sesión
session_start();

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['id_usuario']) || $_SESSION['tipo_usuario'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Incluir el archivo de configuración
require_once 'config.php';

// Parámetros de paginación
$registros_por_pagina = 10;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina - 1) * $registros_por_pagina;

// Filtros
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$filtro_fecha = isset($_GET['fecha']) ? $_GET['fecha'] : '';
$filtro_salon = isset($_GET['salon']) ? (int)$_GET['salon'] : '';

// Construir consulta SQL con filtros
$where_clauses = [];
$params = [];
$tipos = "";

if (!empty($filtro_estado)) {
    $where_clauses[] = "r.estado = ?";
    $params[] = $filtro_estado;
    $tipos .= "s";
}

if (!empty($filtro_fecha)) {
    $where_clauses[] = "r.fecha_evento = ?";
    $params[] = $filtro_fecha;
    $tipos .= "s";
}

if (!empty($filtro_salon)) {
    $where_clauses[] = "r.id_salon = ?";
    $params[] = $filtro_salon;
    $tipos .= "i";
}

$where_sql = !empty($where_clauses) ? " WHERE " . implode(" AND ", $where_clauses) : "";

// Consulta para obtener el total de registros con filtros
$sql_total = "SELECT COUNT(*) as total FROM reservaciones r" . $where_sql;
$stmt_total = $conn->prepare($sql_total);

if (!empty($params)) {
    $stmt_total->bind_param($tipos, ...$params);
}

$stmt_total->execute();
$result_total = $stmt_total->get_result();
$row_total = $result_total->fetch_assoc();
$total_registros = $row_total['total'];

// Calcular el total de páginas
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Consulta para obtener reservaciones con filtros y paginación
$sql = "SELECT r.id_reservacion, CONCAT(u.nombre, ' ', u.apellido) as cliente, 
        s.nombre as salon, r.fecha_evento, r.hora_inicio, r.hora_fin, 
        r.num_invitados, r.tipo_evento, r.precio_total, r.fecha_reservacion, r.estado
        FROM reservaciones r
        JOIN usuarios u ON r.id_usuario = u.id_usuario
        JOIN salones s ON r.id_salon = s.id_salon" . $where_sql . "
        ORDER BY r.fecha_reservacion DESC
        LIMIT ?, ?";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $params[] = $offset;
    $params[] = $registros_por_pagina;
    $stmt->bind_param($tipos . "ii", ...$params);
} else {
    $stmt->bind_param("ii", $offset, $registros_por_pagina);
}

$stmt->execute();
$result = $stmt->get_result();

// Obtener lista de salones para el filtro
$sql_salones = "SELECT id_salon, nombre FROM salones ORDER BY nombre";
$result_salones = $conn->query($sql_salones);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Reservaciones - EVENTIFY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .sidebar {
            background-color: #2C3E50;
            min-height: 100vh;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 10px 20px;
            margin-bottom: 5px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }
        .sidebar .nav-link i {
            margin-right: 10px;
        }
        .content-section {
            padding: 20px;
        }
        .btn-primary {
            background-color: #2C3E50;
            border: none;
        }
        .btn-primary:hover {
            background-color: #1A252F;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2 col-md-3 sidebar p-0">
                <div class="d-flex flex-column p-3">
                    <h4 class="text-center mb-4">EVENTIFY</h4>
                    <span class="text-center mb-4">Panel de Administrador</span>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a href="dashboard.php" class="nav-link">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_reservaciones.php" class="nav-link active">
                                <i class="bi bi-calendar-event"></i> Reservaciones
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_salones.php" class="nav-link">
                                <i class="bi bi-building"></i> Salones
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_usuarios.php" class="nav-link">
                                <i class="bi bi-people"></i> Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_servicios.php" class="nav-link">
                                <i class="bi bi-box-seam"></i> Servicios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_config.php" class="nav-link">
                                <i class="bi bi-gear"></i> Configuración
                            </a>
                        </li>
                        <li class="nav-item mt-5">
                            <a href="logout.php" class="nav-link">
                                <i class="bi bi-box-arrow-left"></i> Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-10 col-md-9">
                <div class="content-section">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>Administración de Reservaciones</h2>
                    </div>
                    
                    <!-- Filtros -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Filtros</h5>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="admin_reservaciones.php" class="row g-3">
                                <div class="col-md-3">
                                    <label for="estado" class="form-label">Estado</label>
                                    <select name="estado" id="estado" class="form-select">
                                        <option value="">Todos</option>
                                        <option value="pendiente" <?php echo $filtro_estado == 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                        <option value="confirmada" <?php echo $filtro_estado == 'confirmada' ? 'selected' : ''; ?>>Confirmada</option>
                                        <option value="cancelada" <?php echo $filtro_estado == 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="fecha" class="form-label">Fecha</label>
                                    <input type="date" class="form-control" id="fecha" name="fecha" value="<?php echo $filtro_fecha; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="salon" class="form-label">Salón</label>
                                    <select name="salon" id="salon" class="form-select">
                                        <option value="">Todos</option>
                                        <?php while($salon = $result_salones->fetch_assoc()): ?>
                                        <option value="<?php echo $salon['id_salon']; ?>" <?php echo $filtro_salon == $salon['id_salon'] ? 'selected' : ''; ?>>
                                            <?php echo $salon['nombre']; ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2">Filtrar</button>
                                    <a href="admin_reservaciones.php" class="btn btn-secondary">Limpiar</a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Tabla de Reservaciones -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Listado de Reservaciones</h5>
                            <a href="crear_reservacion.php" class="btn btn-sm btn-primary">Nueva Reservación</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Cliente</th>
                                            <th>Salón</th>
                                            <th>Fecha</th>
                                            <th>Hora</th>
                                            <th>Tipo</th>
                                            <th>Total</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result->num_rows > 0): ?>
                                            <?php while ($reservacion = $result->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo $reservacion['id_reservacion']; ?></td>
                                                    <td><?php echo $reservacion['cliente']; ?></td>
                                                    <td><?php echo $reservacion['salon']; ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($reservacion['fecha_evento'])); ?></td>
                                                    <td><?php echo substr($reservacion['hora_inicio'], 0, 5) . ' - ' . substr($reservacion['hora_fin'], 0, 5); ?></td>
                                                    <td><?php echo $reservacion['tipo_evento']; ?></td>
                                                    <td>$<?php echo number_format($reservacion['precio_total'], 2); ?></td>
                                                    <td>
                                                        <?php 
                                                        $badge_class = '';
                                                        switch ($reservacion['estado']) {
                                                            case 'confirmada':
                                                                $badge_class = 'bg-success';
                                                                break;
                                                            case 'pendiente':
                                                                $badge_class = 'bg-warning text-dark';
                                                                break;
                                                            case 'cancelada':
                                                                $badge_class = 'bg-danger';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $badge_class; ?>">
                                                            <?php echo ucfirst($reservacion['estado']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <a href="ver_reservacion.php?id=<?php echo $reservacion['id_reservacion']; ?>" class="btn btn-sm btn-outline-primary">Ver</a>
                                                            <a href="editar_reservacion.php?id=<?php echo $reservacion['id_reservacion']; ?>" class="btn btn-sm btn-outline-secondary">Editar</a>
                                                            <button type="button" class="btn btn-sm btn-outline-danger delete-btn" data-id="<?php echo $reservacion['id_reservacion']; ?>">Eliminar</button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="9" class="text-center">No se encontraron reservaciones</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Paginación -->
                            <?php if ($total_paginas > 1): ?>
                            <nav aria-label="Page navigation" class="mt-4">
                                <ul class="pagination justify-content-center">
                                    <li class="page-item <?php echo $pagina <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?pagina=<?php echo $pagina-1; ?>&estado=<?php echo $filtro_estado; ?>&fecha=<?php echo $filtro_fecha; ?>&salon=<?php echo $filtro_salon; ?>" aria-label="Previous">
                                            <span aria-hidden="true">&laquo;</span>
                                        </a>
                                    </li>
                                    <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                                        <li class="page-item <?php echo $pagina == $i ? 'active' : ''; ?>">
                                            <a class="page-link" href="?pagina=<?php echo $i; ?>&estado=<?php echo $filtro_estado; ?>&fecha=<?php echo $filtro_fecha; ?>&salon=<?php echo $filtro_salon; ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?php echo $pagina >= $total_paginas ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?pagina=<?php echo $pagina+1; ?>&estado=<?php echo $filtro_estado; ?>&fecha=<?php echo $filtro_fecha; ?>&salon=<?php echo $filtro_salon; ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Confirmación Eliminar -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirmar eliminación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    ¿Está seguro que desea eliminar esta reservación? Esta acción no se puede deshacer.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <a href="#" id="confirmDelete" class="btn btn-danger">Eliminar</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Modal de confirmación de eliminación
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        const deleteButtons = document.querySelectorAll('.delete-btn');
        const confirmDelete = document.getElementById('confirmDelete');
        
        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                confirmDelete.href = `eliminar_reservacion.php?id=${id}`;
                deleteModal.show();
            });
        });
    });
    </script>
</body>
</html>