<?php
session_start();
include 'includes/conexion.php'; // Asegúrate de que esta ruta sea correcta

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $usuario = trim($_POST['usuario']);
  $contrasena = trim($_POST['contrasena']);

  $sql = "SELECT * FROM admin WHERE usuario = ?";
  $stmt = $conexion->prepare($sql);
  $stmt->bind_param("s", $usuario);
  $stmt->execute();
  $resultado = $stmt->get_result();

  if ($resultado->num_rows === 1) {
    $fila = $resultado->fetch_assoc();
   // if (password_verify($contrasena, $fila['contrasena'])) {
   //  if (true){
      $_SESSION['usuario'] = $fila['usuario'];
      $_SESSION['rol'] = $fila['rol'];
      $_SESSION['id'] = $fila['id'];
      $_SESSION['nombre_completo'] = $fila['nombre_completo'];

      if ($fila['rol'] == 'admin') {
        header('Location: admin_panel.php');
      } else {
        header('Location: catalogo.php');
      }
      exit;
   // } else {
   //  echo "<script>alert('Contraseña incorrecta'); history.back();</script>";
   //}
  } else {
    echo "<script>alert('Usuario no encontrado'); history.back();</script>";
  }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Verartes | Iniciar Sesión</title>

  <!-- Estilos -->
  <link rel="stylesheet" href="css/style.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>

  <!-- Encabezado -->
  <header>
    <nav>
      <ul>
        <li><a href="index.html">Inicio</a></li>
        <li><a href="catalogo.php">Catálogo</a></li> <!-- Ya apuntando a PHP -->
        <li><a href="index.html#nosotros">Nosotros</a></li>
        <li><a href="login.php">Iniciar Sesión</a></li> <!-- Este es el archivo actual -->
      </ul>
    </nav>
  </header>

  <!-- Sección de Login -->
  <main class="inicio">
    <div class="login-form">
      <h1>Iniciar Sesión</h1>
      <form action="login.php" method="POST"> <!-- Ahora se manda a sí mismo -->
        <input type="text" name="usuario" placeholder="Usuario" required><br><br>
        <input type="password" name="contrasena" placeholder="Contraseña" required><br><br>
        <button type="submit" class="btn-enviar">Ingresar</button>
      </form>
      <p style="margin-top:1rem;">¿No tienes cuenta? <a href="registro.php">Regístrate</a></p>
    </div>
  </main>

  <!-- Footer -->
  <footer>
    <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
    <div class="redes-sociales">
      <a href="https://instagram.com" target="_blank"><i class="fab fa-instagram"></i></a>
      <a href="https://facebook.com" target="_blank"><i class="fab fa-facebook-f"></i></a>
      <a href="https://wa.me/584243162321" target="_blank"><i class="fab fa-whatsapp"></i></a>
    </div>
  </footer>

</body>
</html>
