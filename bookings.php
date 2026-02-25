<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Invalid request payload."]);
        exit;
    }

    $userId = (int)($data['user_id'] ?? 0);
    $roomType = trim((string)($data['roomType'] ?? ''));
    $checkIn = trim((string)($data['checkIn'] ?? ''));
    $checkOut = trim((string)($data['checkOut'] ?? ''));
    $guests = trim((string)($data['guests'] ?? ''));
    $totalPrice = (float)($data['totalPrice'] ?? 0);

    if ($userId <= 0 || $roomType === '' || $checkIn === '' || $checkOut === '' || $guests === '' || $totalPrice <= 0) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Missing or invalid booking details."]);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO bookings (user_id, room_type, check_in, check_out, guests, total_price) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssd", $userId, $roomType, $checkIn, $checkOut, $guests, $totalPrice);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "booking_id" => $conn->insert_id]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Unable to save booking."]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['admin']) && $_GET['admin'] === 'true') {
        $result = $conn->query("SELECT * FROM bookings ORDER BY created_at DESC");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    if (isset($_GET['user_id'])) {
        $userId = (int)$_GET['user_id'];
        if ($userId <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Invalid user id."]);
            exit;
        }

        $stmt = $conn->prepare("SELECT * FROM bookings WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing query parameters."]);
    exit;
}

http_response_code(405);
echo json_encode(["status" => "error", "message" => "Method not allowed."]);
?>
