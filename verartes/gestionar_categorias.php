<?php
session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'admin') {
    header('Location: login.php');
    exit();
}
include 'includes/conexion.php';

// Inicializar variables
$modo = isset($_GET['modo']) ? $_GET['modo'] : 'listar';
$id_categoria = isset($_GET['id']) ? intval($_GET['id']) : 0;
$mensaje = '';
$categoria = null;

// Procesar eliminación de categoría
if (isset($_POST['eliminar_categoria']) && isset($_POST['id_categoria'])) {
    $id_eliminar = intval($_POST['id_categoria']);
    
    // Verificar si hay productos en esta categoría
    $query_check = "SELECT COUNT(*) AS total FROM productos WHERE id_categoria = $id_eliminar";
    $resultado_check = mysqli_query($conexion, $query_check);
    $fila_check = mysqli_fetch_assoc($resultado_check);
    
    if ($fila_check['total'] > 0) {
        $mensaje = "No se puede eliminar la categoría porque tiene productos asociados.";
    } else {
        $query = "DELETE FROM categorias WHERE id = $id_eliminar";
        if (mysqli_query($conexion, $query)) {
            $mensaje = "Categoría eliminada exitosamente.";
        } else {
            $mensaje = "Error al eliminar la categoría: " . mysqli_error($conexion);
        }
    }
}

// Procesar formulario de agregar/editar categoría
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar_categoria'])) {
    $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
    $descripcion = isset($_POST['descripcion']) ? mysqli_real_escape_string($conexion, $_POST['descripcion']) : '';
    $id_editar = isset($_POST['id_categoria']) ? intval($_POST['id_categoria']) : 0;
    
    if ($id_editar > 0) {
        // Actualizar categoría existente
        $query = "UPDATE categorias SET nombre = '$nombre'";
        
        // Si existe la columna descripción (sugerencia de mejora)
        if (isset($_POST['descripcion'])) {
            $query .= ", descripcion = '$descripcion'";
        }
        
        $query .= " WHERE id = $id_editar";
        
        if (mysqli_query($conexion, $query)) {
            $mensaje = "Categoría actualizada exitosamente.";
            $modo = 'listar';
        } else {
            $mensaje = "Error al actualizar categoría: " . mysqli_error($conexion);
        }
    } else {
        // Insertar nueva categoría
        $query = "INSERT INTO categorias (nombre";
        
        // Si existe la columna descripción (sugerencia de mejora)
        if (isset($_POST['descripcion'])) {
            $query .= ", descripcion";
        }
        
        $query .= ") VALUES ('$nombre'";
        
        if (isset($_POST['descripcion'])) {
            $query .= ", '$descripcion'";
        }
        
        $query .= ")";
        
        if (mysqli_query($conexion, $query)) {
            $mensaje = "Categoría agregada exitosamente.";
            $modo = 'listar';
        } else {
            $mensaje = "Error al agregar categoría: " . mysqli_error($conexion);
        }
    }
}

// Cargar datos de la categoría para editar
if ($modo == 'editar' && $id_categoria > 0) {
    $query = "SELECT * FROM categorias WHERE id = $id_categoria";
    $resultado = mysqli_query($conexion, $query);
    $categoria = mysqli_fetch_assoc($resultado);
    
    if (!$categoria) {
        $mensaje = "Categoría no encontrada.";
        $modo = 'listar';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Gestión de Categorías - Verartes</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .container {
      max-width: 900px;
      margin: 0 auto;
      padding: 20px;
    }
    
    .form-container {
      max-width: 500px;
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
    }
    
    .form-control:focus {
      border-color: #4a90e2;
      box-shadow: 0 0 5px rgba(74, 144, 226, 0.3);
      outline: none;
    }
    
    .btn {
      padding: 10px 16px;
      border-radius: 4px;
      font-size: 16px;
      cursor: pointer;
      transition: background-color 0.3s;
      border: none;
      font-weight: 500;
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
    
    .categorias-table {
      width: 100%;
      border-collapse: collapse;
      margin: 20px 0;
      background-color: #fff;
      box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
      border-radius: 8px;
      overflow: hidden;
    }
    
    .categorias-table th, 
    .categorias-table td {
      padding: 15px;
      text-align: left;
      border-bottom: 1px solid #eee;
    }
    
    .categorias-table th {
      background-color: #f8f9fa;
      font-weight: 600;
      color: #333;
    }
    
    .categorias-table tr:hover {
      background-color: #f5f5f5;
    }
    
    .actions {
      display: flex;
      gap: 8px;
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
  <h1><?php echo $modo == 'editar' ? 'Editar Categoría' : ($modo == 'agregar' ? 'Agregar Nueva Categoría' : 'Gestión de Categorías'); ?></h1>

  <?php if (isset($mensaje) && !empty($mensaje)): ?>
    <div class="alert <?php echo strpos($mensaje, 'Error') !== false || strpos($mensaje, 'No se puede') !== false ? 'alert-danger' : 'alert-success'; ?>">
      <?php echo $mensaje; ?>
    </div>
  <?php endif; ?>

  <?php if ($modo == 'listar'): ?>
    <!-- Botón para agregar nueva categoría -->
    <div style="text-align: right; margin-bottom: 20px;">
      <a href="?modo=agregar" class="btn btn-success">Agregar Nueva Categoría</a>
    </div>
    
    <!-- Tabla de categorías -->
    <div class="table-responsive">
      <table class="categorias-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Nombre</th>
            <?php
            // Verificar si existe la columna descripción
            $result = mysqli_query($conexion, "SHOW COLUMNS FROM categorias LIKE 'descripcion'");
            $exists = (mysqli_num_rows($result) > 0);
            if ($exists): ?>
              <th>Descripción</th>
            <?php endif; ?>
            <th>Productos</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $query = "SELECT c.*, COUNT(p.id) AS total_productos 
                    FROM categorias c
                    LEFT JOIN productos p ON c.id = p.id_categoria
                    GROUP BY c.id
                    ORDER BY c.nombre";
          $resultado = mysqli_query($conexion, $query);
          
          while ($cat = mysqli_fetch_assoc($resultado)) {
            echo "<tr>";
            echo "<td>" . $cat['id'] . "</td>";
            echo "<td>" . $cat['nombre'] . "</td>";
            if ($exists && isset($cat['descripcion'])) {
              echo "<td>" . $cat['descripcion'] . "</td>";
            }
            echo "<td>" . $cat['total_productos'] . "</td>";
            echo "<td class='actions'>";
            echo "<a href='?modo=editar&id=" . $cat['id'] . "' class='btn btn-primary'>Editar</a> ";
            echo "<button onclick='confirmarEliminar(" . $cat['id'] . ", " . $cat['total_productos'] . ")' class='btn btn-danger'>Eliminar</button>";
            echo "</td>";
            echo "</tr>";
          }
          
          // Si no hay categorías
          if (mysqli_num_rows($resultado) == 0) {
            $colspan = $exists ? 5 : 4;
            echo "<tr><td colspan='$colspan' style='text-align: center;'>No hay categorías registradas.</td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <!-- Formulario para agregar/editar categoría -->
    <div class="form-container">
      <form method="POST">
        <?php if ($modo == 'editar'): ?>
          <input type="hidden" name="id_categoria" value="<?php echo $categoria['id']; ?>">
        <?php endif; ?>
        
        <div class="form-group">
          <label for="nombre">Nombre de la Categoría</label>
          <input type="text" id="nombre" name="nombre" class="form-control" required 
                 value="<?php echo $modo == 'editar' ? $categoria['nombre'] : ''; ?>">
        </div>
        
        <?php
        // Verificar si existe la columna descripción
        $result = mysqli_query($conexion, "SHOW COLUMNS FROM categorias LIKE 'descripcion'");
        $exists = (mysqli_num_rows($result) > 0);
        if ($exists): ?>
          <div class="form-group">
            <label for="descripcion">Descripción (opcional)</label>
            <textarea id="descripcion" name="descripcion" class="form-control"><?php echo $modo == 'editar' && isset($categoria['descripcion']) ? $categoria['descripcion'] : ''; ?></textarea>
          </div>
        <?php endif; ?>
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px;">
          <a href="?modo=listar" class="btn btn-secondary">Volver al Listado</a>
          <button type="submit" name="guardar_categoria" class="btn btn-primary">
            <?php echo $modo == 'editar' ? 'Actualizar Categoría' : 'Guardar Categoría'; ?>
          </button>
        </div>
      </form>
    </div>
  <?php endif; ?>
</main>

<footer>
  <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
</footer>

<!-- Formulario oculto para eliminar categoría -->
<form id="form-eliminar" method="POST" style="display:none;">
  <input type="hidden" name="eliminar_categoria" value="1">
  <input type="hidden" name="id_categoria" id="id_eliminar">
</form>

<script>
  // Función para confirmar eliminación
  function confirmarEliminar(id, totalProductos) {
    if (totalProductos > 0) {
      alert('No se puede eliminar esta categoría porque tiene productos asociados. Primero debe reasignar o eliminar esos productos.');
      return;
    }
    
    if (confirm('¿Está seguro de que desea eliminar esta categoría? Esta acción no se puede deshacer.')) {
      document.getElementById('id_eliminar').value = id;
      document.getElementById('form-eliminar').submit();
    }
  }
</script>

</body>
</html>
