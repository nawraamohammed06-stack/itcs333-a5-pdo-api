<?php
declare(strict_types=1);



header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;
$input = json_decode(file_get_contents('php://input'), true);

function validateProduct($input): array
{
    $errors = [];

    if (!is_array($input)) {
        return ['body' => 'Invalid JSON body'];
    }

    $name = isset($input['name']) && is_string($input['name']) ? trim($input['name']) : '';
    if ($name === '' || strlen($name) > 100) {
        $errors['name'] = 'Name is required and must be 1-100 characters';
    }

    if (!isset($input['price']) || !is_numeric($input['price']) || (float)$input['price'] < 0) {
        $errors['price'] = 'Price is required and must be a number >= 0';
    }

    if (isset($input['stock']) && $input['stock'] !== null && $input['stock'] !== '') {
        if (filter_var($input['stock'], FILTER_VALIDATE_INT) === false || (int)$input['stock'] < 0) {
            $errors['stock'] = 'Stock must be an integer >= 0';
        }
    }

    return $errors;
}

try {
    switch ($method) {
        case 'GET':
            if ($id !== null) {
                $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ?");
                $stmt->execute([$id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    http_response_code(404);
                    echo json_encode(['error' => 'not found']);
                    break;
                }

                http_response_code(200);
                echo json_encode($row);
            } else {
                $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products ORDER BY id ASC");
                $stmt->execute();
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                http_response_code(200);
                echo json_encode($rows);
            }
            break;

        case 'POST':
            $errors = validateProduct($input);
            if (!empty($errors)) {
                http_response_code(422);
                echo json_encode(['error' => 'validation', 'fields' => $errors]);
                break;
            }

            $name = trim($input['name']);
            $price = (float)$input['price'];
            $stock = isset($input['stock']) && $input['stock'] !== '' ? (int)$input['stock'] : 0;

            $stmt = $pdo->prepare("INSERT INTO products (name, price, stock) VALUES (?, ?, ?)");
            $stmt->execute([$name, $price, $stock]);

            $newId = (int)$pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ?");
            $stmt->execute([$newId]);
            $created = $stmt->fetch(PDO::FETCH_ASSOC);

            http_response_code(201);
            echo json_encode($created);
            break;

        case 'PUT':
            if ($id === null) {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
                break;
            }

            $check = $pdo->prepare("SELECT id FROM products WHERE id = ?");
            $check->execute([$id]);
            if (!$check->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
                break;
            }

            $errors = validateProduct($input);
            if (!empty($errors)) {
                http_response_code(422);
                echo json_encode(['error' => 'validation', 'fields' => $errors]);
                break;
            }

            $name = trim($input['name']);
            $price = (float)$input['price'];
            $stock = isset($input['stock']) && $input['stock'] !== '' ? (int)$input['stock'] : 0;

            $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?");
            $stmt->execute([$name, $price, $stock, $id]);

            $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $updated = $stmt->fetch(PDO::FETCH_ASSOC);

            http_response_code(200);
            echo json_encode($updated);
            break;

        case 'DELETE':
            if ($id === null) {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
                break;
            }

            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
                break;
            }

            http_response_code(200);
            echo json_encode(['deleted' => true]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'method not allowed']);
            break;
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}