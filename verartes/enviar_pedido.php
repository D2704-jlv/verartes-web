<?php
$producto = $_GET['producto'] ?? 'Producto';
$precio = $_GET['precio'] ?? 'Precio';

$mensaje = urlencode("¡Hola! Estoy interesado en el siguiente producto:\n\nProducto: $producto\nPrecio: $precio\n\n¿Me puedes dar más información?");
$telefono = "584243162321"; // Reemplaza con tu número de WhatsApp

header("Location: https://wa.me/$telefono?text=$mensaje");
exit;
?>
