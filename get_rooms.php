<?php
header('Content-Type: application/json');
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([]);
    exit();
}

echo json_encode(db_all($conn, "SELECT id, name FROM rooms ORDER BY name"));
