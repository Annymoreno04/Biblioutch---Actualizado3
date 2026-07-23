<?php
header('Content-Type: application/json; charset=utf-8');
require '../controllers/conexion.php';

$data = json_decode(file_get_contents("php://input"), true);
$correo = trim($data['correo'] ?? '');

if (empty($correo)) {
    echo json_encode(['success' => false, 'message' => 'Correo no proporcionado']);
    exit;
}

// Verificar que el correo exista y esté activo
$stmt = $pdo->prepare("SELECT id, nombre_completo, tipo_usuario FROM personal_autorizado WHERE correo_institucional = ? AND estado = 'Activo'");
$stmt->execute([$correo]);
$personal = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$personal) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autorizado']);
    exit;
}

// Generar nuevo código
$codigo = random_int(1, 999);

// Invalidar códigos anteriores no verificados
$stmt = $pdo->prepare("UPDATE codigos_verificacion SET estado = 'Expirado' WHERE correo = ? AND estado = 'Pendiente'");
$stmt->execute([$correo]);

// Calcular fecha de expiración
$fechaGeneracion = date('Y-m-d H:i:s');
$fechaExpiracion = date('Y-m-d H:i:s', strtotime('+10 minutes'));

// Guardar nuevo código
$stmt = $pdo->prepare("INSERT INTO codigos_verificacion (correo, codigo, estado, fecha_generacion, fecha_expiracion) VALUES (?, ?, 'Pendiente', ?, ?)");
$stmt->execute([$correo, $codigo, $fechaGeneracion, $fechaExpiracion]);

// Enviar correo
require_once '../lib/Mailer.php';
$emailConfig = require '../config/email.php';
$mailer = new Mailer($emailConfig);

$asunto = "=?UTF-8?B?" . base64_encode("Código de verificación - Sistema de Préstamos UTCH") . "?=";
$mensaje = "Hola,\n\n";
$mensaje .= "Has solicitado un nuevo código de verificación.\n\n";
$mensaje .= "Tu nuevo código es:\n\n";
$mensaje .= "        $codigo\n\n";
$mensaje .= "Selecciona este número en la pantalla de verificación para ingresar.\n\n";
$mensaje .= "Este código expirará en 10 minutos.\n\n";
$mensaje .= "Universidad Tecnológica del Chocó\n";
$mensaje .= "Biblioteca \"Miguel A. Caicedo Mena\"";

$enviado = $mailer->send($correo, $asunto, $mensaje);

if (!$enviado) {
    error_log("[Reenviar] No se pudo enviar el correo a: $correo — " . $mailer->getLastError());
    echo json_encode([
        'success' => false,
        'message' => 'No fue posible reenviar el código de verificación. Verifique la configuración SMTP.',
        'error' => $mailer->getLastError()
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Código reenviado al correo institucional',
    'correo' => $correo
]);
