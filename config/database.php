<?php
// ตั้งค่าการเชื่อมต่อฐานข้อมูล (แก้ค่าให้ตรงกับข้อมูลจากโฮสต์ เช่น InfinityFree)
// ตัวอย่างค่าจาก InfinityFree (อย่าวางรหัสผ่านจริงในที่สาธารณะ)
define('DB_SERVER', 'sql207.infinityfree.com');
define('DB_USER', 'if0_40567056');
define('DB_PASSWORD', 'o4DLxxU2mYBoNg4'); // แทนที่ด้วยรหัสผ่านจริงก่อนใช้งาน
define('DB_NAME', 'if0_40567056_leavework'); // แทนที่ XXX ด้วยชื่อฐานข้อมูลจริงที่คุณสร้าง

// สร้างการเชื่อมต่อ
$conn = new mysqli(DB_SERVER, DB_USER, DB_PASSWORD, DB_NAME);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ตั้งค่า charset
$conn->set_charset("utf8mb4");

?>
