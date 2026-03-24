<?php
// Require composer autoload
require 'js/vendor/autoload.php';

// Import PhpSpreadsheet classes
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Database connection details
$servername = "localhost";
$username = "root"; // Change as needed
$password = ""; // Change as needed
$dbname = "verartes"; // Change as needed

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create a new spreadsheet
$spreadsheet = new Spreadsheet();

// Set document properties
$spreadsheet->getProperties()
    ->setCreator('Verartes')
    ->setTitle('Export de Base de Datos')
    ->setDescription('Export completo de todas las tablas');

// --------- FUNCTION TO CREATE WORKSHEET FOR A TABLE ---------
function createWorksheet($spreadsheet, $conn, $tableName, $columns, $query = null) {
    // Add a worksheet
    $worksheet = $spreadsheet->createSheet();
    $worksheet->setTitle($tableName);
    
    // Set column headers
    $col = 'A';
    foreach ($columns as $header) {
        $worksheet->setCellValue($col . '1', $header);
        $worksheet->getColumnDimension($col)->setAutoSize(true);
        $col++;
    }
    
    // Style the header row
    $lastCol = --$col;
    $worksheet->getStyle('A1:' . $lastCol . '1')->applyFromArray([
        'font' => ['bold' => true],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'color' => ['rgb' => 'CCCCCC'],
        ],
    ]);
    
    // If no custom query provided, build a simple SELECT *
    if ($query === null) {
        $query = "SELECT * FROM $tableName";
    }
    
    $result = $conn->query($query);
    
    if ($result->num_rows > 0) {
        $row = 2; // Start from row 2
        while ($data = $result->fetch_assoc()) {
            $col = 'A';
            foreach ($columns as $key => $header) {
                $cellValue = isset($data[$key]) ? $data[$key] : '';
                $worksheet->setCellValue($col . $row, $cellValue);
                $col++;
            }
            $row++;
        }
    }
    
    return $worksheet;
}

// --------- EXPORT TABLE: PEDIDOS ---------
$pedidosColumns = [
    'id' => 'ID', 
    'id_cliente' => 'ID Cliente', 
    'productos' => 'Productos', 
    'fecha' => 'Fecha', 
    'estado' => 'Estado',
    'atendido_por' => 'Atendido Por',
    'atendido_fecha' => 'Fecha de Atención',
    'valor_total' => 'Valor Total'
];

// Use a custom query for pedidos to get related data
$pedidosQuery = "
    SELECT p.*, c.nombre as nombre_cliente, a.nombre_completo as nombre_atendido 
    FROM pedidos p
    LEFT JOIN clientes c ON p.id_cliente = c.id
    LEFT JOIN admin a ON p.atendido_por = a.id
";

$pedidosSheet = createWorksheet($spreadsheet, $conn, 'pedidos', 
    array_merge($pedidosColumns, ['nombre_cliente' => 'Nombre Cliente', 'nombre_atendido' => 'Nombre Atendido']), 
    $pedidosQuery);

// --------- EXPORT TABLE: PRODUCTOS ---------
$productosColumns = [
    'id' => 'ID',
    'nombre' => 'Nombre',
    'descripcion' => 'Descripción',
    'precio' => 'Precio',
    'imagen' => 'Imagen',
    'id_Categoria' => 'ID Categoría',
    'stock' => 'Stock'
];

// Use a custom query for productos to include category name
$productosQuery = "
    SELECT p.*, c.nombre as nombre_categoria
    FROM productos p
    LEFT JOIN categorias c ON p.id_Categoria = c.id
";

$productosSheet = createWorksheet($spreadsheet, $conn, 'productos', 
    array_merge($productosColumns, ['nombre_categoria' => 'Nombre Categoría']), 
    $productosQuery);

// --------- EXPORT TABLE: CLIENTES ---------
$clientesColumns = [
    'id' => 'ID',
    'nombre' => 'Nombre',
    'correo' => 'Correo',
    'telefono' => 'Teléfono',
    'fecha_registro' => 'Fecha Registro'
];

$clientesSheet = createWorksheet($spreadsheet, $conn, 'clientes', $clientesColumns);

// --------- EXPORT TABLE: CATEGORIAS ---------
$categoriasColumns = [
    'id' => 'ID',
    'nombre' => 'Nombre',
    'descripcion' => 'Descripción'
];

$categoriasSheet = createWorksheet($spreadsheet, $conn, 'categorias', $categoriasColumns);

// --------- EXPORT TABLE: ADMIN (USUARIOS) ---------
$adminColumns = [
    'id' => 'ID',
    'usuario' => 'Usuario',
    'nombre_completo' => 'Nombre Completo',
    'correo' => 'Correo',
    'rol' => 'Rol'
];

$adminSheet = createWorksheet($spreadsheet, $conn, 'admin', $adminColumns);

// Remove the first default worksheet
$spreadsheet->removeSheetByIndex(0);
$spreadsheet->setActiveSheetIndex(0);

// Set the filename with current date
$filename = 'verartes_export_' . date('Y-m-d') . '.xlsx';

// Create writer and save file
$writer = new Xlsx($spreadsheet);

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Save to PHP output stream
$writer->save('php://output');

// Close database connection
$conn->close();
?>
