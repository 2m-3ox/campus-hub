<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['available' => false, 'message' => 'Please log in']);
    exit();
}

$room_id    = (int) ($_GET['room_id'] ?? 0);
$date       = $_GET['date'] ?? '';
$start_time = $_GET['start_time'] ?? '';
$end_time   = $_GET['end_time'] ?? '';

$valid = $room_id > 0
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
    && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $start_time)
    && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $end_time);

if (!$valid) {
    echo json_encode(['available' => false, 'message' => 'Missing or invalid parameters']);
    exit();
}

$clash = db_one($conn,
    "SELECT id FROM bookings WHERE room_id = ? AND date = ? AND status = 'approved' AND start_time < ? AND end_time > ? LIMIT 1",
    'isss', $room_id, $date, $end_time, $start_time);

echo json_encode($clash
    ? ['available' => false, 'message' => 'Room already booked for this time slot']
    : ['available' => true, 'message' => 'Room is available']);
