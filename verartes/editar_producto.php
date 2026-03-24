<?php
session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'admin') {
    header('Location: login.php');
    exit();
}
include 'includes/conexion.php';

if (!isset($_GET['id'])) {
    header('Location: admin_panel.php');
    exit();
}

$id_producto = intval($_GET['id']);

// Consultar información actual del producto
$resultado = mysqli_query($conexion, "SELECT * FROM productos WHERE id = $id_producto");
$producto = mysqli_fetch_assoc($resultado);

if (!$producto) {
    echo "Producto no encontrado.";
    exit();
}

// Actualizar producto si envían el formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
    $descripcion = mysqli_real_escape_string($conexion, $_POST['descripcion']);
    $precio = floatval($_POST['precio']);
    $stock = intval($_POST['stock']);
    $categoria = intval($_POST['categoria']);
    $imagen_actual = $producto['imagen'];

    // Si suben nueva imagen
    if (!empty($_FILES['imagen']['name'])) {
        $imagen = $_FILES['imagen']['name'];
        $ruta_temp = $_FILES['imagen']['tmp_name'];
        $ruta_destino = 'img/' . $imagen;
        move_uploaded_file($ruta_temp, $ruta_destino);
    } else {
        $imagen = $imagen_actual;
    }

    $query = "UPDATE productos SET nombre='$nombre', descripcion='$descripcion', precio=$precio, stock=$stock, id_categoria=$categoria, imagen='$imagen' WHERE id = $id_producto";

    if (mysqli_query($conexion, $query)) {
        echo "<script>alert('Producto actualizado exitosamente.'); window.location.href='admin_panel.php';</script>";
    } else {
        echo "Error al actualizar producto: " . mysqli_error($conexion);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar Producto - Verartes</title>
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
    <h1>Editar Producto</h1>

    <form method="POST" enctype="multipart/form-data">
      <input type="text" name="nombre" value="<?php echo htmlspecialchars($producto['nombre']); ?>" required><br><br>
      <textarea name="descripcion" required><?php echo htmlspecialchars($producto['descripcion']); ?></textarea><br><br>
      <input type="number" step="0.01" name="precio" value="<?php echo $producto['precio']; ?>" required><br><br>
      <input type="number" name="stock" value="<?php echo $producto['stock']; ?>" required><br><br>

      <select name="categoria" required>
        <?php
        $categorias = mysqli_query($conexion, "SELECT * FROM categorias");
        while ($cat = mysqli_fetch_assoc($categorias)) {
            $selected = ($producto['id_categoria'] == $cat['id']) ? 'selected' : '';
            echo "<option value='" . $cat['id'] . "' $selected>" . $cat['nombre'] . "</option>";
        }
        ?>
      </select><br><br>

      <p>Imagen Actual: <br><img src="img/<?php echo $producto['imagen']; ?>" width="100"></p>
      <input type="file" name="imagen"><br><br>

      <button type="submit" class="btn-enviar">Guardar Cambios</button>
    </form>

  </div>
</main>

<footer>
  <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
</footer>

</body>
</html>
