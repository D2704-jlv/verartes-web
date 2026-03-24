<?php
session_start();
// Check if user is logged in and has appropriate role
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin', 'vendedor', 'gerente'])) {
    echo '<p>No tienes permisos para ver esta información.</p>';
    exit();
}

include 'includes/conexion.php';

// Get quotation ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    echo '<p>ID de cotización inválido.</p>';
    exit();
}

// Get quotation details
$query = "SELECT p.*, c.nombre as cliente_nombre, c.correo, c.telefono, 
                 a.nombre_completo as atendido_nombre
          FROM pedidos p 
          JOIN clientes c ON p.id_cliente = c.id
          LEFT JOIN admin a ON p.atendido_por = a.id
          WHERE p.id = $id";

$resultado = mysqli_query($conexion, $query);

if (!$resultado || mysqli_num_rows($resultado) == 0) {
    echo '<p>No se encontró la cotización solicitada.</p>';
    exit();
}

$cotizacion = mysqli_fetch_assoc($resultado);

// Get products in quotation
$producto_ids = explode(',', $cotizacion['productos']);
$productos = [];

if (!empty($producto_ids)) {
    $ids_string = implode(',', array_map('intval', $producto_ids));
    $productos_query = "SELECT * FROM productos WHERE id IN ($ids_string)";
    $productos_result = mysqli_query($conexion, $productos_query);
    
    if ($productos_result && mysqli_num_rows($productos_result) > 0) {
        while ($producto = mysqli_fetch_assoc($productos_result)) {
            $productos[] = $producto;
        }
    }
}

// Format date
$fecha_formato = date('d/m/Y H:i', strtotime($cotizacion['fecha']));
$fecha_atencion = !empty($cotizacion['atendido_fecha']) ? date('d/m/Y H:i', strtotime($cotizacion['atendido_fecha'])) : 'N/A';

// Get badge class for status
$badge_class = '';
switch ($cotizacion['estado']) {
    case 'Pendiente': $badge_class = 'badge-pendiente'; break;
    case 'En proceso': $badge_class = 'badge-proceso'; break;
    case 'Completado': $badge_class = 'badge-completado'; break;
    case 'No contactado': $badge_class = 'badge-nocontactado'; break;
    case 'Cancelado': $badge_class = 'badge-cancelado'; break;
}

// Format observations with line breaks
$observaciones_html = nl2br(htmlspecialchars($cotizacion['observaciones'] ?? ''));
?>

<style>
    .detalle-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    @media (max-width: 600px) {
        .detalle-grid {
            grid-template-columns: 1fr;
        }
    }
    .detalle-seccion {
        margin-bottom: 1.5rem;
    }
    .detalle-seccion h3 {
        margin-top: 0;
        border-bottom: 1px solid #ddd;
        padding-bottom: 0.5rem;
    }
    .detalle-info {
        display: grid;
        grid-template-columns: 120px 1fr;
        gap: 0.5rem;
        margin-bottom: 0.5rem;
    }
    .detalle-label {
        font-weight: bold;
        color: #666;
    }
    .productos-lista {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .productos-lista li {
        border-bottom: 1px solid #eee;
        padding: 0.5rem 0;
    }
    .observaciones {
        background-color: #f9f9f9;
        padding: 1rem;
        border-radius: 4px;
        max-height: 200px;
        overflow-y: auto;
        white-space: pre-line;
    }
    .badge {
        padding: 0.35rem 0.65rem;
        border-radius: 12px;
        font-size: 0.85rem;
        font-weight: bold;
        color: white;
        display: inline-block;
    }
    .badge-pendiente { background-color: #ff9800; }
    .badge-proceso { background-color: #2196f3; }
    .badge-completado { background-color: #4caf50; }
    .badge-nocontactado { background-color: #f44336; }
    .badge-cancelado { background-color: #9e9e9e; }
</style>

<div class="detalle-contenedor">
    <div class="detalle-grid">
        <div class="detalle-seccion">
            <h3>Información del Cliente</h3>
            <div class="detalle-info">
                <span class="detalle-label">Cliente:</span>
                <span><?php echo htmlspecialchars($cotizacion['cliente_nombre']); ?></span>
            </div>
            <div class="detalle-info">
                <span class="detalle-label">Correo:</span>
                <span><?php echo htmlspecialchars($cotizacion['correo']); ?></span>
            </div>
            <div class="detalle-info">
                <span class="detalle-label">Teléfono:</span>
                <span><?php echo htmlspecialchars($cotizacion['telefono']); ?></span>
            </div>
        </div>
        
        <div class="detalle-seccion">
            <h3>Estado de la Cotización</h3>
            <div class="detalle-info">
                <span class="detalle-label">Estado:</span>
                <span><span class="badge <?php echo $badge_class; ?>"><?php echo $cotizacion['estado']; ?></span></span>
            </div>
            <div class="detalle-info">
                <span class="detalle-label">Fecha solicitud:</span>
                <span><?php echo $fecha_formato; ?></span>
            </div>
            <div class="detalle-info">
                <span class="detalle-label">Atendido por:</span>
                <span><?php echo $cotizacion['atendido_por'] ? htmlspecialchars($cotizacion['atendido_nombre']) : 'Sin asignar'; ?></span>
            </div>
            <div class="detalle-info">
                <span class="detalle-label">Fecha atención:</span>
                <span><?php echo $fecha_atencion; ?></span>
            </div>
        </div>
    </div>
    
    <div class="detalle-seccion">
        <h3>Productos Solicitados</h3>
        <?php if (count($productos) > 0): ?>
            <ul class="productos-lista">
                <?php foreach ($productos as $producto): ?>
                    <li>
                        <strong><?php echo htmlspecialchars($producto['nombre']); ?></strong> - 
                        $<?php echo number_format($producto['precio'], 2); ?>
                        <?php if (!empty($producto['descripcion'])): ?>
                            <div style="color: #666; font-size: 0.9rem;">
                                <?php echo htmlspecialchars($producto['descripcion']); ?>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>No hay productos asociados a esta cotización.</p>
        <?php endif; ?>
    </div>
    
    <div class="detalle-seccion">
        <h3>Historial de Observaciones</h3>
        <?php if (!empty($observaciones_html)): ?>
            <div class="observaciones"><?php echo $observaciones_html; ?></div>
        <?php else: ?>
            <p>No hay observaciones registradas.</p>
        <?php endif; ?>
    </div>
    
    <div style="text-align: center; margin-top: 1rem;">
        <button class="btn-accion" onclick="window.print()" style="margin-right: 1rem;">
            <i class="fas fa-print"></i> Imprimir
        </button>
        <button class="btn-accion" onclick="actualizarEstado(<?php echo $cotizacion['id']; ?>, '<?php echo $cotizacion['estado']; ?>', '<?php echo htmlspecialchars($cotizacion['cliente_nombre'], ENT_QUOTES); ?>')">
            <i class="fas fa-edit"></i> Cambiar Estado
        </button>
    </div>
</div>
<?php
mysqli_close($conexion);
?>
