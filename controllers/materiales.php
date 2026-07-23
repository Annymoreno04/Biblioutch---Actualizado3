<?php
require '../models/MaterialModel.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$model = new MaterialModel();

if ($method === 'GET') {
    // Obtener materiales
    echo json_encode($model->getAll());
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if ($method === 'POST') {
    // Crear material
    echo json_encode($model->create($data));
    exit;
}

if ($method === 'PUT') {
    // Editar material
    echo json_encode($model->update($data['id'], $data));
    exit;
}

if ($method === 'DELETE') {
    try {
        $id = $data['id'] ?? null;

        if (!$id) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "error" => "ID no proporcionado"
            ]);
            exit;
        }

        // Preparar y ejecutar DELETE
        $result = $model->delete($id);

        if ($result['success']) {
            echo json_encode($result);
        } else {
            if (strpos($result['error'], 'préstamos registrados') !== false) {
                http_response_code(409);
            } elseif ($result['error'] === 'Material no encontrado') {
                http_response_code(404);
            }
            echo json_encode($result);
        }

    } catch (PDOException $e) {
        if ($e->getCode() === '23000' && strpos($e->getMessage(), '1451') !== false) {
            http_response_code(409);
            echo json_encode([
                "success" => false,
                "error" => "No se puede eliminar el material porque tiene préstamos registrados."
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "error" => $e->getMessage()
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "error" => $e->getMessage()
        ]);
    }

    exit;
}