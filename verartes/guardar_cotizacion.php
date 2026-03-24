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
    die(json_encode(['success' => false, 'message' => 'Connection failed: ' . $conn->connect_error]));
}

// Set content type to JSON
header('Content-Type: application/json');

// Check if all required data is present
if (!isset($_POST['nombre']) || !isset($_POST['correo']) || !isset($_POST['telefono']) || !isset($_POST['productos'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

// Sanitize inputs
$nombre = $conn->real_escape_string($_POST['nombre']);
$correo = $conn->real_escape_string($_POST['correo']);
$telefono = $conn->real_escape_string($_POST['telefono']);
$productos_json = $_POST['productos'];

// Decode JSON products
$productos = json_decode($productos_json, true);
if (!$productos) {
    echo json_encode(['success' => false, 'message' => 'Formato de productos inválido']);
    exit;
}

// Import PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'js/vendor/autoload.php';

// Start transaction
$conn->begin_transaction();

try {
    // Check if client exists
    $check_client = $conn->query("SELECT id FROM clientes WHERE correo = '$correo'");
    
    if ($check_client->num_rows > 0) {
        // Update existing client
        $client_row = $check_client->fetch_assoc();
        $client_id = $client_row['id'];
        $conn->query("UPDATE clientes SET nombre = '$nombre', telefono = '$telefono' WHERE id = $client_id");
    } else {
        // Insert new client
        $conn->query("INSERT INTO clientes (nombre, correo, telefono) VALUES ('$nombre', '$correo', '$telefono')");
        $client_id = $conn->insert_id;
    }
    
    // Get product IDs
    $product_ids = [];
    foreach ($productos as $producto) {
        $nombre_producto = $conn->real_escape_string($producto['nombre']);
        $result = $conn->query("SELECT id FROM productos WHERE nombre = '$nombre_producto'");
        
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $product_ids[] = $row['id'];
        }
    }
    
    // Convert product IDs to comma-separated string
    $productos_ids = implode(',', $product_ids);
    
    // Insert order
    $fecha = date('Y-m-d H:i:s');
    $conn->query("INSERT INTO pedidos (id_cliente, productos, fecha, estado) VALUES ($client_id, '$productos_ids', '$fecha', 'Pendiente')");
    $order_id = $conn->insert_id;  // <-- captura ID del pedido
    
    // Commit transaction
    $conn->commit();
    
    // Enviar correo con PHPMailer
    try {
        $mail = new PHPMailer(true);
        // Configuración SMTP
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'verartesweb@gmail.com';
        $mail->Password   = 'alrh luvj xlgf xjmt';
        $mail->SMTPSecure = 'ssl';
        $mail->Port = 465;  
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Establecer codificación UTF-8
        $mail->CharSet = 'UTF-8';

        // Destinatario y remitente
        $mail->setFrom('verartesweb@gmail.com', 'VerArtes Web');
        $mail->addAddress('verartesweb@gmail.com');

        // Contenido del mensaje
        $mail->isHTML(true);
        $mail->Subject = "Nueva cotización #{$order_id} guardada";
        $body  = "<h2>Detalles de la cotización #{$order_id}</h2>";
        $body .= "<p>Cliente: {$nombre}</p>";
        $body .= "<p>Correo: {$correo}</p>";
        $body .= "<p>Teléfono: {$telefono}</p>";
        $body .= "<p>Productos:<ul>";
        foreach ($productos as $p) {
            $body .= "<li>" . htmlspecialchars($p['nombre']) . "</li>";
        }
        $body .= "</ul></p>";
        $body .= "<p>Fecha: {$fecha}</p>";
        $mail->Body = $body;

        $mail->send();
    } catch (Exception $e) {
        // Opcional: log($e->getMessage());
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// Close connection
$conn->close();
?>
