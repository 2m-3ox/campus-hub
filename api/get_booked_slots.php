<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([]);
    exit();
}

$room_id = (int) ($_GET['room_id'] ?? 0);
$date    = $_GET['date'] ?? '';

if ($room_id <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode([]);
    exit();
}

echo json_encode(db_all($conn,
    "SELECT start_time, end_time FROM bookings WHERE room_id = ? AND date = ? AND status = 'approved'",
    'is', $room_id, $date));
