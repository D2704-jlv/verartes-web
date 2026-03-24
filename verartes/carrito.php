<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['producto'] = $_POST['producto'];
    $_SESSION['precio'] = $_POST['precio'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Carrito</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<h2>Tu Cotización</h2>
<form action="enviar_pedido.php" method="POST">
    <p><strong>Producto:</strong> <?= $_SESSION['producto'] ?></p>
    <p><strong>Precio:</strong> <?= $_SESSION['precio'] ?> $</p>
    <input type="text" name="cliente_nombre" placeholder="Tu Nombre" required>
    <input type="text" name="cliente_telefono" placeholder="Tu Teléfono (sin 0 ni +58)" required>
    <button type="submit">Enviar Pedido</button>
</form>
</body>
</html>
