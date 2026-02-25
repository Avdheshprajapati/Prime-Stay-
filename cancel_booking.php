<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data) || !isset($data['booking_id'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Booking id is required."]);
    exit;
}

$bookingId = (int)$data['booking_id'];
if ($bookingId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid booking id."]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM bookings WHERE id = ?");
$stmt->bind_param("i", $bookingId);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Unable to cancel booking."]);
}
?>
