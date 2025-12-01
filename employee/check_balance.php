<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// ตรวจสอบสิทธิ์
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'employee') {
    echo json_encode(array('success' => false, 'message' => 'Unauthorized'));
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$sql = "SELECT updated_at FROM leave_balances WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    echo json_encode(array('success' => true, 'updated_at' => $row['updated_at']));
} else {
    // If no row, return null updated_at (could be created later)
    echo json_encode(array('success' => true, 'updated_at' => null));
}

exit;
?>