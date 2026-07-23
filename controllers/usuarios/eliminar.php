<?php
require "../conexion.php";
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    case 'POST':
        try {
            // Obtener el id desde la URL: ?id=1
               $data = json_decode(file_get_contents("php://input"), true);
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
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id=?");
            $stmt->execute([$id]);
         if ($stmt->rowCount() > 0) {
            echo json_encode([
                "success" => true
            ]);
        } else {
            echo json_encode([
                "success" => false,
                "error" => "Usuario no encontrado"
            ]);
        }

            

        } catch (PDOException $e) {
            if ($e->getCode() === '23000' && strpos($e->getMessage(), '1451') !== false) {
                http_response_code(409);
                echo json_encode([
                    "success" => false,
                    "error" => "No se puede eliminar el usuario porque tiene préstamos registrados."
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
    break;
}