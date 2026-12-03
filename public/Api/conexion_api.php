<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Busca database.php dos niveles arriba (en la raíz de EduGate_MVC o dentro de app/)
$rutasPosibles = [
    __DIR__ . '/../../config/database.php',
    __DIR__ . '/../../app/config/database.php',
];

$rutaEncontrada = null;
foreach ($rutasPosibles as $ruta) {
    if (file_exists($ruta)) {
        $rutaEncontrada = $ruta;
        break;
    }
}

if (!$rutaEncontrada) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "mensaje" => "No se encontró database.php. Revisa en qué carpeta está guardado."
    ]);
    exit;
}

$config = require_once $rutaEncontrada;

try {
    $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "mensaje" => "Error de conexión a la base de datos: " . $e->getMessage()
    ]);
    exit;
}