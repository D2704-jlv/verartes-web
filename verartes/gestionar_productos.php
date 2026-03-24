<?php
session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'admin') {
    header('Location: login.php');
    exit();
}
include 'includes/conexion.php';

// Inicializar variables
$modo = isset($_GET['modo']) ? $_GET['modo'] : 'listar';
$id_producto = isset($_GET['id']) ? intval($_GET['id']) : 0;
$mensaje = '';
$producto = null;

// Procesar eliminación de producto
if (isset($_POST['eliminar_producto']) && isset($_POST['id_producto'])) {
    $id_eliminar = intval($_POST['id_producto']);
    
    // Primero obtenemos la información de la imagen para eliminarla
    $query_img = "SELECT imagen FROM productos WHERE id = $id_eliminar";
    $resultado_img = mysqli_query($conexion, $query_img);
    
    if ($fila_img = mysqli_fetch_assoc($resultado_img)) {
        $ruta_imagen = 'img/' . $fila_img['imagen'];
        if (file_exists($ruta_imagen)) {
            unlink($ruta_imagen); // Elimina la imagen del servidor
        }
    }
    
    // Ahora eliminamos el registro
    $query = "DELETE FROM productos WHERE id = $id_eliminar";
    if (mysqli_query($conexion, $query)) {
        $mensaje = "Producto eliminado exitosamente.";
        $modo = 'listar';
    } else {
        $mensaje = "Error al eliminar el producto: " . mysqli_error($conexion);
    }
}

// Procesar formulario de agregar/editar producto
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar_producto'])) {
    $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
    $descripcion = mysqli_real_escape_string($conexion, $_POST['descripcion']);
    $precio = floatval($_POST['precio']);
    $stock = intval($_POST['stock']);
    $categoria = intval($_POST['categoria']);
    $id_editar = isset($_POST['id_producto']) ? intval($_POST['id_producto']) : 0;
    
    // Si estamos editando y no se sube una nueva imagen, mantener la actual
    $imagen_actual = '';
    if ($id_editar > 0 && (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] == 4)) {
        $query_img = "SELECT imagen FROM productos WHERE id = $id_editar";
        $resultado_img = mysqli_query($conexion, $query_img);
        if ($fila_img = mysqli_fetch_assoc($resultado_img)) {
            $imagen_actual = $fila_img['imagen'];
        }
    }
    
    // Procesar imagen si se ha subido una nueva
    $imagen = $imagen_actual;
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
        $imagen = $_FILES['imagen']['name'];
        $ruta_temp = $_FILES['imagen']['tmp_name'];
        
        // Asegurarse de que existe el directorio para productos
        $directorio = 'img/productos/';
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }
        
        $ruta_destino = $directorio . $imagen;
        
        // Si estamos editando y hay una imagen nueva, eliminar la anterior
        if ($id_editar > 0 && !empty($imagen_actual) && $imagen != $imagen_actual) {
            if (strpos($imagen_actual, 'productos/') === 0) {
                $ruta_imagen_anterior = 'img/' . $imagen_actual;
            } else {
                $ruta_imagen_anterior = 'img/productos/' . $imagen_actual;
                // Comprobar también la ruta antigua por si acaso
                if (!file_exists($ruta_imagen_anterior)) {
                    $ruta_imagen_anterior = 'img/' . $imagen_actual;
                }
            }
            
            if (file_exists($ruta_imagen_anterior)) {
                unlink($ruta_imagen_anterior);
            }
        }
        
        if (!move_uploaded_file($ruta_temp, $ruta_destino)) {
            $mensaje = "Error al subir la imagen.";
            $imagen = $imagen_actual; // Si falla, mantener la imagen actual
        } else {
            $imagen = 'productos/' . $imagen; // Añadir prefijo para la base de datos
        }
    }
    
    // Insertar o actualizar producto en la base de datos
    if ($id_editar > 0) {
        // Actualizar producto existente
        $query = "UPDATE productos SET 
                  nombre = '$nombre', 
                  descripcion = '$descripcion', 
                  precio = $precio, 
                  stock = $stock, 
                  id_categoria = $categoria";
                  
        // Solo actualizar la imagen si hay una nueva
        if ($imagen != $imagen_actual || empty($imagen_actual)) {
            $query .= ", imagen = '$imagen'";
        }
        
        $query .= " WHERE id = $id_editar";
        
        if (mysqli_query($conexion, $query)) {
            $mensaje = "Producto actualizado exitosamente.";
            $modo = 'listar';
        } else {
            $mensaje = "Error al actualizar producto: " . mysqli_error($conexion);
        }
    } else {
        // Insertar nuevo producto
        $query = "INSERT INTO productos (nombre, descripcion, precio, imagen, stock, id_categoria)
                  VALUES ('$nombre', '$descripcion', $precio, '$imagen', $stock, $categoria)";

        if (mysqli_query($conexion, $query)) {
            $mensaje = "Producto agregado exitosamente.";
            $modo = 'listar';
        } else {
            $mensaje = "Error al agregar producto: " . mysqli_error($conexion);
        }
    }
}

// Cargar datos del producto para editar
if ($modo == 'editar' && $id_producto > 0) {
    $query = "SELECT * FROM productos WHERE id = $id_producto";
    $resultado = mysqli_query($conexion, $query);
    $producto = mysqli_fetch_assoc($resultado);
    
    if (!$producto) {
        $mensaje = "Producto no encontrado.";
        $modo = 'listar';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Gestión de Productos - Verartes</title>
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
    
    textarea.form-control {
      min-height: 120px;
      resize: vertical;
    }
    
    .file-input-container {
      position: relative;
      margin-top: 5px;
    }
    
    .file-input-label {
      display: inline-block;
      padding: 12px 20px;
      background-color: #f1f1f1;
      border-radius: 4px;
      cursor: pointer;
      transition: background-color 0.3s;
    }
    
    .file-input-label:hover {
      background-color: #e0e0e0;
    }
    
    input[type="file"] {
      opacity: 0;
      position: absolute;
      z-index: -1;
    }
    
    .file-name {
      margin-left: 10px;
      font-size: 14px;
      color: #666;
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
    
    .productos-table {
      width: 100%;
      border-collapse: collapse;
      margin: 20px 0;
      background-color: #fff;
      box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
      border-radius: 8px;
      overflow: hidden;
    }
    
    .productos-table th, 
    .productos-table td {
      padding: 15px;
      text-align: left;
      border-bottom: 1px solid #eee;
    }
    
    .productos-table th {
      background-color: #f8f9fa;
      font-weight: 600;
      color: #333;
    }
    
    .productos-table tr:hover {
      background-color: #f5f5f5;
    }
    
    .imagen-preview {
      width: 80px;
      height: 80px;
      object-fit: cover;
      border-radius: 4px;
    }
    
    .actions {
      display: flex;
      gap: 8px;
    }
    
    .pagination {
      display: flex;
      justify-content: center;
      margin-top: 20px;
      gap: 5px;
    }
    
    .pagination a {
      padding: 8px 12px;
      border-radius: 4px;
      background-color: #f1f1f1;
      color: #333;
      text-decoration: none;
    }
    
    .pagination a.active {
      background-color: #4a90e2;
      color: white;
    }
    
    .product-count {
      margin-top: 20px;
      text-align: center;
      color: #666;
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
  <h1><?php echo $modo == 'editar' ? 'Editar Producto' : ($modo == 'agregar' ? 'Agregar Nuevo Producto' : 'Gestión de Productos'); ?></h1>

  <?php if (isset($mensaje) && !empty($mensaje)): ?>
    <div class="alert <?php echo strpos($mensaje, 'Error') !== false ? 'alert-danger' : 'alert-success'; ?>">
      <?php echo $mensaje; ?>
    </div>
  <?php endif; ?>

  <?php if ($modo == 'listar'): ?>
    <!-- Botón para agregar nuevo producto -->
    <div style="text-align: right; margin-bottom: 20px;">
      <a href="?modo=agregar" class="btn btn-success">Agregar Nuevo Producto</a>
    </div>
    
    <!-- Tabla de productos -->
    <div class="table-responsive">
      <table class="productos-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Imagen</th>
            <th>Nombre</th>
            <th>Descripción</th>
            <th>Precio</th>
            <th>Stock</th>
            <th>Categoría</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php
          // Paginación
          $por_pagina = 10;
          $pagina = isset($_GET['pagina']) ? intval($_GET['pagina']) : 1;
          $inicio = ($pagina - 1) * $por_pagina;
          
          $query = "SELECT p.*, c.nombre AS nombre_categoria 
                    FROM productos p
                    LEFT JOIN categorias c ON p.id_categoria = c.id
                    ORDER BY p.id DESC
                    LIMIT $inicio, $por_pagina";
          $resultado = mysqli_query($conexion, $query);
          
          while ($producto = mysqli_fetch_assoc($resultado)) {
            echo "<tr>";
            echo "<td>" . $producto['id'] . "</td>";
            // Mostrar imagen con la ruta correcta
            $imagen_path = $producto['imagen'];
            if (strpos($imagen_path, 'productos/') !== 0) {
                $imagen_path = 'productos/' . $imagen_path; 
            }
            echo "<td><img src='img/" . $imagen_path . "' class='imagen-preview' alt='" . $producto['nombre'] . "'></td>";
            echo "<td>" . $producto['nombre'] . "</td>";
            echo "<td>" . (strlen($producto['descripcion']) > 50 ? substr($producto['descripcion'], 0, 50) . "..." : $producto['descripcion']) . "</td>";
            echo "<td>$" . number_format($producto['precio'], 2) . "</td>";
            echo "<td>" . $producto['stock'] . "</td>";
            echo "<td>" . $producto['nombre_categoria'] . "</td>";
            echo "<td class='actions'>";
            echo "<a href='?modo=editar&id=" . $producto['id'] . "' class='btn btn-primary'>Editar</a> ";
            echo "<button onclick='confirmarEliminar(" . $producto['id'] . ")' class='btn btn-danger'>Eliminar</button>";
            echo "</td>";
            echo "</tr>";
          }
          
          // Si no hay productos
          if (mysqli_num_rows($resultado) == 0) {
            echo "<tr><td colspan='8' style='text-align: center;'>No hay productos registrados.</td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
    
    <!-- Paginación -->
    <?php
    $query_total = "SELECT COUNT(*) AS total FROM productos";
    $resultado_total = mysqli_query($conexion, $query_total);
    $fila_total = mysqli_fetch_assoc($resultado_total);
    $total_productos = $fila_total['total'];
    $total_paginas = ceil($total_productos / $por_pagina);
    
    echo "<div class='product-count'>Mostrando " . min($total_productos, $por_pagina) . " de $total_productos productos</div>";
    
    if ($total_paginas > 1) {
      echo "<div class='pagination'>";
      for ($i = 1; $i <= $total_paginas; $i++) {
        echo "<a href='?pagina=$i' " . ($pagina == $i ? "class='active'" : "") . ">$i</a>";
      }
      echo "</div>";
    }
    ?>
  <?php else: ?>
    <!-- Formulario para agregar/editar producto -->
    <div class="form-container">
      <form method="POST" enctype="multipart/form-data">
        <?php if ($modo == 'editar'): ?>
          <input type="hidden" name="id_producto" value="<?php echo $producto['id']; ?>">
        <?php endif; ?>
        
        <div class="form-group">
          <label for="nombre">Nombre del Producto</label>
          <input type="text" id="nombre" name="nombre" class="form-control" required 
                 value="<?php echo $modo == 'editar' ? $producto['nombre'] : ''; ?>">
        </div>
        
        <div class="form-group">
          <label for="descripcion">Descripción del Producto</label>
          <textarea id="descripcion" name="descripcion" class="form-control" required><?php echo $modo == 'editar' ? $producto['descripcion'] : ''; ?></textarea>
        </div>
        
        <div class="form-group">
          <label for="precio">Precio ($)</label>
          <input type="number" step="0.01" id="precio" name="precio" class="form-control" required
                 value="<?php echo $modo == 'editar' ? $producto['precio'] : ''; ?>">
        </div>
        
        <div class="form-group">
          <label for="stock">Stock Disponible</label>
          <input type="number" id="stock" name="stock" class="form-control" required
                 value="<?php echo $modo == 'editar' ? $producto['stock'] : ''; ?>">
        </div>
        
        <div class="form-group">
          <label for="categoria">Categoría</label>
          <select id="categoria" name="categoria" class="form-control" required>
            <option value="">Seleccione Categoría</option>
            <?php
            $categorias = mysqli_query($conexion, "SELECT * FROM categorias ORDER BY nombre");
            while ($cat = mysqli_fetch_assoc($categorias)) {
                $selected = ($modo == 'editar' && $producto['id_categoria'] == $cat['id']) ? 'selected' : '';
                echo "<option value='" . $cat['id'] . "' $selected>" . $cat['nombre'] . "</option>";
            }
            ?>
          </select>
        </div>
        
        <div class="form-group">
          <label for="imagen">
            <?php echo $modo == 'editar' ? 'Cambiar Imagen (opcional)' : 'Imagen del Producto'; ?>
          </label>
          <?php if ($modo == 'editar' && !empty($producto['imagen'])): ?>
            <div style="margin-bottom: 10px;">
              <p>Imagen actual:</p>
              <?php
              // Mostrar la imagen actual con la ruta correcta
              $imagen_path = $producto['imagen'];
              if (strpos($imagen_path, 'productos/') !== 0) {
                  $imagen_path = 'productos/' . $imagen_path;
              }
              ?>
              <img src="img/<?php echo $imagen_path; ?>" alt="Imagen actual" style="max-width: 100px;">
            </div>
          <?php endif; ?>
          <div class="file-input-container">
            <label for="imagen" class="file-input-label">Seleccionar archivo</label>
            <input type="file" id="imagen" name="imagen" accept="image/*" <?php echo $modo == 'editar' ? '' : 'required'; ?>>
            <span class="file-name" id="file-name">No se ha seleccionado archivo</span>
          </div>
        </div>
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px;">
          <a href="?modo=listar" class="btn btn-secondary">Volver al Listado</a>
          <button type="submit" name="guardar_producto" class="btn btn-primary">
            <?php echo $modo == 'editar' ? 'Actualizar Producto' : 'Guardar Producto'; ?>
          </button>
        </div>
      </form>
    </div>
  <?php endif; ?>
</main>

<footer>
  <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
</footer>

<!-- Formulario oculto para eliminar producto -->
<form id="form-eliminar" method="POST" style="display:none;">
  <input type="hidden" name="eliminar_producto" value="1">
  <input type="hidden" name="id_producto" id="id_eliminar">
</form>

<script>
  // Script para mostrar el nombre del archivo seleccionado
  document.getElementById('imagen')?.addEventListener('change', function() {
    const fileName = this.files[0]?.name || 'No se ha seleccionado archivo';
    document.getElementById('file-name').textContent = fileName;
  });
  
  // Función para confirmar eliminación
  function confirmarEliminar(id) {
    if (confirm('¿Está seguro de que desea eliminar este producto? Esta acción no se puede deshacer.')) {
      document.getElementById('id_eliminar').value = id;
      document.getElementById('form-eliminar').submit();
    }
  }
</script>

</body>
</html>
