<?php
header('Content-Type: application/json; charset=utf-8');
require '../controllers/conexion.php';

$data = json_decode(file_get_contents("php://input"), true);
$correo = trim($data['correo'] ?? '');

if (empty($correo)) {
    echo json_encode(['success' => false, 'message' => 'Debe ingresar un correo institucional']);
    exit;
}

// Verificar que el correo exista en personal_autorizado y esté activo
$stmt = $pdo->prepare("SELECT id, nombre_completo, tipo_usuario, estado FROM personal_autorizado WHERE correo_institucional = ?");
$stmt->execute([$correo]);
$personal = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$personal) {
    echo json_encode(['success' => false, 'message' => 'El correo ingresado no pertenece al personal autorizado']);
    exit;
}

if ($personal['estado'] !== 'Activo') {
    echo json_encode(['success' => false, 'message' => 'El usuario no se encuentra activo en el sistema']);
    exit;
}

// Generar código numérico aleatorio (entre 1 y 999)
$codigo = random_int(1, 999);

// Invalidar códigos anteriores no verificados para este correo
$stmt = $pdo->prepare("UPDATE codigos_verificacion SET estado = 'Expirado' WHERE correo = ? AND estado = 'Pendiente'");
$stmt->execute([$correo]);

// Calcular fecha de expiración (10 minutos)
$fechaGeneracion = date('Y-m-d H:i:s');
$fechaExpiracion = date('Y-m-d H:i:s', strtotime('+10 minutes'));

// Guardar nuevo código en la base de datos
$stmt = $pdo->prepare("INSERT INTO codigos_verificacion (correo, codigo, estado, fecha_generacion, fecha_expiracion) VALUES (?, ?, 'Pendiente', ?, ?)");
$stmt->execute([$correo, $codigo, $fechaGeneracion, $fechaExpiracion]);

// Enviar correo con el código
require_once '../lib/Mailer.php';
$emailConfig = require '../config/email.php';
$mailer = new Mailer($emailConfig);

$asunto = "=?UTF-8?B?" . base64_encode("Código de verificación - Sistema de Préstamos UTCH") . "?=";
$mensaje = "Hola,\n\n";
$mensaje .= "Has iniciado sesión en el Sistema de Préstamos Bibliográficos de la UTCH.\n\n";
$mensaje .= "Tu código de verificación es:\n\n";
$mensaje .= "        $codigo\n\n";
$mensaje .= "Selecciona este número en la pantalla de verificación para ingresar.\n\n";
$mensaje .= "Este código expirará en 10 minutos.\n\n";
$mensaje .= "Si no solicitaste este acceso, ignora este mensaje.\n\n";
$mensaje .= "Universidad Tecnológica del Chocó\n";
$mensaje .= "Biblioteca \"Miguel A. Caicedo Mena\"";

$enviado = $mailer->send($correo, $asunto, $mensaje);

if (!$enviado) {
    error_log("[Verificacion] No se pudo enviar el correo a: $correo — " . $mailer->getLastError());
    echo json_encode([
        'success' => false,
        'message' => 'No fue posible enviar el código de verificación al correo institucional. Verifique la configuración SMTP o intente más tarde.',
        'error' => $mailer->getLastError()
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Código enviado al correo institucional',
    'correo' => $correo
]);
