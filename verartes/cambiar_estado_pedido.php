<?php
session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'admin') {
    header('Location: login.php');
    exit();
}
include 'includes/conexion.php';

// Verificar si llega un ID de pedido
if (!isset($_GET['id'])) {
    header('Location: gestionar_cotizaciones.php');
    exit();
}

$id_pedido = intval($_GET['id']);

// Si enviaron el formulario para actualizar
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nuevo_estado = mysqli_real_escape_string($conexion, $_POST['estado']);

    $query = "UPDATE pedidos SET estado = '$nuevo_estado' WHERE id = $id_pedido";

    if (mysqli_query($conexion, $query)) {
        echo "<script>alert('Estado actualizado correctamente.'); window.location.href='gestionar_cotizaciones.php';</script>";
    } else {
        echo "Error al actualizar estado: " . mysqli_error($conexion);
    }
}

// Consultar el pedido actual
$resultado = mysqli_query($conexion, "SELECT * FROM pedidos WHERE id = $id_pedido");
$pedido = mysqli_fetch_assoc($resultado);

if (!$pedido) {
    echo "Pedido no encontrado.";
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Actualizar Estado - Verartes</title>
  <link rel="stylesheet" href="css/style.css">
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

<main class="inicio">
  <div class="inicio-texto">
    <h1>Actualizar Estado del Pedido</h1>

    <h2>Cliente: <?php echo htmlspecialchars($pedido['nombre_cliente']); ?></h2>
    <h3>Productos: <?php echo htmlspecialchars($pedido['productos']); ?></h3>
    <h3>Estado Actual: <?php echo htmlspecialchars($pedido['estado']); ?></h3>

    <form method="POST">
      <label for="estado">Nuevo Estado:</label><br><br>
      <select name="estado" required>
        <option value="">Seleccione un Estado</option>
        <option value="Pendiente">Pendiente</option>
        <option value="En Proceso">En Proceso</option>
        <option value="Finalizado">Finalizado</option>
        <option value="Cancelado">Cancelado</option>
      </select><br><br>

      <button type="submit" class="btn-enviar">Actualizar Estado</button>
    </form>
  </div>
</main>

<footer>
  <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
</footer>

</body>
</html>
