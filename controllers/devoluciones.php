<?php
header('Content-Type: application/json');
require 'conexion.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    try {
        $data = json_decode(file_get_contents("php://input"), true);

        if (empty($data['prestamo_id'])) {
            echo json_encode(['error' => 'ID de préstamo requerido']);
            exit;
        }

        // Verificar que el préstamo esté activo
        $checkStmt = $pdo->prepare("SELECT estado FROM prestamos WHERE id = ?");
        $checkStmt->execute([$data['prestamo_id']]);
        $estado = $checkStmt->fetchColumn();
        if ($estado !== 'Activo') {
            echo json_encode(['error' => 'El préstamo no está activo o ya fue devuelto']);
            exit;
        }

        // ✅ Solo los campos que existen en la tabla devoluciones actual
        $sql = "INSERT INTO devoluciones (
            prestamo_id, fecha_devolucion_real, hora_devolucion,
            dias_atraso, recibido_por, tiempo_uso
        ) VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $data['prestamo_id'],
            $data['fecha_devolucion_real'],
            $data['hora_devolucion'],
            $data['dias_atraso'] ?? 0,
            $data['recibido_por'],
            $data['tiempo_uso'] ?? null
        ]);

        if (!$result) {
            echo json_encode(['error' => 'No se puede realizar devolución']);
            exit;
        }

        // Actualizar estado del préstamo
        $updatePrestamo = $pdo->prepare("UPDATE prestamos SET estado = 'Devuelto' WHERE id = ?");
        $updatePrestamo->execute([$data['prestamo_id']]);

        // Obtener material_id del préstamo e incrementar ejemplares
        $getMaterial = $pdo->prepare("SELECT material_id FROM prestamos WHERE id = ?");
        $getMaterial->execute([$data['prestamo_id']]);
        $material_id = $getMaterial->fetchColumn();

        if ($material_id) {
            $updateMaterial = $pdo->prepare("UPDATE materiales SET ejemplares = ejemplares + 1 WHERE id = ?");
            $updateMaterial->execute([$material_id]);
        }

        echo json_encode(['success' => true]);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}

if ($method === 'GET') {
    // JOIN con prestamos y usuarios para traer los datos completos
    $stmt = $pdo->query("
        SELECT 
            d.id,
            d.prestamo_id,
            d.fecha_devolucion_real,
            d.hora_devolucion,
            d.dias_atraso,
            d.recibido_por,
            d.tiempo_uso,
            d.fecha_creacion,
            p.tipo_prestamo,
            p.fecha_prestamo,
            p.hora_prestamo,
            u.cedula AS usuario_cedula,
            u.nombre AS usuario,
            m.titulo AS material
        FROM devoluciones d
        JOIN prestamos p ON d.prestamo_id = p.id
        JOIN usuarios u ON p.usuario_id = u.id
        JOIN materiales m ON p.material_id = m.id
        ORDER BY d.id DESC
    ");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}