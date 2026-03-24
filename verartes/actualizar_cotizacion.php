<?php
session_start();
// Check if user is logged in and has appropriate role (vendedor, admin, or gerente)
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin', 'vendedor', 'gerente'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para realizar esta acción.']);
    exit();
}

// Check if it's an AJAX request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit();
}

include 'includes/conexion.php';

// Validate input data
$cotizacion_id = isset($_POST['cotizacion_id']) ? (int)$_POST['cotizacion_id'] : 0;
$nuevo_estado = isset($_POST['nuevo_estado']) ? $_POST['nuevo_estado'] : '';
$observaciones = isset($_POST['observaciones']) ? $_POST['observaciones'] : '';
$usuario_id = isset($_POST['usuario_id']) ? (int)$_POST['usuario_id'] : $_SESSION['id']; // Default to current user

if ($cotizacion_id <= 0 || empty($nuevo_estado)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Datos incompletos o inválidos.']);
    exit();
}

// Sanitize inputs
$nuevo_estado = mysqli_real_escape_string($conexion, $nuevo_estado);
$observaciones = mysqli_real_escape_string($conexion, $observaciones);

// Get current state to check if it's changing
$check_query = mysqli_query($conexion, "SELECT estado FROM pedidos WHERE id = $cotizacion_id");
if (!$check_query || mysqli_num_rows($check_query) == 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'La cotización no existe.']);
    exit();
}

$current_state = mysqli_fetch_assoc($check_query)['estado'];

// Actualizamos el estado
$fecha_actual = date('Y-m-d H:i:s');

// If status is changing, update who attended the quotation
if ($current_state != $nuevo_estado) {
    $sql = "UPDATE pedidos SET 
            estado = '$nuevo_estado', 
            atendido_por = $usuario_id, 
            atendido_fecha = '$fecha_actual', 
            observaciones = CONCAT(IFNULL(observaciones, ''), '\n[$fecha_actual] $nuevo_estado: $observaciones')
            WHERE id = $cotizacion_id";
} else {
    // If just adding observations
    $sql = "UPDATE pedidos SET 
            observaciones = CONCAT(IFNULL(observaciones, ''), '\n[$fecha_actual] $nuevo_estado: $observaciones')
            WHERE id = $cotizacion_id";
}

if (mysqli_query($conexion, $sql)) {
    // Log activity
    $usuario_nombre = $_SESSION['nombre_completo'];
    $log_query = "INSERT INTO logs (usuario_id, accion, tabla, registro_id, detalles, fecha) 
                 VALUES ($usuario_id, 'actualizar_estado', 'pedidos', $cotizacion_id, 
                 'Cambio de estado: $current_state → $nuevo_estado', '$fecha_actual')";
    mysqli_query($conexion, $log_query);
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true, 
        'message' => 'Estado actualizado correctamente.'
    ]);
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => 'Error al actualizar el estado: ' . mysqli_error($conexion)
    ]);
}

mysqli_close($conexion);
