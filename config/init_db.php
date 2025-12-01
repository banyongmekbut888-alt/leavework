<?php
// สคริปต์สร้างฐานข้อมูลและตาราง
$servername = "localhost";
$username = "root";
$password = "";

// สร้างการเชื่อมต่อ
$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// สร้างฐานข้อมูล
$sql = "CREATE DATABASE IF NOT EXISTS leave_management_system";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully<br>";
} else {
    echo "Error creating database: " . $conn->error . "<br>";
}

// เลือกฐานข้อมูล
$conn->select_db("leave_management_system");

// สร้างตาราง Users
$users_table = "CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'employee') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($conn->query($users_table) === TRUE) {
    echo "Users table created successfully<br>";
} else {
    echo "Error creating users table: " . $conn->error . "<br>";
}

// สร้างตาราง Leave Requests
$leave_table = "CREATE TABLE IF NOT EXISTS leave_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    leave_type VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by INT,
    approved_date DATETIME,
    comments TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
)";

if ($conn->query($leave_table) === TRUE) {
    echo "Leave_requests table created successfully<br>";
} else {
    echo "Error creating leave_requests table: " . $conn->error . "<br>";
}

// สร้างตาราง Leave Balances
$balance_table = "CREATE TABLE IF NOT EXISTS leave_balances (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    total_days INT DEFAULT 6,
    used_days INT DEFAULT 0,
    remaining_days INT DEFAULT 6,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($balance_table) === TRUE) {
    echo "Leave_balances table created successfully<br>";
} else {
    echo "Error creating leave_balances table: " . $conn->error . "<br>";
}

// สร้างตาราง audit สำหรับการรีเซ็ตยอดวันหยุด (ถ้ายังไม่มี)
$reset_table = "CREATE TABLE IF NOT EXISTS leave_balance_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    admin_id INT DEFAULT NULL,
    action VARCHAR(50) DEFAULT 'reset',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($reset_table) === TRUE) {
    echo "Leave_balance_resets table ensured<br>";
} else {
    echo "Error creating leave_balance_resets table: " . $conn->error . "<br>";
}

// เพิ่มข้อมูล Admin
$admin_password = password_hash("admin123", PASSWORD_BCRYPT);
$admin_sql = "INSERT IGNORE INTO users (name, email, password, role) VALUES 
('Admin Manager', 'admin@company.com', '$admin_password', 'admin')";

if ($conn->query($admin_sql) === TRUE) {
    echo "Admin user created<br>";
} else {
    echo "Admin user already exists or error: " . $conn->error . "<br>";
}

// เพิ่มข้อมูล Employees
$employee1_password = password_hash("emp123", PASSWORD_BCRYPT);
$employee2_password = password_hash("emp123", PASSWORD_BCRYPT);

$employee1_sql = "INSERT IGNORE INTO users (name, email, password, role) VALUES 
('สมชาย วันชัย', 'somchai@company.com', '$employee1_password', 'employee')";

$employee2_sql = "INSERT IGNORE INTO users (name, email, password, role) VALUES 
('สุรีย์ สยาม', 'suree@company.com', '$employee2_password', 'employee')";

if ($conn->query($employee1_sql) === TRUE) {
    echo "Employee 1 created<br>";
} else {
    echo "Employee 1 already exists or error: " . $conn->error . "<br>";
}

if ($conn->query($employee2_sql) === TRUE) {
    echo "Employee 2 created<br>";
} else {
    echo "Employee 2 already exists or error: " . $conn->error . "<br>";
}

// เพิ่ม Leave Balances สำหรับ Employees
$balance1_sql = "INSERT IGNORE INTO leave_balances (user_id, total_days, used_days, remaining_days) 
VALUES (2, 6, 0, 6)";

$balance2_sql = "INSERT IGNORE INTO leave_balances (user_id, total_days, used_days, remaining_days) 
VALUES (3, 6, 0, 6)";

if ($conn->query($balance1_sql) === TRUE && $conn->query($balance2_sql) === TRUE) {
    echo "Leave balances created<br>";
}

echo "Database initialization completed!<br>";

$conn->close();
?>
