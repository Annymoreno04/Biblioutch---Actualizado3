<?php
header('Content-Type: application/json; charset=utf-8');
require '../controllers/conexion.php';

$data = json_decode(file_get_contents("php://input"), true);
$correo = trim($data['correo'] ?? '');
$codigoIngresado = (int)($data['codigo'] ?? 0);

if (empty($correo) || $codigoIngresado === 0) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

// Buscar código Pendiente y no expirado
$stmt = $pdo->prepare("SELECT id, codigo FROM codigos_verificacion WHERE correo = ? AND estado = 'Pendiente' AND fecha_expiracion > NOW() ORDER BY id DESC LIMIT 1");
$stmt->execute([$correo]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'No hay un código de verificación vigente. Solicite uno nuevo.']);
    exit;
}

if ((int)$row['codigo'] !== $codigoIngresado) {
    echo json_encode(['success' => false, 'message' => 'El código ingresado es incorrecto']);
    exit;
}

// Marcar código como Verificado
$stmt = $pdo->prepare("UPDATE codigos_verificacion SET estado = 'Verificado' WHERE id = ?");
$stmt->execute([$row['id']]);

// Obtener datos del usuario
$stmt = $pdo->prepare("SELECT nombre_completo, tipo_usuario FROM personal_autorizado WHERE correo_institucional = ? AND estado = 'Activo'");
$stmt->execute([$correo]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Identidad verificada correctamente',
    'user' => [
        'nombre' => $user['nombre_completo'],
        'rol' => $user['tipo_usuario'],
        'correo' => $correo
    ]
]);
