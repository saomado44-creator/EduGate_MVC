<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/conexion_api.php';

$datos = json_decode(file_get_contents("php://input"), true);
$documento = trim($datos['documento'] ?? '');
$password = $datos['password'] ?? '';

if ($documento === '' || $password === '') {
    echo json_encode(["success" => false, "mensaje" => "Ingresa documento y contraseña"]);
    exit;
}

$sql = "SELECT 
            u.id_usuario,
            u.numero_documento,
            u.codigo_institucional,
            u.nombres,
            u.apellidos,
            u.contrasena_hash,
            u.estado,
            COALESCE(r.tipo_rol, 'Usuario') AS rol,
            COALESCE(p.nombre, 'Institución Educativa') AS programa,
            c.codigo_qr,
            c.estado AS estado_carnet
        FROM usuarios u
        LEFT JOIN usuario_roles ur ON ur.id_usuario = u.id_usuario AND ur.estado = 1
        LEFT JOIN roles r ON r.id_rol = ur.id_rol AND r.estado = 1
        LEFT JOIN programas p ON p.id_programa = u.id_programa
        LEFT JOIN carnets c ON c.id_usuario = u.id_usuario
        WHERE u.numero_documento = :doc OR u.correo_institucional = :doc
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([':doc' => $documento]);
$usuario = $stmt->fetch();

if (!$usuario) {
    echo json_encode(["success" => false, "mensaje" => "Usuario no encontrado en la base de datos"]);
    exit;
}

if ((int)$usuario['estado'] !== 1) {
    echo json_encode(["success" => false, "mensaje" => "Tu usuario está inactivo"]);
    exit;
}

if (!password_verify($password, $usuario['contrasena_hash'])) {
    echo json_encode(["success" => false, "mensaje" => "Contraseña incorrecta"]);
    exit;
}

unset($usuario['contrasena_hash']);

echo json_encode([
    "success" => true,
    "mensaje" => "Inicio de sesión exitoso",
    "usuario" => $usuario
]);