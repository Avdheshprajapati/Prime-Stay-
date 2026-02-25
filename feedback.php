<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Invalid request payload."]);
        exit;
    }

    $name = trim((string)($data['name'] ?? ''));
    $rating = (int)($data['rating'] ?? 0);
    $comment = trim((string)($data['comment'] ?? ''));

    if ($name === '' || $rating < 1 || $rating > 5 || $comment === '') {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Name, rating, and comment are required."]);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO feedback (name, rating, comment) VALUES (?, ?, ?)");
    $stmt->bind_param("sis", $name, $rating, $comment);
    
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Feedback received."]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Submission failed."]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $result = $conn->query("SELECT * FROM feedback ORDER BY created_at DESC");
    echo json_encode($result->fetch_all(MYSQLI_ASSOC));
    exit;
}

http_response_code(405);
echo json_encode(["status" => "error", "message" => "Method not allowed."]);
?>
