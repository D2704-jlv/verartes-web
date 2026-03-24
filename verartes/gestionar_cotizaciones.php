<?php
session_start();
// Check if user is logged in and has appropriate role (vendedor, admin, or gerente)
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin', 'vendedor', 'gerente'])) {
    header('Location: login.php');
    exit();
}

include 'includes/conexion.php';

// Status filter
$estado_filtro = isset($_GET['estado']) ? $_GET['estado'] : '';
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : '';
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : '';
$buscar = isset($_GET['buscar']) ? $_GET['buscar'] : '';

// Build query with filters
$where_clauses = ["1=1"];

if (!empty($estado_filtro)) {
    $estado_filtro = mysqli_real_escape_string($conexion, $estado_filtro);
    $where_clauses[] = "p.estado = '$estado_filtro'";
}

if (!empty($fecha_inicio)) {
    $fecha_inicio = mysqli_real_escape_string($conexion, $fecha_inicio);
    $where_clauses[] = "DATE(p.fecha) >= '$fecha_inicio'";
}

if (!empty($fecha_fin)) {
    $fecha_fin = mysqli_real_escape_string($conexion, $fecha_fin);
    $where_clauses[] = "DATE(p.fecha) <= '$fecha_fin'";
}

if (!empty($buscar)) {
    $buscar = mysqli_real_escape_string($conexion, $buscar);
    $where_clauses[] = "(c.nombre LIKE '%$buscar%' OR c.correo LIKE '%$buscar%' OR c.telefono LIKE '%$buscar%')";
}

$where_sql = implode(" AND ", $where_clauses);

// Get count of each status
$estados_count = [
    'Pendiente' => 0,
    'En proceso' => 0,
    'Completado' => 0,
    'No contactado' => 0,
    'Cancelado' => 0
];

$count_result = mysqli_query($conexion, "SELECT estado, COUNT(*) as total FROM pedidos GROUP BY estado");
if ($count_result) {
    while ($row = mysqli_fetch_assoc($count_result)) {
        if (isset($estados_count[$row['estado']])) {
            $estados_count[$row['estado']] = $row['total'];
        }
    }
}

// Pagination
$por_pagina = 10;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$inicio = ($pagina - 1) * $por_pagina;

// Get total records for pagination
$total_query = mysqli_query($conexion, "SELECT COUNT(*) as total FROM pedidos p JOIN clientes c ON p.id_cliente = c.id WHERE $where_sql");
$total_registros = mysqli_fetch_assoc($total_query)['total'];
$total_paginas = ceil($total_registros / $por_pagina);

// Get quotations with filters and pagination
$sql = "SELECT p.*, c.nombre as cliente_nombre, c.correo, c.telefono, 
               a.nombre_completo as atendido_nombre
        FROM pedidos p 
        JOIN clientes c ON p.id_cliente = c.id
        LEFT JOIN admin a ON p.atendido_por = a.id
        WHERE $where_sql 
        ORDER BY 
            CASE WHEN p.estado = 'Pendiente' THEN 1
                 WHEN p.estado = 'En proceso' THEN 2
                 ELSE 3 END,
            p.fecha DESC
        LIMIT $inicio, $por_pagina";

$cotizaciones = mysqli_query($conexion, $sql);

// Get list of users who can attend quotations
$usuarios_query = mysqli_query($conexion, "SELECT id, nombre_completo FROM admin WHERE rol IN ('admin', 'vendedor', 'gerente')");
$usuarios = [];
while ($usuario = mysqli_fetch_assoc($usuarios_query)) {
    $usuarios[$usuario['id']] = $usuario['nombre_completo'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verartes | Gestionar Cotizaciones</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .dashboard {
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        .filtros {
            background-color: #f9f9f9;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: end;
        }
        .filtro-grupo {
            flex: 1;
            min-width: 200px;
        }
        .filtro-grupo label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        .filtro-grupo select, .filtro-grupo input {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .btn-filtrar {
            background-color: var(--turquesa);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-reset {
            background-color: #f44336;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
        }
        .estadisticas {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .card-stat {
            flex: 1;
            min-width: 120px;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            color: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .card-stat h3 {
            font-size: 2rem;
            margin: 0;
        }
        .card-stat p {
            margin: 0.5rem 0 0;
        }
        .pendiente { background-color: #ff9800; }
        .proceso { background-color: #2196f3; }
        .completado { background-color: #4caf50; }
        .nocontactado { background-color: #f44336; }
        .cancelado { background-color: #9e9e9e; }
        
        .tabla-cotizaciones {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .tabla-cotizaciones th, .tabla-cotizaciones td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .tabla-cotizaciones th {
            background-color: #f2f2f2;
            position: sticky;
            top: 0;
        }
        .tabla-cotizaciones tbody tr {
            background-color: white; /* Default white background */
        }
        .tabla-cotizaciones tbody tr:hover {
            background-color: #f0f8ff; /* Light blue when hovering */
        }
        .badge {
            padding: 0.35rem 0.65rem;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: bold;
            color: white;
        }
        .badge-pendiente { background-color: #ff9800; }
        .badge-proceso { background-color: #2196f3; }
        .badge-completado { background-color: #4caf50; }
        .badge-nocontactado { background-color: #f44336; }
        .badge-cancelado { background-color: #9e9e9e; }
        
        .acciones {
            display: flex;
            gap: 0.5rem;
        }
        .btn-accion {
            background-color: var(--turquesa);
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-accion:hover {
            opacity: 0.9;
        }
        .paginacion {
            display: flex;
            justify-content: center;
            margin-top: 1.5rem;
            gap: 0.5rem;
        }
        .paginacion a, .paginacion span {
            padding: 0.5rem 0.75rem;
            border-radius: 4px;
            text-decoration: none;
        }
        .paginacion a {
            background-color: var(--turquesa);
            color: white;
        }
        .paginacion span {
            background-color: #ddd;
            color: #666;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            max-width: 500px;
            margin: 10% auto;
            padding: 1.5rem;
            border-radius: 8px;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .close {
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
        }
        .form-grupo {
            margin-bottom: 1rem;
        }
        .form-grupo label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        .form-grupo select, .form-grupo input, .form-grupo textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .form-grupo textarea {
            height: 100px;
            resize: vertical;
        }
        .tooltip {
            position: relative;
            display: inline-block;
        }
        .tooltip .tooltiptext {
            visibility: hidden;
            width: 200px;
            background-color: black;
            color: white;
            text-align: center;
            border-radius: 6px;
            padding: 5px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            transform: translateX(-50%);
            opacity: 0;
            transition: opacity 0.3s;
        }
        .tooltip:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
        }
    </style>
</head>
<body>

<header>
  <nav>
    <ul>
      <li><a href="admin_panel.php">Dashboard</a></li>
      <li><a href="gestionar_productos.php">Gestionar Productos</a></li>
      <li><a href="gestionar_categorias.php">Categorías</a></li>
      <li><a href="usuarios.php">Usuarios</a></li>
      <li><a href="gestionar_cotizaciones.php">Cotizaciones</a></li>
      <li><a href="estadisticas_generales.php">Estadísticas</a></li>
      <li><a href="exportar_datos.php">Exportar Pedidos</a></li>
      <li><a href="logout.php">Cerrar Sesión</a></li>
    </ul>
  </nav>
</header>

<main class="dashboard">
    <h1>Gestión de Cotizaciones</h1>
    <p>Administra las solicitudes de cotización de los clientes.</p>

    <!-- Filtros -->
    <div class="filtros">
        <form action="" method="GET" id="filtro-form">
            <div style="display: flex; flex-wrap: wrap; gap: 1rem;">
                <div class="filtro-grupo">
                    <label for="estado">Estado</label>
                    <select name="estado" id="estado">
                        <option value="">Todos</option>
                        <option value="Pendiente" <?php echo ($estado_filtro == 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="En proceso" <?php echo ($estado_filtro == 'En proceso') ? 'selected' : ''; ?>>En proceso</option>
                        <option value="Completado" <?php echo ($estado_filtro == 'Completado') ? 'selected' : ''; ?>>Completado</option>
                        <option value="No contactado" <?php echo ($estado_filtro == 'No contactado') ? 'selected' : ''; ?>>No contactado</option>
                        <option value="Cancelado" <?php echo ($estado_filtro == 'Cancelado') ? 'selected' : ''; ?>>Cancelado</option>
                    </select>
                </div>
                <div class="filtro-grupo">
                    <label for="fecha_inicio">Desde</label>
                    <input type="date" name="fecha_inicio" id="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                </div>
                <div class="filtro-grupo">
                    <label for="fecha_fin">Hasta</label>
                    <input type="date" name="fecha_fin" id="fecha_fin" value="<?php echo $fecha_fin; ?>">
                </div>
                <div class="filtro-grupo">
                    <label for="buscar">Buscar cliente</label>
                    <input type="text" name="buscar" id="buscar" placeholder="Nombre, correo o teléfono" value="<?php echo $buscar; ?>">
                </div>
                <div class="filtro-grupo" style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn-filtrar">Filtrar</button>
                    <button type="button" class="btn-reset" onclick="window.location='gestionar_cotizaciones.php';">Reiniciar</button>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Estadísticas rápidas -->
    <div class="estadisticas">
        <div class="card-stat pendiente">
            <h3><?php echo $estados_count['Pendiente']; ?></h3>
            <p>Pendientes</p>
        </div>
        <div class="card-stat proceso">
            <h3><?php echo $estados_count['En proceso']; ?></h3>
            <p>En proceso</p>
        </div>
        <div class="card-stat completado">
            <h3><?php echo $estados_count['Completado']; ?></h3>
            <p>Completadas</p>
        </div>
        <div class="card-stat nocontactado">
            <h3><?php echo $estados_count['No contactado']; ?></h3>
            <p>No contactados</p>
        </div>
        <div class="card-stat cancelado">
            <h3><?php echo $estados_count['Cancelado']; ?></h3>
            <p>Cancelados</p>
        </div>
    </div>
    
    <!-- Tabla de cotizaciones -->
    <div style="overflow-x: auto;">
        <table class="tabla-cotizaciones">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Contacto</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Atendido por</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($cotizaciones) > 0): ?>
                    <?php while ($cotizacion = mysqli_fetch_assoc($cotizaciones)): ?>
                        <tr>
                            <td><?php echo $cotizacion['id']; ?></td>
                            <td><?php echo htmlspecialchars($cotizacion['cliente_nombre']); ?></td>
                            <td>
                                <div><?php echo htmlspecialchars($cotizacion['correo']); ?></div>
                                <div><?php echo htmlspecialchars($cotizacion['telefono']); ?></div>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($cotizacion['fecha'])); ?></td>
                            <td>
                                <?php 
                                    $badge_class = '';
                                    switch ($cotizacion['estado']) {
                                        case 'Pendiente': $badge_class = 'badge-pendiente'; break;
                                        case 'En proceso': $badge_class = 'badge-proceso'; break;
                                        case 'Completado': $badge_class = 'badge-completado'; break;
                                        case 'No contactado': $badge_class = 'badge-nocontactado'; break;
                                        case 'Cancelado': $badge_class = 'badge-cancelado'; break;
                                    }
                                ?>
                                <span class="badge <?php echo $badge_class; ?>"><?php echo $cotizacion['estado']; ?></span>
                            </td>
                            <td>
                                <?php 
                                    echo $cotizacion['atendido_por'] ? htmlspecialchars($cotizacion['atendido_nombre']) . '<br>' . 
                                        '<small>(' . date('d/m/Y H:i', strtotime($cotizacion['atendido_fecha'])) . ')</small>' : 
                                        '<span style="color:#999;">Sin asignar</span>';
                                ?>
                            </td>
                            <td>
                                <div class="acciones">
                                    <button class="btn-accion" onclick="verDetalle(<?php echo $cotizacion['id']; ?>)" title="Ver detalle">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-accion" onclick="actualizarEstado(<?php echo $cotizacion['id']; ?>, '<?php echo $cotizacion['estado']; ?>', '<?php echo htmlspecialchars($cotizacion['cliente_nombre'], ENT_QUOTES); ?>')" title="Cambiar estado">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2rem;">No se encontraron cotizaciones con los filtros seleccionados</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Paginación -->
    <?php if ($total_paginas > 1): ?>
        <div class="paginacion">
            <?php if ($pagina > 1): ?>
                <a href="?pagina=<?php echo $pagina - 1; ?>&estado=<?php echo $estado_filtro; ?>&fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&buscar=<?php echo $buscar; ?>"><i class="fas fa-chevron-left"></i></a>
            <?php else: ?>
                <span><i class="fas fa-chevron-left"></i></span>
            <?php endif; ?>
            
            <?php
                $inicio_pag = max(1, $pagina - 2);
                $fin_pag = min($inicio_pag + 4, $total_paginas);
                
                if ($fin_pag - $inicio_pag < 4 && $total_paginas > 5) {
                    $inicio_pag = max(1, $total_paginas - 4);
                }
                
                for ($i = $inicio_pag; $i <= $fin_pag; $i++):
            ?>
                <?php if ($i == $pagina): ?>
                    <span style="background-color: var(--naranja);"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?pagina=<?php echo $i; ?>&estado=<?php echo $estado_filtro; ?>&fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&buscar=<?php echo $buscar; ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($pagina < $total_paginas): ?>
                <a href="?pagina=<?php echo $pagina + 1; ?>&estado=<?php echo $estado_filtro; ?>&fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&buscar=<?php echo $buscar; ?>"><i class="fas fa-chevron-right"></i></a>
            <?php else: ?>
                <span><i class="fas fa-chevron-right"></i></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <!-- Modal para actualizar estado -->
    <div id="actualizarEstadoModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Actualizar estado de cotización</h2>
                <span class="close">&times;</span>
            </div>
            <form id="formActualizarEstado" action="actualizar_cotizacion.php" method="POST">
                <input type="hidden" name="cotizacion_id" id="cotizacion_id">
                
                <div class="form-grupo">
                    <label for="cliente_nombre">Cliente</label>
                    <input type="text" id="cliente_nombre" readonly>
                </div>
                
                <div class="form-grupo">
                    <label for="estado_actual">Estado actual</label>
                    <input type="text" id="estado_actual" readonly>
                </div>
                
                <div class="form-grupo">
                    <label for="nuevo_estado">Nuevo estado</label>
                    <select name="nuevo_estado" id="nuevo_estado" required>
                        <option value="Pendiente">Pendiente</option>
                        <option value="En proceso">En proceso</option>
                        <option value="Completado">Completado</option>
                        <option value="No contactado">No contactado</option>
                        <option value="Cancelado">Cancelado</option>
                    </select>
                </div>
                
                <div class="form-grupo">
                    <label for="observaciones">Observaciones</label>
                    <textarea name="observaciones" id="observaciones" placeholder="Añade notas o comentarios sobre esta actualización..."></textarea>
                </div>
                
                <button type="submit" class="btn-filtrar" style="width: 100%;">Actualizar estado</button>
            </form>
        </div>
    </div>
    
    <!-- Modal para ver detalles -->
    <div id="detalleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detalles de la cotización</h2>
                <span class="close">&times;</span>
            </div>
            <div id="detalleContenido">
                <!-- El contenido se cargará dinámicamente -->
                <div style="text-align: center; padding: 2rem;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem;"></i>
                    <p>Cargando detalles...</p>
                </div>
            </div>
        </div>
    </div>
</main>

<footer>
  <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
</footer>

<script>
    // Modal de actualizar estado
    const actualizarEstadoModal = document.getElementById('actualizarEstadoModal');
    const detalleModal = document.getElementById('detalleModal');
    const closeButtons = document.getElementsByClassName('close');

    // Cerrar modales al hacer clic en X
    for (let i = 0; i < closeButtons.length; i++) {
        closeButtons[i].onclick = function() {
            actualizarEstadoModal.style.display = "none";
            detalleModal.style.display = "none";
        }
    }

    // Cerrar modales al hacer clic fuera de ellos
    window.onclick = function(event) {
        if (event.target == actualizarEstadoModal) {
            actualizarEstadoModal.style.display = "none";
        }
        if (event.target == detalleModal) {
            detalleModal.style.display = "none";
        }
    }

    // Función para mostrar el modal de actualizar estado
    function actualizarEstado(id, estadoActual, clienteNombre) {
        document.getElementById('cotizacion_id').value = id;
        document.getElementById('cliente_nombre').value = clienteNombre;
        document.getElementById('estado_actual').value = estadoActual;
        document.getElementById('nuevo_estado').value = estadoActual;
        actualizarEstadoModal.style.display = "block";
    }

    // Función para mostrar el modal de detalles
    function verDetalle(id) {
        detalleModal.style.display = "block";
        document.getElementById('detalleContenido').innerHTML = '<div style="text-align: center; padding: 2rem;"><i class="fas fa-spinner fa-spin" style="font-size: 2rem;"></i><p>Cargando detalles...</p></div>';
        
        // Cargar detalles mediante AJAX
        fetch('obtener_detalle_cotizacion.php?id=' + id)
            .then(response => response.text())
            .then(data => {
                document.getElementById('detalleContenido').innerHTML = data;
            })
            .catch(error => {
                document.getElementById('detalleContenido').innerHTML = '<div style="text-align: center; padding: 2rem;"><i class="fas fa-exclamation-triangle" style="font-size: 2rem; color: #f44336;"></i><p>Error al cargar los detalles. Inténtalo de nuevo.</p></div>';
                console.error('Error:', error);
            });
    }

    // Validación del formulario
    document.getElementById('formActualizarEstado').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const cotizacion_id = document.getElementById('cotizacion_id').value;
        const nuevoEstado = document.getElementById('nuevo_estado').value;
        const observaciones = document.getElementById('observaciones').value;
        
        Swal.fire({
            title: '¿Confirmar actualización?',
            text: `¿Estás seguro de cambiar el estado de la cotización #${cotizacion_id} a "${nuevoEstado}"?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#4caf50',
            cancelButtonColor: '#f44336',
            confirmButtonText: 'Sí, actualizar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData(this);
                formData.append('usuario_id', <?php echo $_SESSION['id']; ?>);
                
                fetch('actualizar_cotizacion.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            title: '¡Actualizado!',
                            text: data.message,
                            icon: 'success',
                            confirmButtonColor: '#4a6da7'
                        }).then(() => {
                            actualizarEstadoModal.style.display = "none";
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({
                            title: 'Error',
                            text: data.message,
                            icon: 'error',
                            confirmButtonColor: '#4a6da7'
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        title: 'Error',
                        text: 'Ha ocurrido un error en la comunicación con el servidor.',
                        icon: 'error',
                        confirmButtonColor: '#4a6da7'
                    });
                    console.error('Error:', error);
                });
            }
        });
    });
</script>

</body>
</html>
