<?php
require "../conexion.php";
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"Datos inválidos"]);
    exit;
}

$cedula = trim($data['cedula']);
$correo = trim($data['correo'] ?? '');

if ($cedula === '') {
    http_response_code(400);
    echo json_encode(["success"=>false, "message"=>"La cédula es obligatoria"]);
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

$stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE cedula = ?");
$stmt->execute([$cedula]);
if ($stmt->fetchColumn() > 0) {
    http_response_code(409);
    echo json_encode(["success"=>false, "message"=>"Ya existe un usuario con esa cédula"]);
    exit;
}

if ($correo !== '') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE correo = ?");
    $stmt->execute([$correo]);
    if ($stmt->fetchColumn() > 0) {
        http_response_code(409);
        echo json_encode(["success"=>false, "message"=>"Ya existe un usuario con ese correo"]);
        exit;
    }
}

try {
    // generar código
    $tipo = $data['tipo'];
    $pref = strtoupper(substr($tipo, 0, 3));

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE tipo=?");
    $stmt->execute([$tipo]);
    $numero = $stmt->fetchColumn() + 1;

    $codigo = $pref . str_pad($numero, 3, "0", STR_PAD_LEFT);

    $sql = "
    INSERT INTO usuarios
    (codigo,nombre,tipo_identificacion,cedula,sexo,tipo,telefono,correo,carrera,semestre,cargo)
    VALUES (?,?,?,?,?,?,?,?,?,?,?)
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $codigo,
        $data['nombre'],
        $data['tipoIdentificacion'],
        $cedula,
        $data['sexo'],
        $tipo,
        $data['telefono'],
        $data['correo'],
        $data['carrera'],
        $data['semestre'],
        $data['cargo']
    ]);

    echo json_encode(["success"=>true,"codigo"=>$codigo]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success"=>false, "message"=>"Error del servidor al registrar usuario"]);
}

