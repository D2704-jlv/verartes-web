<?php
// Database connection
include("includes/conexion.php");

// Check connection
if (!$conexion) {
    die("Error de conexión: " . mysqli_connect_error());
}

// QUERIES FOR CLIENT ANALYTICS
// Total number of clients
$query_total_clients = "SELECT COUNT(*) as total FROM clientes";
$result_total_clients = mysqli_query($conexion, $query_total_clients);
$total_clients = mysqli_fetch_assoc($result_total_clients)['total'];

// New clients per month (last 6 months)
$query_new_clients = "SELECT DATE_FORMAT(fecha_registro, '%Y-%m') as month, COUNT(*) as new_clients 
                      FROM clientes 
                      WHERE fecha_registro >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
                      GROUP BY month 
                      ORDER BY month";
$result_new_clients = mysqli_query($conexion, $query_new_clients);

$months_clients = [];
$client_counts = [];
while ($row = mysqli_fetch_assoc($result_new_clients)) {
    $months_clients[] = $row['month'];
    $client_counts[] = $row['new_clients'];
}

// QUERIES FOR ORDER/QUOTATION ANALYTICS
// Orders by status
$query_orders_status = "SELECT estado, COUNT(*) as count 
                         FROM pedidos 
                         GROUP BY estado";
$result_orders_status = mysqli_query($conexion, $query_orders_status);

$order_status = [];
$order_counts = [];
while ($row = mysqli_fetch_assoc($result_orders_status)) {
    $order_status[] = $row['estado'];
    $order_counts[] = $row['count'];
}

// Order value per month (last 6 months)
$query_order_value = "SELECT DATE_FORMAT(fecha, '%Y-%m') as month, SUM(valor_total) as total_value 
                      FROM pedidos 
                      WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
                      GROUP BY month 
                      ORDER BY month";
$result_order_value = mysqli_query($conexion, $query_order_value);

$months_orders = [];
$order_values = [];
while ($row = mysqli_fetch_assoc($result_order_value)) {
    $months_orders[] = $row['month'];
    $order_values[] = $row['total_value'];
}

// QUERIES FOR PRODUCT ANALYTICS
// Top 5 selling products
$query_top_products = "SELECT p.nombre, SUM(dp.cantidad) as total_sold 
                       FROM detalle_pedido dp 
                       JOIN productos p ON dp.id_producto = p.id 
                       GROUP BY dp.id_producto 
                       ORDER BY total_sold DESC 
                       LIMIT 5";
$result_top_products = mysqli_query($conexion, $query_top_products);

$product_names = [];
$product_sales = [];
while ($row = mysqli_fetch_assoc($result_top_products)) {
    $product_names[] = $row['nombre'];
    $product_sales[] = $row['total_sold'];
}

// Products by category
$query_products_category = "SELECT id_categoria, COUNT(*) as count 
                           FROM productos 
                           GROUP BY id_categoria";
$result_products_category = mysqli_query($conexion, $query_products_category);

$categories = [];
$category_counts = [];
while ($row = mysqli_fetch_assoc($result_products_category)) {
    $categories[] = $row['id_categoria'];
    $category_counts[] = $row['count'];
}

// QUERIES FOR ADMIN/USER ANALYTICS
// User activity (logins per month)
$query_user_activity = "SELECT DATE_FORMAT(ultimo_login, '%Y-%m') as month, COUNT(*) as logins 
                        FROM admin 
                        WHERE ultimo_login >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
                        GROUP BY month 
                        ORDER BY month";
$result_user_activity = mysqli_query($conexion, $query_user_activity);

$months_logins = [];
$login_counts = [];
while ($row = mysqli_fetch_assoc($result_user_activity)) {
    $months_logins[] = $row['month'];
    $login_counts[] = $row['logins'];
}

// QUERIES FOR USER PERFORMANCE (quotation status changes)
$query_user_performance = "SELECT a.nombre_completo AS admin_name, p.estado AS status, COUNT(*) as count 
                          FROM pedidos p
                          JOIN admin a ON p.atendido_por = a.id
                          GROUP BY a.id, p.estado
                          ORDER BY a.nombre_completo, p.estado";
$result_user_performance = mysqli_query($conexion, $query_user_performance);

$admin_names = [];
$admin_data = [];
$status_types = [];

// Process the data
while ($row = mysqli_fetch_assoc($result_user_performance)) {
    $admin_name = $row['admin_name'];
    $status = $row['status'];
    $count = $row['count'];
    
    // Add admin name if not already in the array
    if (!in_array($admin_name, $admin_names)) {
        $admin_names[] = $admin_name;
        $admin_data[$admin_name] = [];
    }
    
    // Add status if not already in the array
    if (!in_array($status, $status_types)) {
        $status_types[] = $status;
    }
    
    // Store the count for this admin and status
    $admin_data[$admin_name][$status] = $count;
}

// Now prepare the data for Chart.js
$chart_datasets = [];
$color_index = 0;
foreach ($admin_names as $admin) {
    $data = [];
    foreach ($status_types as $status) {
        $data[] = isset($admin_data[$admin][$status]) ? $admin_data[$admin][$status] : 0;
    }
    
    // Create dataset for this admin
    $chart_datasets[] = [
        'label' => $admin,
        'data' => $data,
        'backgroundColor' => str_replace('0.7', '0.2', $chartColors[$color_index % count($chartColors)]),
        'borderColor' => str_replace('0.7', '1', $chartColors[$color_index % count($chartColors)]),
        'borderWidth' => 2
    ];
    $color_index++;
}

mysqli_close($conexion);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estadísticas Generales</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 30px;
        }
        .dashboard-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            padding: 15px;
        }
        .summary-card {
            text-align: center;
            padding: 20px;
        }
        .summary-number {
            font-size: 2.5rem;
            font-weight: bold;
        }
        .summary-label {
            font-size: 1rem;
            color: #6c757d;
        }
    </style>
</head>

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
<body>
    <div class="container-fluid my-4">
        <h1 class="text-center mb-4">Panel de Estadísticas</h1>
        
        <!-- Summary Cards Row -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="dashboard-card bg-white summary-card">
                    <div class="summary-number"><?php echo $total_clients; ?></div>
                    <div class="summary-label">Clientes Totales</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card bg-white summary-card">
                    <div class="summary-number" id="totalOrders">-</div>
                    <div class="summary-label">Pedidos Totales</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card bg-white summary-card">
                    <div class="summary-number" id="totalProducts">-</div>
                    <div class="summary-label">Productos</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card bg-white summary-card">
                    <div class="summary-number" id="totalRevenue">-</div>
                    <div class="summary-label">Ingresos Totales</div>
                </div>
            </div>
        </div>
        
        <!-- Client Charts Row -->
        <div class="row mb-4">
            <h2 class="text-center mb-3">Análisis de Clientes</h2>
            <div class="col-md-6">
                <div class="dashboard-card bg-white">
                    <h4>Nuevos Clientes (Últimos 6 meses)</h4>
                    <div class="chart-container">
                        <canvas id="newClientsChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="dashboard-card bg-white">
                    <h4>Distribución Regional de Clientes</h4>
                    <div class="chart-container">
                        <canvas id="clientRegionChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Order Charts Row -->
        <div class="row mb-4">
            <h2 class="text-center mb-3">Análisis de Pedidos</h2>
            <div class="col-md-6">
                <div class="dashboard-card bg-white">
                    <h4>Pedidos por Estado</h4>
                    <div class="chart-container">
                        <canvas id="orderStatusChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="dashboard-card bg-white">
                    <h4>Valor de Pedidos (Últimos 6 meses)</h4>
                    <div class="chart-container">
                        <canvas id="orderValueChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Product Charts Row -->
        <div class="row mb-4">
            <h2 class="text-center mb-3">Análisis de Productos</h2>
            <div class="col-md-6">
                <div class="dashboard-card bg-white">
                    <h4>Top 5 Productos Más Vendidos</h4>
                    <div class="chart-container">
                        <canvas id="topProductsChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="dashboard-card bg-white">
                    <h4>Productos por Categoría</h4>
                    <div class="chart-container">
                        <canvas id="productCategoryChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Admin/User Charts Row -->
        <div class="row mb-4">
            <h2 class="text-center mb-3">Análisis de Usuarios</h2>
            <div class="col-md-6">
                <div class="dashboard-card bg-white">
                    <h4>Actividad de Usuarios (Últimos 6 meses)</h4>
                    <div class="chart-container">
                        <canvas id="userActivityChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="dashboard-card bg-white">
                    <h4>Cambios de Estado en Cotizaciones por Usuario</h4>
                    <div class="chart-container">
                        <canvas id="userPerformanceChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap & Chart.js Initialization -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set defaults for all charts
        Chart.defaults.font.family = 'Arial, sans-serif';
        Chart.defaults.color = '#555';
        
        // Chart colors
        const chartColors = [
            'rgba(54, 162, 235, 0.7)',
            'rgba(255, 99, 132, 0.7)',
            'rgba(75, 192, 192, 0.7)',
            'rgba(255, 159, 64, 0.7)',
            'rgba(153, 102, 255, 0.7)',
            'rgba(255, 205, 86, 0.7)',
            'rgba(201, 203, 207, 0.7)'
        ];
        
        // New Clients Chart
        const newClientsChart = new Chart(
            document.getElementById('newClientsChart'),
            {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($months_clients); ?>,
                    datasets: [{
                        label: 'Nuevos Clientes',
                        data: <?php echo json_encode($client_counts); ?>,
                        backgroundColor: chartColors[0],
                        borderColor: chartColors[0].replace('0.7', '1'),
                        borderWidth: 2,
                        tension: 0.2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            }
        );
        
        // Client Region Chart (Placeholder with dummy data)
        const clientRegionChart = new Chart(
            document.getElementById('clientRegionChart'),
            {
                type: 'pie',
                data: {
                    labels: ['Norte', 'Sur', 'Este', 'Oeste', 'Centro'],
                    datasets: [{
                        data: [25, 20, 18, 15, 22],
                        backgroundColor: chartColors,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                        }
                    }
                }
            }
        );

        // Order Status Chart
        const orderStatusChart = new Chart(
            document.getElementById('orderStatusChart'),
            {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($order_status); ?>,
                    datasets: [{
                        label: 'Número de Pedidos',
                        data: <?php echo json_encode($order_counts); ?>,
                        backgroundColor: chartColors,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            }
        );
        
        // Order Value Chart
        const orderValueChart = new Chart(
            document.getElementById('orderValueChart'),
            {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($months_orders); ?>,
                    datasets: [{
                        label: 'Valor Total de Pedidos',
                        data: <?php echo json_encode($order_values); ?>,
                        backgroundColor: chartColors[1],
                        borderColor: chartColors[1].replace('0.7', '1'),
                        borderWidth: 2,
                        tension: 0.2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '$' + value.toLocaleString();
                                }
                            }
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return '$' + context.raw.toLocaleString();
                                }
                            }
                        }
                    }
                }
            }
        );
        
        // Top Products Chart
        const topProductsChart = new Chart(
            document.getElementById('topProductsChart'),
            {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($product_names); ?>,
                    datasets: [{
                        label: 'Unidades Vendidas',
                        data: <?php echo json_encode($product_sales); ?>,
                        backgroundColor: chartColors[2],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            }
        );
        
        // Product Category Chart
        const productCategoryChart = new Chart(
            document.getElementById('productCategoryChart'),
            {
                type: 'doughnut',
                data: {
                    labels: <?php echo json_encode($categories); ?>,
                    datasets: [{
                        data: <?php echo json_encode($category_counts); ?>,
                        backgroundColor: chartColors,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                        }
                    }
                }
            }
        );
        
        // User Activity Chart
        const userActivityChart = new Chart(
            document.getElementById('userActivityChart'),
            {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($months_logins); ?>,
                    datasets: [{
                        label: 'Inicios de Sesión',
                        data: <?php echo json_encode($login_counts); ?>,
                        backgroundColor: chartColors[4],
                        borderColor: chartColors[4].replace('0.7', '1'),
                        borderWidth: 2,
                        tension: 0.2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            }
        );
        
        // User Performance Chart
        const userPerformanceChart = new Chart(
            document.getElementById('userPerformanceChart'),
            {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($status_types); ?>,
                    datasets: <?php echo json_encode($chart_datasets); ?>
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    },
                    plugins: {
                        title: {
                            display: true,
                            text: 'Cambios de Estado en Cotizaciones por Usuario'
                        },
                        legend: {
                            position: 'top',
                        }
                    }
                }
            }
        );

        // Update summary cards with placeholder data
        document.getElementById('totalOrders').textContent = '<?php echo array_sum($order_counts); ?>';
        document.getElementById('totalProducts').textContent = '<?php echo array_sum($category_counts); ?>';
        document.getElementById('totalRevenue').textContent = '$' + (<?php echo array_sum($order_values); ?>).toLocaleString();
    </script>
</body>


<footer>
  <p>© 2025 Verartes C.A. Todos los derechos reservados.</p>
</footer>
</html>
