<?php
require "../conexion.php";
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"Datos inválidos"]);
    exit;
}

$id = intval($data['id'] ?? 0);
$cedula = trim($data['cedula'] ?? '');
$nombre = trim($data['nombre'] ?? '');
$tipoIdentificacion = trim($data['tipoIdentificacion'] ?? '');
$sexo = trim($data['sexo'] ?? '');
$tipo = trim($data['tipo'] ?? '');
$telefono = trim($data['telefono'] ?? '');
$correo = trim($data['correo'] ?? '');

if (!$id || !$nombre || !$tipoIdentificacion || !$cedula || !$sexo || !$tipo || !$telefono || !$correo) {
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"Complete todos los campos obligatorios"]);
    exit;
}

if (!preg_match('/^[0-9]{6,15}$/', $cedula)) {
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"La cédula debe contener solo números "]);
    exit;
}

if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"Correo electrónico inválido"]);
    exit;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE cedula = ? AND id <> ?");
$stmt->execute([$cedula, $id]);
if ($stmt->fetchColumn() > 0) {
    http_response_code(409);
    echo json_encode(["success"=>false, "message"=>"Ya existe un usuario con esa cédula"]);
    exit;
}

if ($correo !== '') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE correo = ? AND id <> ?");
    $stmt->execute([$correo, $id]);
    if ($stmt->fetchColumn() > 0) {
        http_response_code(409);
        echo json_encode(["success"=>false, "message"=>"Ya existe un usuario con ese correo"]);
        exit;
    }
}

try {
    $sql = "
    UPDATE usuarios SET
    nombre=?, tipo_identificacion=?, cedula=?, sexo=?, tipo=?,
    telefono=?, correo=?, carrera=?, semestre=?, cargo=?
    WHERE id=?
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $nombre,
        $tipoIdentificacion,
        $cedula,
        $sexo,
        $tipo,
        $telefono,
        $correo,
        $data['carrera'] ?? null,
        $data['semestre'] ?? null,
        $data['cargo'] ?? null,
        $id
    ]);

    echo json_encode(["success"=>true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success"=>false, "message"=>"Error del servidor al actualizar usuario"]);
}

