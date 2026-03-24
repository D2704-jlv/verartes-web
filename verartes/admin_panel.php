<?php
session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'admin') {
    header('Location: login.php');
    exit();
}

include 'includes/conexion.php';

// Consultas de conteo
$productos = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM productos");
$total_productos = mysqli_fetch_assoc($productos)['total'];

$usuarios = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM admin");
$total_usuarios = mysqli_fetch_assoc($usuarios)['total'];

$pedidos = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM pedidos");
$total_pedidos = mysqli_fetch_assoc($pedidos)['total'];

$pedidos_pendientes = mysqli_query($conexion, "SELECT COUNT(*) AS pendientes FROM pedidos WHERE estado = 'Pendiente'");
$total_pendientes = mysqli_fetch_assoc($pedidos_pendientes)['pendientes'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verartes | Panel de Administración</title>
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
    <h1>Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_completo']??''); ?> 👋</h1>
    <p>Desde este panel puedes gestionar Verartes.</p>
  </div>

  <!-- Tarjetas resumen -->
  <section class="seccion" style="display: flex; flex-wrap: wrap; justify-content: center; gap: 2rem; margin-top:2rem;">

    <div class="card" style="width: 250px; background: var(--turquesa); color: white;">
      <h2><?php echo $total_productos; ?></h2>
      <p>Productos Registrados</p>
    </div>

    <div class="card" style="width: 250px; background: var(--naranja); color: white;">
      <h2><?php echo $total_usuarios; ?></h2>
      <p>Usuarios Registrados</p>
    </div>

    <div class="card" style="width: 250px; background: #4caf50; color: white;">
      <h2><?php echo $total_pedidos; ?></h2>
      <p>Pedidos Realizados</p>
    </div>

  </section>

  <!-- Alerta de nuevas cotizaciones -->
  <?php if ($total_pendientes > 0): ?>
  <div style="background: #ffeb3b; padding: 1rem; border-radius: 8px; margin-top:2rem; text-align:center;">
    <h3>🚨 Tienes <?php echo $total_pendientes; ?> nuevas cotizaciones pendientes de revisión.</h3>
    <a href="gestionar_cotizaciones.php" class="btn" style="background: #ff9800; color: white; margin-top:1rem; display:inline-block;">Ver Pedidos</a>
  </div>
  <?php endif; ?>

</main>

<footer>
  <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
</footer>

</body>
</html>
