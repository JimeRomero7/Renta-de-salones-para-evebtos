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
$registros_por_pagina = 15;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina - 1) * $registros_por_pagina;

// Filtros
$filtro_tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$filtro_nombre = isset($_GET['nombre']) ? $_GET['nombre'] : '';

// Construir consulta SQL con filtros
$where_clauses = [];
$params = [];
$tipos = "";

if (!empty($filtro_tipo)) {
    $where_clauses[] = "tipo_usuario = ?";
    $params[] = $filtro_tipo;
    $tipos .= "s";
}

if (!empty($filtro_nombre)) {
    $where_clauses[] = "(nombre LIKE ? OR apellido LIKE ? OR email LIKE ?)";
    $busqueda = "%$filtro_nombre%";
    $params[] = $busqueda;
    $params[] = $busqueda;
    $params[] = $busqueda;
    $tipos .= "sss";
}

$where_sql = !empty($where_clauses) ? " WHERE " . implode(" AND ", $where_clauses) : "";

// Consulta para obtener el total de registros con filtros
$sql_total = "SELECT COUNT(*) as total FROM usuarios" . $where_sql;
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

// Consulta para obtener usuarios con filtros y paginación
$sql = "SELECT id_usuario, nombre, apellido, email, telefono, tipo_usuario, 
        fecha_registro, ultimo_acceso, activo
        FROM usuarios" . $where_sql . "
        ORDER BY fecha_registro DESC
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
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Usuarios - EVENTIFY</title>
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
                            <a href="admin_reservaciones.php" class="nav-link">
                                <i class="bi bi-calendar-event"></i> Reservaciones
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_salones.php" class="nav-link">
                                <i class="bi bi-building"></i> Salones
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admin_usuarios.php" class="nav-link active">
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
                        <h2>Administración de Usuarios</h2>
                        <a href="crear_usuario.php" class="btn btn-primary">
                            <i class="bi bi-person-plus"></i> Nuevo Usuario
                        </a>
                    </div>
                    
                    <!-- Filtros -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Filtros</h5>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="admin_usuarios.php" class="row g-3">
                                <div class="col-md-4">
                                    <label for="tipo" class="form-label">Tipo de usuario</label>
                                    <select name="tipo" id="tipo" class="form-select">
                                        <option value="">Todos</option>
                                        <option value="admin" <?php echo $filtro_tipo == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                        <option value="cliente" <?php echo $filtro_tipo == 'cliente' ? 'selected' : ''; ?>>Cliente</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="nombre" class="form-label">Buscar por nombre, apellido o email</label>
                                    <input type="text" class="form-control" id="nombre" name="nombre" value="<?php echo htmlspecialchars($filtro_nombre); ?>">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2">Filtrar</button>
                                    <a href="admin_usuarios.php" class="btn btn-secondary">Limpiar</a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Tabla de Usuarios -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Listado de Usuarios</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nombre</th>
                                            <th>Email</th>
                                            <th>Teléfono</th>
                                            <th>Tipo</th>
                                            <th>Registro</th>
                                            <th>Último acceso</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result->num_rows > 0): ?>
                                            <?php while ($usuario = $result->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo $usuario['id_usuario']; ?></td>
                                                    <td><?php echo $usuario['nombre'] . ' ' . $usuario['apellido']; ?></td>
                                                    <td><?php echo $usuario['email']; ?></td>
                                                    <td><?php echo $usuario['telefono']; ?></td>
                                                    <td>
                                                        <span class="badge <?php echo $usuario['tipo_usuario'] == 'admin' ? 'bg-danger' : 'bg-info'; ?>">
                                                            <?php echo ucfirst($usuario['tipo_usuario']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?></td>
                                                    <td><?php echo !empty($usuario['ultimo_acceso']) ? date('d/m/Y H:i', strtotime($usuario['ultimo_acceso'])) : 'Nunca'; ?></td>
                                                    <td>
                                                        <span class="badge <?php echo $usuario['activo'] ? 'bg-success' : 'bg-secondary'; ?>">
                                                            <?php echo $usuario['activo'] ? 'Activo' : 'Inactivo'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <a href="ver_usuario.php?id=<?php echo $usuario['id_usuario']; ?>" class="btn btn-sm btn-outline-primary">Ver</a>
                                                            <a href="editar_usuario.php?id=<?php echo $usuario['id_usuario']; ?>" class="btn btn-sm btn-outline-secondary">Editar</a>
                                                            <button type="button" class="btn btn-sm btn-outline-danger toggle-estado" data-id="<?php echo $usuario['id_usuario']; ?>" data-activo="<?php echo $usuario['activo']; ?>">
                                                                <?php echo $usuario['activo'] ? 'Desactivar' : 'Activar'; ?>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="9" class="text-center">No se encontraron usuarios</td>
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
                                        <a class="page-link" href="?pagina=<?php echo $pagina-1; ?>&tipo=<?php echo $filtro_tipo; ?>&nombre=<?php echo urlencode($filtro_nombre); ?>" aria-label="Previous">
                                            <span aria-hidden="true">&laquo;</span>
                                        </a>
                                    </li>
                                    <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                                        <li class="page-item <?php echo $pagina == $i ? 'active' : ''; ?>">
                                            <a class="page-link" href="?pagina=<?php echo $i; ?>&tipo=<?php echo $filtro_tipo; ?>&nombre=<?php echo urlencode($filtro_nombre); ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?php echo $pagina >= $total_paginas ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?pagina=<?php echo $pagina+1; ?>&tipo=<?php echo $filtro_tipo; ?>&nombre=<?php echo urlencode($filtro_nombre); ?>" aria-label="Next">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Manejador para los botones de activar/desactivar usuario
        const toggleButtons = document.querySelectorAll('.toggle-estado');
        
        toggleButtons.forEach(button => {
            button.addEventListener('click', function() {
                const userId = this.getAttribute('data-id');
                const activo = this.getAttribute('data-activo') === '1' ? 0 : 1;
                
                if (confirm('¿Está seguro de cambiar el estado de este usuario?')) {
                    // Enviar solicitud AJAX para cambiar estado
                    fetch('toggle_usuario.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `id_usuario=${userId}&activo=${activo}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Actualizar la interfaz y actualizar la página
                            alert(data.message);
                            location.reload();
                        } else {
                            // Mostrar mensaje de error
                            alert('Error al cambiar el estado: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Ocurrió un error al procesar la solicitud.');
                    });
                }
            });
        });
    });
    </script>
</body>
</html>