<?php
session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'admin') {
    header('Location: login.php');
    exit();
}

include 'includes/conexion.php';

// Inicializar variables
$modo = isset($_GET['modo']) ? $_GET['modo'] : 'listar';
$id_usuario = isset($_GET['id']) ? intval($_GET['id']) : 0;
$mensaje = '';
$usuario = null;

// Agregar usuario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar_usuario'])) {
    $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
    $correo = mysqli_real_escape_string($conexion, $_POST['correo']);
    $usuario_nombre = mysqli_real_escape_string($conexion, $_POST['usuario']);
    $contrasena = password_hash($_POST['contrasena'], PASSWORD_DEFAULT); // Hashear contraseña
    $rol = mysqli_real_escape_string($conexion, $_POST['rol']);

    $query = "INSERT INTO admin (nombre_completo, correo, usuario, contrasena, rol) VALUES ('$nombre', '$correo', '$usuario_nombre', '$contrasena', '$rol')";

    if (mysqli_query($conexion, $query)) {
        $mensaje = "Usuario creado exitosamente.";
        $modo = 'listar';
    } else {
        $mensaje = "Error al crear usuario.";
    }
}

// Editar usuario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar_usuario'])) {
    $id_editar = intval($_POST['id_usuario']);
    $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
    $correo = mysqli_real_escape_string($conexion, $_POST['correo']);
    $usuario_nombre = mysqli_real_escape_string($conexion, $_POST['usuario']);
    $rol = mysqli_real_escape_string($conexion, $_POST['rol']);
    
    $query = "UPDATE admin SET nombre_completo = '$nombre', correo = '$correo', usuario = '$usuario_nombre', rol = '$rol' WHERE id = $id_editar";
    
    // Si se proporciona una nueva contraseña, actualizarla
    if (!empty($_POST['contrasena'])) {
        $contrasena = password_hash($_POST['contrasena'], PASSWORD_DEFAULT);
        $query = "UPDATE admin SET nombre_completo = '$nombre', correo = '$correo', usuario = '$usuario_nombre', rol = '$rol', contrasena = '$contrasena' WHERE id = $id_editar";
    }
    
    if (mysqli_query($conexion, $query)) {
        $mensaje = "Usuario actualizado exitosamente.";
        $modo = 'listar';
    } else {
        $mensaje = "Error al actualizar usuario.";
    }
}

// Eliminar usuario
if (isset($_POST['eliminar_usuario']) && isset($_POST['id_usuario'])) {
    $id_eliminar = intval($_POST['id_usuario']);
    if ($id_eliminar != $_SESSION['id']) { // No permitir que se elimine a sí mismo
        $query = "DELETE FROM admin WHERE id = $id_eliminar";
        if (mysqli_query($conexion, $query)) {
            $mensaje = "Usuario eliminado exitosamente.";
        } else {
            $mensaje = "Error al eliminar usuario.";
        }
    } else {
        $mensaje = "No puedes eliminar tu propia cuenta.";
    }
    $modo = 'listar';
}

// Cargar datos del usuario para editar
if ($modo == 'editar' && $id_usuario > 0) {
    $query = "SELECT * FROM admin WHERE id = $id_usuario";
    $resultado = mysqli_query($conexion, $query);
    $usuario = mysqli_fetch_assoc($resultado);
    
    if (!$usuario) {
        $mensaje = "Usuario no encontrado.";
        $modo = 'listar';
    }
}

// Consultar usuarios para listar
$usuarios = mysqli_query($conexion, "SELECT * FROM admin ORDER BY nombre_completo ASC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Gestión de Usuarios - Verartes</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 20px;
    }
    
    .form-container {
      max-width: 600px;
      margin: 0 auto;
      padding: 25px;
      background-color: #fff;
      border-radius: 8px;
      box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
    }
    
    .form-group {
      margin-bottom: 20px;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 500;
      color: #333;
    }
    
    .form-control {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-size: 16px;
      transition: border-color 0.3s, box-shadow 0.3s;
    }
    
    .form-control:focus {
      border-color: #4a90e2;
      box-shadow: 0 0 5px rgba(74, 144, 226, 0.3);
      outline: none;
    }
    
    .usuarios-table {
      width: 100%;
      border-collapse: collapse;
      margin: 20px 0;
      background-color: #fff;
      box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
      border-radius: 8px;
      overflow: hidden;
    }
    
    .usuarios-table th, 
    .usuarios-table td {
      padding: 15px;
      text-align: left;
      border-bottom: 1px solid #eee;
    }
    
    .usuarios-table th {
      background-color: #f8f9fa;
      font-weight: 600;
      color: #333;
    }
    
    .usuarios-table tr:hover {
      background-color: #f5f5f5;
    }
    
    .btn {
      padding: 10px 16px;
      border-radius: 4px;
      font-size: 16px;
      cursor: pointer;
      transition: background-color 0.3s;
      border: none;
      font-weight: 500;
      text-decoration: none;
      display: inline-block;
    }
    
    .btn-primary {
      background-color: #4a90e2;
      color: white;
    }
    
    .btn-danger {
      background-color: #dc3545;
      color: white;
    }
    
    .btn-success {
      background-color: #28a745;
      color: white;
    }
    
    .btn-secondary {
      background-color: #6c757d;
      color: white;
    }
    
    .actions {
      display: flex;
      gap: 8px;
    }
    
    .alert {
      padding: 12px 15px;
      margin-bottom: 20px;
      border-radius: 4px;
    }
    
    .alert-success {
      background-color: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    
    .alert-danger {
      background-color: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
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

<main class="container">
  <h1><?php echo $modo == 'editar' ? 'Editar Usuario' : ($modo == 'agregar' ? 'Agregar Nuevo Usuario' : 'Gestión de Usuarios 👤'); ?></h1>

  <?php if (isset($mensaje) && !empty($mensaje)): ?>
    <div class="alert <?php echo strpos($mensaje, 'Error') !== false ? 'alert-danger' : 'alert-success'; ?>">
      <?php echo $mensaje; ?>
    </div>
  <?php endif; ?>

  <?php if ($modo == 'listar'): ?>
    <!-- Botón para agregar nuevo usuario -->
    <div style="text-align: right; margin-bottom: 20px;">
      <a href="?modo=agregar" class="btn btn-success">Agregar Nuevo Usuario</a>
    </div>
    
    <!-- Tabla de usuarios -->
    <div class="table-responsive">
      <table class="usuarios-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Nombre Completo</th>
            <th>Correo</th>
            <th>Usuario</th>
            <th>Rol</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($user = mysqli_fetch_assoc($usuarios)): ?>
          <tr>
            <td><?php echo $user['id']; ?></td>
            <td><?php echo $user['nombre_completo']; ?></td>
            <td><?php echo $user['correo']; ?></td>
            <td><?php echo $user['usuario']; ?></td>
            <td><?php echo $user['rol']; ?></td>
            <td class="actions">
              <a href="?modo=editar&id=<?php echo $user['id']; ?>" class="btn btn-primary">Editar</a>
              <?php if ($user['id'] != $_SESSION['id']): ?>
              <button onclick="confirmarEliminar(<?php echo $user['id']; ?>)" class="btn btn-danger">Eliminar</button>
              <?php else: ?>
              <em>En uso</em>
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
          
          <!-- Si no hay usuarios -->
          <?php if (mysqli_num_rows($usuarios) == 0): ?>
          <tr>
            <td colspan="6" style="text-align: center;">No hay usuarios registrados.</td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <!-- Formulario para agregar/editar usuario -->
    <div class="form-container">
      <form method="POST">
        <?php if ($modo == 'editar'): ?>
          <input type="hidden" name="id_usuario" value="<?php echo $usuario['id']; ?>">
        <?php endif; ?>
        
        <div class="form-group">
          <label for="nombre">Nombre Completo</label>
          <input type="text" id="nombre" name="nombre" class="form-control" required 
                 value="<?php echo $modo == 'editar' ? $usuario['nombre_completo'] : ''; ?>">
        </div>
        
        <div class="form-group">
          <label for="correo">Correo Electrónico</label>
          <input type="email" id="correo" name="correo" class="form-control" required
                 value="<?php echo $modo == 'editar' ? $usuario['correo'] : ''; ?>">
        </div>
        
        <div class="form-group">
          <label for="usuario">Nombre de Usuario</label>
          <input type="text" id="usuario" name="usuario" class="form-control" required
                 value="<?php echo $modo == 'editar' ? $usuario['usuario'] : ''; ?>">
        </div>
        
        <div class="form-group">
          <label for="contrasena">
            <?php echo $modo == 'editar' ? 'Contraseña (dejar en blanco para mantener actual)' : 'Contraseña'; ?>
          </label>
          <input type="password" id="contrasena" name="contrasena" class="form-control"
                 <?php echo $modo == 'editar' ? '' : 'required'; ?>>
        </div>
        
        <div class="form-group">
          <label for="rol">Rol de Usuario</label>
          <select id="rol" name="rol" class="form-control" required>
            <option value="admin" <?php echo ($modo == 'editar' && $usuario['rol'] == 'admin') ? 'selected' : ''; ?>>Administrador</option>
            <option value="usuario" <?php echo ($modo == 'editar' && $usuario['rol'] == 'usuario') ? 'selected' : ''; ?>>Usuario Estándar</option>
          </select>
        </div>
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px;">
          <a href="?modo=listar" class="btn btn-secondary">Volver al Listado</a>
          <button type="submit" name="<?php echo $modo == 'editar' ? 'editar_usuario' : 'agregar_usuario'; ?>" class="btn btn-primary">
            <?php echo $modo == 'editar' ? 'Actualizar Usuario' : 'Crear Usuario'; ?>
          </button>
        </div>
      </form>
    </div>
  <?php endif; ?>
</main>

<footer>
  <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
</footer>

<!-- Formulario oculto para eliminar usuario -->
<form id="form-eliminar" method="POST" style="display:none;">
  <input type="hidden" name="eliminar_usuario" value="1">
  <input type="hidden" name="id_usuario" id="id_eliminar">
</form>

<script>
  // Función para confirmar eliminación
  function confirmarEliminar(id) {
    if (confirm('¿Está seguro de que desea eliminar este usuario? Esta acción no se puede deshacer.')) {
      document.getElementById('id_eliminar').value = id;
      document.getElementById('form-eliminar').submit();
    }
  }
</script>

</body>
</html>
