<?php
header('Content-Type: application/json; charset=utf-8');
require '../controllers/conexion.php';

$data = json_decode(file_get_contents("php://input"), true);
$correo = trim($data['correo'] ?? '');

if (empty($correo)) {
    echo json_encode(['success' => false, 'message' => 'Correo no proporcionado']);
    exit;
}

// Obtener el código Pendiente más reciente
$stmt = $pdo->prepare("SELECT codigo FROM codigos_verificacion WHERE correo = ? AND estado = 'Pendiente' AND fecha_expiracion > NOW() ORDER BY id DESC LIMIT 1");
$stmt->execute([$correo]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'No hay un código de verificación vigente. Solicite uno nuevo.']);
    exit;
}

$codigoReal = (int)$row['codigo'];

// Generar 2 números aleatorios diferentes al código real
$opciones = [$codigoReal];
while (count($opciones) < 3) {
    $num = random_int(1, 999);
    if (!in_array($num, $opciones)) {
        $opciones[] = $num;
    }
}

shuffle($opciones);

echo json_encode([
    'success' => true,
    'opciones' => $opciones,
    'correo' => $correo
]);
