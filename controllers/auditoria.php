<?php
header('Content-Type: application/json; charset=utf-8');
require 'conexion.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    $usuario_nombre = trim($data['usuario_nombre'] ?? '');
    $tipo_usuario = trim($data['tipo_usuario'] ?? '');
    $accion = trim($data['accion'] ?? '');
    $detalle = trim($data['detalle'] ?? '');

    if (empty($usuario_nombre) || empty($accion)) {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        exit;
    }

    $fecha = date('Y-m-d');
    $hora = date('H:i:s');

    $stmt = $pdo->prepare("INSERT INTO auditoria (usuario_nombre, tipo_usuario, accion, detalle, fecha, hora) VALUES (?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([$usuario_nombre, $tipo_usuario, $accion, $detalle, $fecha, $hora]);

    echo json_encode(['success' => $result]);
    exit;
}

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM auditoria ORDER BY id DESC LIMIT 100");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}
