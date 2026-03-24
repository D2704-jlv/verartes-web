<?php
// Iniciamos la conexión
include 'includes/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre_completo']);
    $correo = trim($_POST['correo']);
    $usuario = trim($_POST['usuario']);
    $contrasena = trim($_POST['contrasena']);
    $confirmar = trim($_POST['confirmar_contrasena']);

    // Verificar que las contraseñas coincidan
    if ($contrasena !== $confirmar) {
        echo "<script>alert('Las contraseñas no coinciden.'); history.back();</script>";
        exit;
    }

    // Cifrar la contraseña antes de guardarla
    $password_cifrado = password_hash($contrasena, PASSWORD_DEFAULT);

    // Insertar nuevo usuario en la base de datos
    $sql = "INSERT INTO admin (nombre_completo, correo, usuario, contrasena, rol)
            VALUES (?, ?, ?, ?, 'cliente')";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ssss", $nombre, $correo, $usuario, $password_cifrado);

    if ($stmt->execute()) {
        echo "<script>alert('Registro exitoso. ¡Ahora puedes iniciar sesión!'); window.location.href='login.php';</script>";
    } else {
        echo "<script>alert('Error al registrar: " . $conexion->error . "'); history.back();</script>";
    }

    $stmt->close();
    $conexion->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verartes | Registro</title>

  <!-- Estilos -->
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<header>
  <nav>
    <ul>
      <li><a href="index.html">Inicio</a></li>
      <li><a href="catalogo.php">Catálogo</a></li>
      <li><a href="index.html#nosotros">Nosotros</a></li>
      <li><a href="login.php">Iniciar Sesión</a></li>
    </ul>
  </nav>
</header>

<main class="inicio">
  <div class="login-form">
    <h1>Registro de Usuario</h1>
    <form action="registro.php" method="POST">
      <input type="text" name="nombre_completo" placeholder="Nombre completo" required><br><br>
      <input type="email" name="correo" placeholder="Correo electrónico" required><br><br>
      <input type="text" name="usuario" placeholder="Nombre de usuario" required><br><br>
      <input type="password" name="contrasena" placeholder="Contraseña" required><br><br>
      <input type="password" name="confirmar_contrasena" placeholder="Confirmar contraseña" required><br><br>
      <button type="submit" class="btn-enviar">Registrarme</button>
    </form>
    <p style="margin-top:1rem;">¿Ya tienes cuenta? <a href="login.php">Iniciar Sesión</a></p>
  </div>
</main>

<footer>
  <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
  <div class="redes-sociales">
    <a href="https://instagram.com" target="_blank"><i class="fab fa-instagram"></i></a>
    <a href="https://facebook.com" target="_blank"><i class="fab fa-facebook-f"></i></a>
    <a href="https://wa.me/584141234567" target="_blank"><i class="fab fa-whatsapp"></i></a>
  </div>
</footer>

</body>
</html>
