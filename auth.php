<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data) || empty($data['action'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid request payload."]);
    exit;
}

$action = $data['action'];

if ($action === 'signup') {
    $name = trim((string)($data['name'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $password = (string)($data['password'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Name, email, and password are required."]);
        exit;
    }

    $pass = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $pass);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "user" => ["id" => $conn->insert_id, "name" => $name]]);
    } else {
        http_response_code(409);
        echo json_encode(["status" => "error", "message" => "Account already exists."]);
    }
    exit;
}

if ($action === 'login') {
    $email = trim((string)($data['email'] ?? ''));
    $password = (string)($data['password'] ?? '');

    if ($email === '' || $password === '') {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Email and password are required."]);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        echo json_encode(["status" => "success", "user" => ["id" => $user['id'], "name" => $user['name']]]);
    } else {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Invalid email or password."]);
    }
    exit;
}

http_response_code(400);
echo json_encode(["status" => "error", "message" => "Unsupported action."]);
?>
