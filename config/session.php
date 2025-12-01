<?php
// เริ่ม Session
session_start();

// ตรวจสอบว่าผู้ใช้ logged in หรือไม่
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . dirname(dirname(__FILE__)) . '/login.php');
    exit;
}

// ตรวจสอบว่า session หมดอายุหรือไม่ (30 นาที)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 30 * 60)) {
    session_destroy();
    header('Location: ' . dirname(dirname(__FILE__)) . '/login.php?msg=Session expired');
    exit;
}

$_SESSION['last_activity'] = time();
?>
