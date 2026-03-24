<?php
session_start();
include 'includes/conexion.php';

// Verificar sesión y rol
if (!isset($_SESSION['usuario']) || $_SESSION['rol'] != 'admin') {
    header('Location: login.php');
    exit;
}

// Aquí vendría tu lógica para eliminar productos
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Verartes | Eliminar Producto</title>

  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>

<header>
  <nav>
    <ul>
      <li><a href="admin_panel.php">Inicio Admin</a></li>
      <li><a href="logout.php">Cerrar Sesión</a></li>
    </ul>
  </nav>
</header>

<main class="inicio">
  <div class="inicio-texto">
    <h1>Eliminar Producto</h1>
    <p>Funcionalidad para eliminar productos disponible aquí.</p>
  </div>
</main>

<footer>
  <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
</footer>

</body>
</html>
