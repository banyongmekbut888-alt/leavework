<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// ตรวจสอบสิทธิ์ Admin
if ($_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

// ประมวลผลการกระทำ
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        // Reset single leave balance
        if ($_POST['action'] == 'reset_balance') {
            $user_id = (int)$_POST['user_id'];
            if ($user_id) {
                $result = resetLeaveBalance($user_id, $conn);
                $message = $result['message'];
                // create audit table if not exists and insert audit row
                $create_audit_sql = "CREATE TABLE IF NOT EXISTS leave_balance_resets (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT NOT NULL,
                    admin_id INT DEFAULT NULL,
                    action VARCHAR(50) DEFAULT 'reset',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
                $conn->query($create_audit_sql);
                $admin_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                $ins = $conn->prepare("INSERT INTO leave_balance_resets (user_id, admin_id, action) VALUES (?, ?, 'reset_balance')");
                $ins->bind_param("ii", $user_id, $admin_id);
                $ins->execute();
            } else {
                $message = 'ไม่พบรหัสพนักงาน';
            }
        }

        // Reset all leave balances
        if ($_POST['action'] == 'reset_all') {
            $result = resetAllLeaveBalances($conn);
            $message = $result['message'];
            // create audit table if not exists and insert audit rows for all employees
            $create_audit_sql = "CREATE TABLE IF NOT EXISTS leave_balance_resets (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                admin_id INT DEFAULT NULL,
                action VARCHAR(50) DEFAULT 'reset',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $conn->query($create_audit_sql);
            $admin_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
            // insert one row per employee to record reset_all
            $ins_all = $conn->prepare("INSERT INTO leave_balance_resets (user_id, admin_id, action) SELECT id, ?, 'reset_all' FROM users WHERE role = 'employee'");
            $ins_all->bind_param("i", $admin_id);
            $ins_all->execute();
        }

        if ($_POST['action'] == 'approve') {
            $leave_id = (int)$_POST['leave_id'];
            $comments = trim($_POST['comments']);
            $result = approveLeave($leave_id, $_SESSION['user_id'], $comments, $conn);
            $message = $result['message'];
        } elseif ($_POST['action'] == 'reject') {
            $leave_id = (int)$_POST['leave_id'];
            $comments = trim($_POST['comments']);
            $result = rejectLeave($leave_id, $_SESSION['user_id'], $comments, $conn);
            $message = $result['message'];
        } elseif ($_POST['action'] == 'create') {
            $user_id = (int)$_POST['user_id'];
            $leave_type = trim($_POST['leave_type']);
            $start_date = trim($_POST['start_date']);
            $end_date = trim($_POST['end_date']);
            $reason = trim($_POST['reason']);
            
            if ($user_id && $leave_type && $start_date && $end_date && $reason) {
                $result = submitLeaveRequest($user_id, $leave_type, $start_date, $end_date, $reason, $conn);
                $message = $result['message'];
            } else {
                $message = 'กรุณากรอกข้อมูลให้ครบถ้วน';
            }
        } elseif ($_POST['action'] == 'edit') {
            $leave_id = (int)$_POST['leave_id'];
            $start_date = trim($_POST['start_date']);
            $end_date = trim($_POST['end_date']);
            $reason = trim($_POST['reason']);
            
            if ($leave_id && $start_date && $end_date && $reason) {
                $sql = "UPDATE leave_requests SET start_date = ?, end_date = ?, reason = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssi", $start_date, $end_date, $reason, $leave_id);
                if ($stmt->execute()) {
                    $message = 'แก้ไขคำขอหยุดงานเรียบร้อย';
                } else {
                    $message = 'เกิดข้อผิดพลาด: ' . $conn->error;
                }
            } else {
                $message = 'กรุณากรอกข้อมูลให้ครบถ้วน';
            }
        } elseif ($_POST['action'] == 'delete') {
            $leave_id = (int)$_POST['leave_id'];
            
            if ($leave_id) {
                $sql = "DELETE FROM leave_requests WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $leave_id);
                if ($stmt->execute()) {
                    $message = 'ลบคำขอหยุดงานเรียบร้อย';
                } else {
                    $message = 'เกิดข้อผิดพลาด: ' . $conn->error;
                }
            }
        }
    }

    // หลังจากประมวลผล POST ให้เก็บข้อความไว้ใน session แล้วเปลี่ยนเส้นทาง (PRG) เพื่อรีเฟรชข้อมูลและป้องกัน resubmit
    if (!headers_sent()) {
        $_SESSION['flash_message'] = isset($message) ? $message : '';
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
}

// นำข้อความจากการกระทำก่อนหน้า (ถ้ามี) มาใช้แล้วลบออกจาก session
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// ดึงข้อมูลคำขอหยุดงานทั้งหมด
$leave_requests = getAllLeaveRequests($conn);

// ดึงรายการพนักงานเพื่อแสดงและให้ปุ่มรีเซ็ต
$employees = getAllEmployees($conn);

// คำนวณสถิติ
$pending_sql = "SELECT COUNT(*) as count FROM leave_requests WHERE status = 'pending'";
$pending_result = $conn->query($pending_sql);
$pending_count = $pending_result->fetch_assoc()['count'];

$approved_sql = "SELECT COUNT(*) as count FROM leave_requests WHERE status = 'approved'";
$approved_result = $conn->query($approved_sql);
$approved_count = $approved_result->fetch_assoc()['count'];

$employees_sql = "SELECT COUNT(*) as count FROM users WHERE role = 'employee'";
$employees_result = $conn->query($employees_sql);
$employees_count = $employees_result->fetch_assoc()['count'];

// สถิติแยกตามประเภท
$type_stats = getLeaveTypeStats($conn);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ระบบอนุมัติการหยุดงาน</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Sarabun', sans-serif;
            background: #f5f7fa;
            color: #2d3748;
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Navbar Styles */
        .navbar {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: white;
            padding: 0;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 75px;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .company-logo {
            width: 45px;
            height: 45px;
            background: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .navbar-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 16px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 50px;
            backdrop-filter: blur(10px);
        }

        .user-avatar {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
            border: 2px solid white;
        }

        .user-name {
            font-weight: 600;
            font-size: 15px;
        }

        .logout-btn {
            color: white;
            text-decoration: none;
            padding: 10px 24px;
            background: rgba(239, 68, 68, 0.9);
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 600;
            font-size: 14px;
        }

        .logout-btn:hover {
            background: rgba(220, 38, 38, 1);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        }

        /* Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px;
        }

        /* Page Header */
        .page-header {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            border-left: 5px solid #f59e0b;
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 8px;
        }

        .page-header p {
            color: #64748b;
            font-size: 15px;
        }

        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .alert-success {
            background: #ecfdf5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .alert::before {
            content: "✓";
            font-size: 22px;
            font-weight: 700;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-left: 4px solid #3b82f6;
        }

        .stat-card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            transform: translateY(-4px);
        }

        .stat-card h3 {
            color: #64748b;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }

        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: #1e3a8a;
            line-height: 1;
        }

        .stat-card.type-card {
            border-left-color: #10b981;
        }

        .stat-card.type-card .stat-value {
            font-size: 16px;
            color: #475569;
            margin-top: 8px;
        }

        /* Section Header */
        .section-header {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-header h2 {
            font-size: 22px;
            font-weight: 700;
            color: #1e293b;
        }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            font-family: 'Sarabun', sans-serif;
        }

        .btn-add {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        }

        .btn-approve {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }

        .btn-approve:hover {
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
            transform: translateY(-2px);
        }

        .btn-reject {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }

        .btn-reject:hover {
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
            transform: translateY(-2px);
        }

        .btn-edit {
            background: linear-gradient(135deg, #3b82f6 0%, #1e3a8a 100%);
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }

        .btn-edit:hover {
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
            transform: translateY(-2px);
        }

        .btn-view {
            background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }

        .btn-view:hover {
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
            transform: translateY(-2px);
        }

        .btn-submit {
            background: linear-gradient(135deg, #3b82f6 0%, #1e3a8a 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
        }

        .btn-cancel:hover {
            background: #5a6268;
        }

        /* Table Styles */
        .table-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        thead {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
        }

        th {
            padding: 16px 20px;
            text-align: left;
            font-weight: 700;
            color: white;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        th:first-child {
            border-top-left-radius: 10px;
        }

        th:last-child {
            border-top-right-radius: 10px;
        }

        td {
            padding: 16px 20px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
            color: #475569;
        }

        tbody tr {
            transition: all 0.2s;
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* Status Badges */
        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            display: inline-block;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 0;
            border-radius: 12px;
            width: 90%;
            max-width: 550px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 25px;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        }

        .modal-header h2 {
            color: #1e293b;
            margin: 0;
            font-size: 22px;
            font-weight: 700;
        }

        .close-btn {
            cursor: pointer;
            font-size: 28px;
            color: #94a3b8;
            font-weight: 300;
            line-height: 1;
            transition: all 0.3s;
        }

        .close-btn:hover {
            color: #1e293b;
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 25px;
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 2px solid #e2e8f0;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            background: #f8fafc;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1e293b;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Sarabun', sans-serif;
            font-size: 14px;
            transition: all 0.3s;
            background: #f8fafc;
        }

        .form-control:focus {
            outline: none;
            border-color: #3b82f6;
            background: white;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        select.form-control {
            cursor: pointer;
        }

        /* Info Text */
        .info-text {
            background: #f0f9ff;
            border-left: 4px solid #3b82f6;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .info-text strong {
            color: #1e3a8a;
        }

        .warning-text {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 15px;
            color: #991b1b;
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            .navbar-container {
                padding: 0 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .section-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .action-buttons {
                flex-direction: column;
            }

            .action-buttons .btn {
                width: 100%;
            }

            table {
                font-size: 13px;
            }

            th, td {
                padding: 12px 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">
                <div class="company-logo">🏢</div>
                <div>THU Company Ltd. - Admin Panel</div>
            </div>
            <div class="navbar-user">
                <div class="user-info">
                    <div class="user-avatar"><?php echo mb_substr($_SESSION['name'], 0, 1); ?></div>
                    <div class="user-name">สวัสดี, <?php echo htmlspecialchars($_SESSION['name']); ?></div>
                </div>
                <a href="../logout.php" class="logout-btn">ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>🎯 Admin Dashboard</h1>
            <p>จัดการคำขอลา ตรวจสอบสถิติ และอนุมัติคำขอของพนักงาน</p>
        </div>

        <!-- Alert Message -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <!-- Main Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>📋 คำขอรอตรวจสอบ</h3>
                <div class="stat-value"><?php echo $pending_count; ?></div>
            </div>
            <div class="stat-card">
                <h3>✅ คำขออนุมัติแล้ว</h3>
                <div class="stat-value"><?php echo $approved_count; ?></div>
            </div>
            <div class="stat-card">
                <h3>👥 พนักงานทั้งหมด</h3>
                <div class="stat-value"><?php echo $employees_count; ?></div>
            </div>
        </div>

        <!-- Employees Section -->
        <div class="section-header" style="margin-top:20px;">
            <h2>👥 รายชื่อพนักงาน</h2>
                <div style="color:#64748b; font-size:14px; display:flex; gap:12px; align-items:center;">
                <div>คลิกปุ่ม "เคลียร์วันหยุดทั้งหมด" เพื่อรีเซ็ตยอดวันหยุดของพนักงาน</div>
                <button class="btn btn-reject" style="margin-left:12px;" onclick="openResetAllModal()">เคลียร์ทุกคน</button>
            </div>
        </div>

        <div class="table-card" style="margin-bottom:30px;">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ชื่อ</th>
                            <th>อีเมล</th>
                            <th>วันหยุดรวม</th>
                            <th>วันหยุดที่ใช้แล้ว</th>
                            <th>วันหยุดที่คงเหลือ</th>
                            <th>วันหยุดที่จะรีเซ็ต</th>
                            <th>รีเซ็ตล่าสุด</th>
                            <th>การดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($employees): while ($emp = $employees->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($emp['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($emp['email']); ?></td>
                            <?php
                                // เรียกสรุปสิทธิ์การลาของพนักงานเพื่อคำนวณยอดรวมตามประเภท
                                $empSummary = getUserLeaveSummary(intval($emp['id']), $conn);
                                $paid_types = array('ลาพพักร้อน', 'ลากิจ', 'ลาป่วย');
                                $total_allowed = 0;
                                $has_unlimited = false;
                                $total_used = 0;
                                foreach ($empSummary as $stype => $sdata) {
                                    if (!in_array($stype, $paid_types)) continue; // ข้ามประเภทที่ไม่ใช่กลุ่มนี้
                                    $allowed = $sdata['allowed'] ?? null;
                                    if (is_null($allowed)) {
                                        $has_unlimited = true;
                                    } else {
                                        $total_allowed += (int)$allowed;
                                    }
                                    $total_used += intval($sdata['approved_days'] ?? 0);
                                }

                                if ($has_unlimited) {
                                    $display_total_allowed = '-';
                                    $display_remaining = '-';
                                } else {
                                    $display_total_allowed = $total_allowed;
                                    $display_remaining = max($total_allowed - $total_used, 0);
                                }

                                // คำนวณจำนวนวันทั้งหมดที่จะถูกรีเซ็ต (รวม approved + pending สำหรับประเภทที่มีข้อจำกัด)
                                $will_clear = '-';
                                if (is_array($empSummary)) {
                                    $sumClear = 0;
                                    foreach ($empSummary as $stype => $sdata) {
                                        if (!in_array($stype, $paid_types)) continue;
                                        $sumClear += intval($sdata['approved_days'] ?? 0) + intval($sdata['pending_days'] ?? 0);
                                    }
                                    $will_clear = $sumClear;
                                }
                            ?>
                            <td><?php echo htmlspecialchars($display_total_allowed); ?></td>
                            <td><?php echo htmlspecialchars($total_used); ?></td>
                            <td><?php echo htmlspecialchars($display_remaining); ?></td>
                            <td><?php echo htmlspecialchars($will_clear); ?></td>
                            <td><?php echo !empty($emp['last_reset_at']) ? date('d/m/Y H:i', strtotime($emp['last_reset_at'])) : '-'; ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-reject" onclick="openResetModal(<?php echo intval($emp['id']); ?>, '<?php echo htmlspecialchars($emp['name']); ?>')">เคลียร์วันหยุดทั้งหมด</button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Type Stats -->
        <?php if (!empty($type_stats)): ?>
        <div class="stats-grid">
            <?php foreach ($type_stats as $t => $vals): ?>
            <div class="stat-card type-card">
                <h3>📊 <?php echo htmlspecialchars($t); ?></h3>
                <div class="stat-value">
                    รอดำเนินการ: <?php echo intval($vals['pending']); ?> | อนุมัติ: <?php echo intval($vals['approved']); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Section Header -->
        <div class="section-header">
            <h2>📋 คำขอหยุดงานทั้งหมด</h2>
            <button class="btn btn-add" onclick="openCreateModal()">
                ➕ เพิ่มคำขอใหม่
            </button>
        </div>

        <!-- Leave Requests Table -->
        <div class="table-card">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ชื่อพนักงาน</th>
                            <th>ประเภทการลา</th>
                            <th>วันที่ลา</th>
                            <th>เหตุผล</th>
                            <th>สถานะ</th>
                            <th>วันที่ยื่นคำขอ</th>
                            <th>การจัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($leave = $leave_requests->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($leave['employee_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($leave['leave_type']); ?></td>
                            <td>
                                <?php 
                                echo date('d/m/Y', strtotime($leave['start_date'])) . ' - ' . 
                                     date('d/m/Y', strtotime($leave['end_date']));
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars(mb_substr($leave['reason'], 0, 30)) . '...'; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($leave['status']); ?>">
                                    <?php 
                                    if ($leave['status'] == 'pending') echo 'รอตรวจสอบ';
                                    elseif ($leave['status'] == 'approved') echo 'อนุมัติ';
                                    else echo 'ปฏิเสธ';
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($leave['created_at'])); ?></td>
                            <td>
                                <?php if ($leave['status'] == 'pending'): ?>
                                <div class="action-buttons">
                                    <button class="btn btn-approve" onclick="openApproveModal(<?php echo $leave['id']; ?>, '<?php echo htmlspecialchars($leave['employee_name']); ?>')">อนุมัติ</button>
                                    <button class="btn btn-reject" onclick="openRejectModal(<?php echo $leave['id']; ?>, '<?php echo htmlspecialchars($leave['employee_name']); ?>')">ปฏิเสธ</button>
                                    <button class="btn btn-edit" onclick="openEditModal(<?php echo $leave['id']; ?>, '<?php echo htmlspecialchars($leave['start_date']); ?>', '<?php echo htmlspecialchars($leave['end_date']); ?>', '<?php echo htmlspecialchars(addslashes($leave['reason'])); ?>')">แก้ไข</button>
                                    <button class="btn btn-reject" onclick="openDeleteModal(<?php echo $leave['id']; ?>, '<?php echo htmlspecialchars($leave['employee_name']); ?>')">ลบ</button>
                                </div>
                                <?php else: ?>
                                <button class="btn btn-view" onclick='openViewModal(<?php echo json_encode($leave); ?>)'>รายละเอียด</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Approve Modal -->
    <div id="approveModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>อนุมัติคำขอลา</h2>
                <span class="close-btn" onclick="closeApproveModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="info-text">
                        <strong>ชื่อพนักงาน:</strong> <span id="approveEmployeeName"></span>
                    </div>
                    <div class="form-group">
                        <label for="approveComments">หมายเหตุ (ถ้ามี)</label>
                        <textarea id="approveComments" name="comments" class="form-control" placeholder="ระบุหมายเหตุเพิ่มเติม..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" id="approveLeaveId" name="leave_id">
                    <button type="submit" class="btn btn-submit">ยืนยันอนุมัติ</button>
                    <button type="button" class="btn btn-cancel" onclick="closeApproveModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Modal -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>ปฏิเสธคำขอลา</h2>
                <span class="close-btn" onclick="closeRejectModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="info-text">
                        <strong>ชื่อพนักงาน:</strong> <span id="rejectEmployeeName"></span>
                    </div>
                    <div class="form-group">
                        <label for="rejectComments">เหตุผลการปฏิเสธ *</label>
                        <textarea id="rejectComments" name="comments" class="form-control" required placeholder="กรุณาระบุเหตุผลในการปฏิเสธคำขอ..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" id="rejectLeaveId" name="leave_id">
                    <button type="submit" class="btn btn-reject">ยืนยันปฏิเสธ</button>
                    <button type="button" class="btn btn-cancel" onclick="closeRejectModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Modal -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>เพิ่มคำขอลาใหม่</h2>
                <span class="close-btn" onclick="closeCreateModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="createUserId">เลือกพนักงาน *</label>
                        <select id="createUserId" name="user_id" class="form-control" required>
                            <option value="">-- เลือกพนักงาน --</option>
                            <?php
                            $emp_sql = "SELECT id, name FROM users WHERE role = 'employee' ORDER BY name";
                            $emp_res = $conn->query($emp_sql);
                            if ($emp_res) {
                                while ($emp = $emp_res->fetch_assoc()) {
                                    echo '<option value="' . htmlspecialchars($emp['id']) . '">' . htmlspecialchars($emp['name']) . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="createLeaveType">ประเภทการลา *</label>
                        <select id="createLeaveType" name="leave_type" class="form-control" required>
                            <option value="">-- เลือกประเภท --</option>
                            <option value="ลาป่วย">ลาป่วย</option>
                            <option value="ลาพักร้อน">ลาพักร้อน</option>
                            <option value="ลากิจ">ลากิจ</option>
                            <option value="ลาไม่รับค่าจ้าง">ลาไม่รับค่าจ้าง</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="createStartDate">วันที่เริ่มต้น *</label>
                        <input type="date" id="createStartDate" name="start_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="createEndDate">วันที่สิ้นสุด *</label>
                        <input type="date" id="createEndDate" name="end_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="createReason">เหตุผล *</label>
                        <textarea id="createReason" name="reason" class="form-control" required placeholder="ระบุเหตุผลในการลา..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="create">
                    <button type="submit" class="btn btn-submit">เพิ่มคำขอ</button>
                    <button type="button" class="btn btn-cancel" onclick="closeCreateModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>แก้ไขคำขอลา</h2>
                <span class="close-btn" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="editStartDate">วันที่เริ่มต้น *</label>
                        <input type="date" id="editStartDate" name="start_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="editEndDate">วันที่สิ้นสุด *</label>
                        <input type="date" id="editEndDate" name="end_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="editReason">เหตุผล *</label>
                        <textarea id="editReason" name="reason" class="form-control" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" id="editLeaveId" name="leave_id">
                    <button type="submit" class="btn btn-submit">บันทึกการแก้ไข</button>
                    <button type="button" class="btn btn-cancel" onclick="closeEditModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>ยืนยันการลบ</h2>
                <span class="close-btn" onclick="closeDeleteModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="warning-text">
                        ⚠️ คุณแน่ใจหรือไม่ว่าต้องการลบคำขอนี้?
                    </div>
                    <p style="color: #64748b; margin-top: 10px;">การดำเนินการนี้ไม่สามารถย้อนกลับได้</p>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" id="deleteLeaveId" name="leave_id">
                    <button type="submit" class="btn btn-reject">ยืนยันลบ</button>
                    <button type="button" class="btn btn-cancel" onclick="closeDeleteModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Balance Modal -->
    <div id="resetModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>ยืนยันการเคลียร์วันหยุดทั้งหมด</h2>
                <span class="close-btn" onclick="closeResetModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="warning-text">
                        ⚠️ การดำเนินการนี้จะรีเซ็ตยอดวันหยุดทั้งหมดของพนักงานให้เป็นค่าเริ่มต้น
                    </div>
                    <p id="resetConfirmText" style="color:#64748b;"></p>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="reset_balance">
                    <input type="hidden" id="resetUserId" name="user_id">
                    <button type="submit" class="btn btn-reject">ยืนยันเคลียร์</button>
                    <button type="button" class="btn btn-cancel" onclick="closeResetModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset All Modal -->
    <div id="resetAllModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>ยืนยันการเคลียร์วันหยุดทั้งหมดของพนักงานทุกคน</h2>
                <span class="close-btn" onclick="closeResetAllModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="warning-text">
                        ⚠️ การดำเนินการนี้จะรีเซ็ตยอดวันหยุดทั้งหมดของพนักงานทุกคนเป็นค่าเริ่มต้น
                    </div>
                    <p style="color:#64748b;">การดำเนินการนี้ไม่สามารถยกเลิกได้ — ต้องการดำเนินการต่อหรือไม่?</p>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="reset_all">
                    <button type="submit" class="btn btn-reject">ยืนยันเคลียร์ทุกคน</button>
                    <button type="button" class="btn btn-cancel" onclick="closeResetAllModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>รายละเอียดคำขอลา</h2>
                <span class="close-btn" onclick="closeViewModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div class="info-text">
                    <strong>ชื่อพนักงาน:</strong> <span id="viewEmployeeName"></span>
                </div>
                <div class="form-group">
                    <label>ประเภทการลา</label>
                    <div id="viewLeaveType" style="padding:8px 12px; background:#f8fafc; border-radius:6px;"></div>
                </div>
                <div class="form-group">
                    <label>วันที่ลา</label>
                    <div id="viewLeaveDates" style="padding:8px 12px; background:#f8fafc; border-radius:6px;"></div>
                </div>
                <div class="form-group">
                    <label>เหตุผล</label>
                    <div id="viewReason" style="padding:8px 12px; background:#f8fafc; border-radius:6px; white-space:pre-wrap;"></div>
                </div>
                <div class="form-group">
                    <label>สถานะ</label>
                    <div id="viewStatus" style="padding:8px 12px; background:#f8fafc; border-radius:6px;"></div>
                </div>
                <div class="form-group">
                    <label>วันที่ยื่นคำขอ</label>
                    <div id="viewCreatedAt" style="padding:8px 12px; background:#f8fafc; border-radius:6px;"></div>
                </div>
                <div class="form-group">
                    <label>ผู้ดำเนินการ/หมายเหตุ</label>
                    <div id="viewApproverAndComments" style="padding:8px 12px; background:#f8fafc; border-radius:6px; white-space:pre-wrap;"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" onclick="closeViewModal()">ปิด</button>
            </div>
        </div>
    </div>

    <script>
        function openApproveModal(leaveId, employeeName) {
            document.getElementById('approveLeaveId').value = leaveId;
            document.getElementById('approveEmployeeName').textContent = employeeName;
            document.getElementById('approveModal').classList.add('show');
        }

        function closeApproveModal() {
            document.getElementById('approveModal').classList.remove('show');
        }

        function openRejectModal(leaveId, employeeName) {
            document.getElementById('rejectLeaveId').value = leaveId;
            document.getElementById('rejectEmployeeName').textContent = employeeName;
            document.getElementById('rejectModal').classList.add('show');
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').classList.remove('show');
        }

        function openCreateModal() {
            document.getElementById('createModal').classList.add('show');
        }

        function closeCreateModal() {
            document.getElementById('createModal').classList.remove('show');
        }

        function openEditModal(leaveId, startDate, endDate, reason) {
            document.getElementById('editLeaveId').value = leaveId;
            document.getElementById('editStartDate').value = startDate;
            document.getElementById('editEndDate').value = endDate;
            document.getElementById('editReason').value = reason;
            document.getElementById('editModal').classList.add('show');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('show');
        }

        function openDeleteModal(leaveId, employeeName) {
            document.getElementById('deleteLeaveId').value = leaveId;
            document.getElementById('deleteModal').classList.add('show');
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('show');
        }

        function openResetModal(userId, employeeName) {
            document.getElementById('resetUserId').value = userId;
            document.getElementById('resetConfirmText').textContent = 'คุณต้องการรีเซ็ตวันพักร้อนของ ' + employeeName + ' ใช่หรือไม่?';
            document.getElementById('resetModal').classList.add('show');
        }

        function closeResetModal() {
            document.getElementById('resetModal').classList.remove('show');
        }

        function openResetAllModal() {
            document.getElementById('resetAllModal').classList.add('show');
        }

        function closeResetAllModal() {
            document.getElementById('resetAllModal').classList.remove('show');
        }

        function openViewModal(leave) {
            // leave is passed as a JS object (from json_encode of PHP $leave)
            document.getElementById('viewEmployeeName').textContent = leave.employee_name || '';
            document.getElementById('viewLeaveType').textContent = leave.leave_type || '';
            var start = leave.start_date ? (new Date(leave.start_date)).toLocaleDateString('th-TH') : '';
            var end = leave.end_date ? (new Date(leave.end_date)).toLocaleDateString('th-TH') : '';
            document.getElementById('viewLeaveDates').textContent = start + (start && end ? ' - ' + end : '');
            document.getElementById('viewReason').textContent = leave.reason || '';
            document.getElementById('viewStatus').textContent = leave.status || '';
            document.getElementById('viewCreatedAt').textContent = leave.created_at ? (new Date(leave.created_at)).toLocaleString('th-TH') : '';
            var approver = leave.approved_by_name ? leave.approved_by_name : '-';
            var comments = leave.comments ? ('หมายเหตุ: ' + leave.comments) : '';
            document.getElementById('viewApproverAndComments').textContent = approver + (comments ? '\n' + comments : '');
            document.getElementById('viewModal').classList.add('show');
        }

        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('show');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = ['approveModal', 'rejectModal', 'createModal', 'editModal', 'deleteModal', 'viewModal', 'resetModal', 'resetAllModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target == modal) {
                    modal.classList.remove('show');
                }
            });
        }
    </script>
</body>
</html>