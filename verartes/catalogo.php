<?php
// Database connection
$servername = "localhost";
$username = "root"; // Change as needed
$password = ""; // Change as needed
$dbname = "verartes"; // Change to your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle search and filtering
$where_clause = "";
$search = isset($_GET['search']) ? $_GET['search'] : '';
$categoria = isset($_GET['categoria']) ? $_GET['categoria'] : '';

if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    // Modified search to be case-insensitive and trim any extra spaces
    $where_clause .= " AND LOWER(p.nombre) LIKE LOWER('%$search%')";
    
    // Optional debugging (remove in production)
    // echo "<!-- Debug: Search query for '$search' -->";
}

if (!empty($categoria) && $categoria != 'todas') {
    $categoria = $conn->real_escape_string($categoria);
    $where_clause .= " AND p.id_categoria = '$categoria'";
}

// Prepare query
$query = "SELECT p.*, c.nombre as categoria_nombre 
          FROM productos p 
          LEFT JOIN categorias c ON p.id_categoria = c.id 
          WHERE 1=1 $where_clause";

// Optional debugging (remove in production)
// echo "<!-- Debug: Full query: $query -->";

// Execute query
$result = $conn->query($query);

// Get categories for filter
$cat_query = "SELECT * FROM categorias";
$categorias = $conn->query($cat_query);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Verartes | Catálogo</title>

  <!-- Estilos -->
  <link rel="stylesheet" href="css/style.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <!-- SweetAlert2 CDN -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    .filtros {
      margin: 20px 0 30px;
      background: #f9f9f9;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .filtros form {
      display: flex;
      flex-direction: column;
      gap: 15px;
      max-width: 100%;
    }
    
    @media (min-width: 768px) {
      .filtros form {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
      }
      
      .search-box {
        flex: 2;
      }
      
      .filter-box {
        flex: 1;
        justify-content: flex-end;
      }
    }
    
    .search-box {
      display: flex;
      width: 100%;
    }
    
    .search-box input {
      padding: 12px 15px;
      width: 100%;
      border: 1px solid #ddd;
      border-radius: 6px 0 0 6px;
      font-size: 16px;
      transition: all 0.3s;
      border-right: none;
    }
    
    .search-box input:focus {
      outline: none;
      border-color: #666;
      box-shadow: 0 0 5px rgba(0,0,0,0.1);
    }
    
    .search-box button {
      background: #4a6da7;
      color: white;
      border: none;
      padding: 0 20px;
      border-radius: 0 6px 6px 0;
      cursor: pointer;
      transition: background 0.3s;
    }
    
    .search-box button:hover {
      background: #3a5d97;
    }
    
    .filter-box {
      display: flex;
      align-items: center;
      gap: 10px;
      width: 100%;
    }
    
    .filter-box label {
      font-weight: bold;
      white-space: nowrap;
    }
    
    .filter-box select {
      padding: 12px 15px;
      border: 1px solid #ddd;
      border-radius: 6px;
      font-size: 16px;
      background: white;
      cursor: pointer;
      transition: all 0.3s;
      appearance: none;
      background-image: url("data:image/svg+xml;utf8,<svg fill='black' height='24' viewBox='0 0 24 24' width='24' xmlns='http://www.w3.org/2000/svg'><path d='M7 10l5 5 5-5z'/><path d='M0 0h24v24H0z' fill='none'/></svg>");
      background-repeat: no-repeat;
      background-position: right 10px center;
      flex-grow: 1;
      max-width: 100%;
    }
    
    .filter-box select:focus {
      outline: none;
      border-color: #666;
      box-shadow: 0 0 5px rgba(0,0,0,0.1);
    }
    
    /* Product listing improvements */
    .productos {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
      gap: 25px;
    }
    
    .producto {
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 3px 10px rgba(0,0,0,0.1);
      transition: transform 0.3s, box-shadow 0.3s;
    }
    
    .producto:hover {
      transform: translateY(-5px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.15);
    }
    
    .producto img {
      width: 100%;
      height: 200px;
      object-fit: cover;
    }
    
    .producto h3 {
      margin: 15px 15px 5px;
      font-size: 18px;
    }
    
    .producto .descripcion {
      margin: 0 15px 10px;
      font-size: 14px;
      color: #666;
      height: 40px;
      overflow: hidden;
    }
    
    .producto p:not(.descripcion) {
      margin: 10px 15px;
      font-weight: bold;
      color: #4a6da7;
      font-size: 18px;
    }
    
    .producto .btn {
      margin: 10px 15px 15px;
      display: block;
      text-align: center;
      padding: 10px;
      background: #4a6da7;
      color: white;
      text-decoration: none;
      border-radius: 6px;
      transition: background 0.3s;
    }
    
    .producto .btn:hover {
      background: #3a5d97;
    }
    
    /* Results message */
    .no-results {
      text-align: center;
      padding: 30px;
      background: #f9f9f9;
      border-radius: 8px;
      margin: 20px 0;
      color: #666;
    }
  </style>
</head>
<body>

  <!-- Encabezado -->
  <header>
    <nav>
      <ul>
        <li><a href="index.html">Inicio</a></li>
        <li><a href="catalogo.php">Catálogo</a></li>
        <li><a href="index.html#nosotros">Nosotros</a></li>
        <li><a href="login.php">Iniciar Sesión</a></li>
        <li><a href="#carrito">Ver Cotización</a></li>
      </ul>
    </nav>
  </header>

  <!-- Sección de productos -->
  <main>
    <section class="catalogo">
      <h1>Catálogo de Productos</h1>
      
      <!-- Search and Filter Form -->
      <div class="filtros">
        <form action="catalogo.php" method="GET">
          <div class="search-box">
            <input type="text" name="search" placeholder="¿Qué estás buscando?" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit"><i class="fas fa-search"></i></button>
          </div>
          <div class="filter-box">
            <label for="categoria">Categoría:</label>
            <select name="categoria" id="categoria" onchange="this.form.submit()">
              <option value="todas">Todas las categorías</option>
              <?php while($cat = $categorias->fetch_assoc()): ?>
                <option value="<?php echo $cat['id']; ?>" <?php if($categoria == $cat['id']) echo "selected"; ?>>
                  <?php echo htmlspecialchars($cat['nombre']); ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
        </form>
      </div>
      
      <div class="productos">
        <?php 
        if ($result && $result->num_rows > 0) {
          while($row = $result->fetch_assoc()) {
            ?>
            <div class="producto">
              <img src="img/<?php echo htmlspecialchars($row['imagen']); ?>" alt="<?php echo htmlspecialchars($row['nombre']); ?>" />
              <h3><?php echo htmlspecialchars($row['nombre']); ?></h3>
              <p class="descripcion"><?php echo htmlspecialchars($row['descripcion']); ?></p>
              <p>$<?php echo number_format($row['precio'], 2); ?></p>
              <a href="#" class="btn" onclick="agregarProducto('<?php echo addslashes($row['nombre']); ?>', <?php echo $row['precio']; ?>)">Añadir a Cotización</a>
            </div>
            <?php
          }
        } else {
          echo '<div class="no-results"><i class="fas fa-search" style="font-size: 24px; margin-bottom: 10px;"></i><p>No se encontraron productos que coincidan con tu búsqueda.</p></div>';
        }
        ?>
      </div>
    </section>
  </main>

  <!-- Carrito de cotización -->
  <div class="carrito" id="carrito">
    <h3>🛒 Cotización</h3>
    <ul id="lista-carrito"></ul>
    <button onclick="enviarCotizacion()" class="btn-enviar">Enviar Cotización</button>
    <button onclick="vaciarCarrito()" class="btn-enviar" style="background:#ccc; color:#222; margin-top:8px;">Vaciar Cotización</button>
  </div>

  <!-- Footer -->
  <footer>
    <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
    <div class="redes-sociales">
      <a href="https://instagram.com" target="_blank"><i class="fab fa-instagram"></i></a>
      <a href="https://facebook.com" target="_blank"><i class="fab fa-facebook-f"></i></a>
      <a href="https://wa.me/584141234567" target="_blank"><i class="fab fa-whatsapp"></i></a>
    </div>
  </footer>

  <!-- Scripts -->
  <script>
    let carrito = [];

    function agregarProducto(nombre, precio) {
      carrito.push({ nombre, precio });
      mostrarCarrito();
    }

    function mostrarCarrito() {
      const lista = document.getElementById("lista-carrito");
      lista.innerHTML = "";
      carrito.forEach((item) => {
        const li = document.createElement("li");
        li.textContent = `${item.nombre} - $${item.precio}`;
        lista.appendChild(li);
      });
    }

    function enviarCotizacion() {
      if (carrito.length === 0) {
        Swal.fire({
          icon: 'warning',
          title: 'Carrito vacío',
          text: 'Agrega productos a tu cotización primero.'
        });
        return;
      }

      Swal.fire({
        title: 'Completa tus datos',
        html: `
          <input type="text" id="nombre" class="swal2-input" placeholder="Nombre completo" required>
          <input type="email" id="correo" class="swal2-input" placeholder="Correo electrónico" required>
          <input type="tel" id="telefono" class="swal2-input" placeholder="Número de teléfono" required>
        `,
        confirmButtonText: 'Enviar Cotización',
        focusConfirm: false,
        preConfirm: () => {
          const nombre = document.getElementById('nombre').value;
          const correo = document.getElementById('correo').value;
          const telefono = document.getElementById('telefono').value;
          
          if (!nombre || !correo || !telefono) {
            Swal.showValidationMessage('Por favor completa todos los campos');
            return false;
          }
          
          // Simple validation for email format
          const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
          if (!emailRegex.test(correo)) {
            Swal.showValidationMessage('Por favor ingresa un correo electrónico válido');
            return false;
          }
          
          return { nombre, correo, telefono };
        }
      }).then((result) => {
        if (result.isConfirmed) {
          // Convert cart to JSON
          const productos = JSON.stringify(carrito);
          
          // Send data to server
          const formData = new FormData();
          formData.append('nombre', result.value.nombre);
          formData.append('correo', result.value.correo);
          formData.append('telefono', result.value.telefono);
          formData.append('productos', productos);
          
          fetch('guardar_cotizacion.php', {
            method: 'POST',
            body: formData
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              Swal.fire({
                icon: 'success',
                title: '¡Cotización enviada! Te estaremos contactando pronto por WhatsApp o Correo',
                text: 'Nos pondremos en contacto contigo pronto.'
              });
              // Clear cart after successful submission
              vaciarCarrito();
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Hubo un problema al procesar tu solicitud.'
              });
            }
          })
          .catch(error => {
            Swal.fire({
              icon: 'error',
              title: 'Error de conexión',
              text: 'No pudimos procesar tu solicitud. Por favor intenta nuevamente.'
            });
            console.error('Error:', error);
          });
        }
      });
    }

    function vaciarCarrito() {
      carrito = [];
      mostrarCarrito();
    }

    function abrirModal() {
      alert("Función de inicio de sesión disponible pronto.");
    }
  </script>

<?php
// Close connection
$conn->close();
?>
</body>
</html>

