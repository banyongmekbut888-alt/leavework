<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// ตรวจสอบสิทธิ์ Employee
if ($_SESSION['role'] != 'employee') {
    header('Location: ../login.php');
    exit;
}

$message = '';

// ประมวลผลการยื่นคำขอ
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'submit_leave') {
    $leave_type = trim($_POST['leave_type']);
    $start_date = trim($_POST['start_date']);
    $end_date = trim($_POST['end_date']);
    $reason = trim($_POST['reason']);
    
    if (empty($leave_type) || empty($start_date) || empty($end_date) || empty($reason)) {
        $message = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } else {
        $result = submitLeaveRequest($_SESSION['user_id'], $leave_type, $start_date, $end_date, $reason, $conn);
        $message = $result['message'];
    }
}

// ดึงข้อมูลการหยุดงานของพนักงาน
$leave_requests = getEmployeeLeaveRequests($_SESSION['user_id'], $conn);

// ดึงข้อมูลยอดวันหยุด
$balance = getLeaveBalance($_SESSION['user_id'], $conn);
$summary = getUserLeaveSummary($_SESSION['user_id'], $conn);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - ระบบอนุมัติการหยุดงาน</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            border-left: 5px solid #3b82f6;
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

        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }

        .alert::before {
            content: "✓";
            font-size: 22px;
            font-weight: 700;
        }

        .alert-error::before {
            content: "⚠";
        }

        /* Grid Layout */
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        @media (max-width: 1024px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }

        /* Card Styles */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            transform: translateY(-4px);
        }

        .card-header {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            padding: 20px 25px;
            border-bottom: 2px solid #e2e8f0;
        }

        .card-header-title {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-body {
            padding: 25px;
        }

        /* Leave Balance */
        .leave-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 2px solid #bae6fd;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(59, 130, 246, 0.15);
        }

        .stat-label {
            font-size: 13px;
            color: #0369a1;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: #1e3a8a;
            line-height: 1;
        }

        /* Leave Type Details */
        .leave-types {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .leave-type-card {
            background: #f8fafc;
            padding: 18px;
            border-radius: 10px;
            border-left: 4px solid #3b82f6;
            transition: all 0.3s;
        }

        .leave-type-card:hover {
            background: #f1f5f9;
            border-left-width: 6px;
        }

        .leave-type-card.unpaid {
            background: #fef3c7;
            border-left-color: #f59e0b;
        }

        .leave-type-title {
            font-size: 15px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 12px;
        }

        .leave-type-detail {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 6px;
        }

        .leave-type-detail strong {
            color: #1e293b;
            font-weight: 700;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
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
            min-height: 120px;
        }

        .form-hint {
            display: block;
            margin-top: 6px;
            font-size: 13px;
            color: #64748b;
            font-style: italic;
        }

        .remaining-info {
            margin-top: 10px;
            padding: 12px;
            background: #ecfdf5;
            border-radius: 6px;
            font-size: 13px;
            color: #065f46;
            font-weight: 600;
            display: none;
        }

        /* Button Styles */
        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s;
            font-family: 'Sarabun', sans-serif;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #1e3a8a 100%);
            color: white;
            width: 100%;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.4);
        }

        .btn-primary:active {
            transform: translateY(-1px);
        }

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
            border-radius: 10px;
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

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }

        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        .empty-state-text {
            font-size: 16px;
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            .navbar-container {
                padding: 0 20px;
            }

            .leave-stats {
                grid-template-columns: 1fr;
            }

            .stat-value {
                font-size: 28px;
            }

            .page-header h1 {
                font-size: 22px;
            }

            table {
                font-size: 13px;
            }

            th, td {
                padding: 12px 10px;
            }
        }

        /* Section Divider */
        .section-divider {
            height: 3px;
            background: linear-gradient(90deg, #3b82f6 0%, transparent 100%);
            margin: 25px 0;
            border-radius: 2px;
        }

        .subsection-title {
            font-size: 16px;
            font-weight: 700;
            color: #1e293b;
            margin: 20px 0 15px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">
                <div class="company-logo">🏢</div>
                <div>THU Company Ltd.</div>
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
            <h1>📊 ระบบจัดการวันลาพนักงาน</h1>
            <p>ติดตามสิทธิ์การลา ยื่นคำขอ และตรวจสอบสถานะการอนุมัติ</p>
        </div>

        <!-- Alert Message -->
        <?php if (!empty($message)): ?>
            <?php if (strpos($message, 'เรียบร้อย') !== false): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php else: ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Main Grid -->
        <div class="grid">
            <!-- Leave Balance Card -->
            <div class="card">
                <div class="card-header">
                    <div class="card-header-title">
                        📈 สรุปสิทธิ์การลาประจำปี
                    </div>
                </div>
                <div class="card-body">
                    <?php
                        // คำนวณยอดรวมจากสรุปสิทธิ์แยกประเภท (ไม่รวม "ลาไม่รับค่าจ้าง")
                        $total_allowed = 0;
                        $total_used = 0;
                        $has_unlimited = false;
                        $unpaid_label = 'ลาไม่รับค่าจ้าง';
                        if (is_array($summary)) {
                            foreach ($summary as $stype => $sdata) {
                                // ข้ามประเภทลาไม่รับค่าจ้างจากการคำนวณรวม
                                if ($stype === $unpaid_label) continue;
                                $allowed_val = $sdata['allowed'] ?? null;
                                if (is_null($allowed_val)) {
                                    $has_unlimited = true;
                                } elseif (is_numeric($allowed_val)) {
                                    $total_allowed += (int)$allowed_val;
                                }
                                $total_used += intval($sdata['approved_days'] ?? 0);
                            }
                        }

                        if ($has_unlimited) {
                            // ถ้ามีประเภทที่ไม่จำกัด ให้แสดงผลเป็นผลรวมของประเภทที่ต้องการ
                            $paid_types = array('ลาป่วย', 'ลาพักร้อน', 'ลากิจ');
                            $sum_paid_allowed = 0;
                            foreach ($paid_types as $pt) {
                                if (isset($summary[$pt]) && is_numeric($summary[$pt]['allowed'])) {
                                    $sum_paid_allowed += (int)$summary[$pt]['allowed'];
                                }
                            }

                            if ($sum_paid_allowed > 0) {
                                $display_total_allowed = $sum_paid_allowed;
                                $display_remaining = max($sum_paid_allowed - $total_used, 0);
                            } else {
                                $display_total_allowed = '-';
                                $display_remaining = '-';
                            }
                        } else {
                            $display_total_allowed = $total_allowed;
                            $display_remaining = max($total_allowed - $total_used, 0);
                        }
                    ?>
                    <div class="leave-stats">
                        <div class="stat-card">
                            <div class="stat-label">วันลาทั้งหมด</div>
                            <div class="stat-value"><?php echo htmlspecialchars($display_total_allowed); ?></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">ใช้ไปแล้ว</div>
                            <div class="stat-value"><?php echo htmlspecialchars($total_used); ?></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">คงเหลือ</div>
                            <div class="stat-value"><?php echo htmlspecialchars($display_remaining); ?></div>
                        </div>
                    </div>

                    <div class="section-divider"></div>

                    <div class="subsection-title">
                        📋 รายละเอียดสิทธิ์แยกตามประเภท
                    </div>

                    <div class="leave-types">
                        <?php
                            // แสดงแยก: แสดงประเภทที่ไม่ใช่ "ลาไม่รับค่าจ้าง" ก่อน
                            $unpaid_label = 'ลาไม่รับค่าจ้าง';
                            foreach ($summary as $type => $data):
                                if ($type === $unpaid_label) continue;
                                $allowed = $data['allowed'] ?? null;
                                $allowed_display = is_null($allowed) ? 'ไม่จำกัด' : $allowed;
                                $used = intval($data['approved_days'] ?? 0);
                                $pending = intval($data['pending_days'] ?? 0);
                                $remaining = is_null($allowed) ? 'ไม่จำกัด' : max($allowed - ($used + $pending), 0);
                        ?>
                        <div class="leave-type-card">
                            <div class="leave-type-title"><?php echo htmlspecialchars($type); ?></div>
                            <div class="leave-type-detail">อนุญาต: <strong><?php echo htmlspecialchars($allowed_display); ?> วัน</strong></div>
                            <div class="leave-type-detail">ใช้แล้ว: <strong><?php echo $used; ?> วัน</strong></div>
                            <div class="leave-type-detail">รอดำเนินการ: <strong><?php echo $pending; ?> วัน</strong></div>
                            <div class="leave-type-detail" style="color: #059669; font-weight: 700;">คงเหลือ: <strong><?php echo htmlspecialchars($remaining); ?> วัน</strong></div>
                        </div>
                        <?php endforeach; ?>

                        <?php
                            // แล้วแสดงข้อมูลสำหรับ "ลาไม่รับค่าจ้าง" แยกต่างหาก
                            $unpaid = $summary[$unpaid_label] ?? null;
                            if ($unpaid):
                                $unpaid_used = intval($unpaid['approved_days'] ?? 0);
                                $unpaid_pending = intval($unpaid['pending_days'] ?? 0);
                        ?>
                        <div class="leave-type-card unpaid">
                            <div class="leave-type-title">ลาไม่รับค่าจ้าง (แยก)</div>
                            <div class="leave-type-detail" style="font-style: italic; color: #92400e;">ไม่ถูกนับรวมในยอดวันลา</div>
                            <div class="leave-type-detail">ใช้แล้ว: <strong><?php echo $unpaid_used; ?> วัน</strong></div>
                            <div class="leave-type-detail">รอดำเนินการ: <strong><?php echo $unpaid_pending; ?> วัน</strong></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Leave Request Form -->
            <div class="card">
                <div class="card-header">
                    <div class="card-header-title">
                        ✍️ ฟอร์มยื่นคำขอลา
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label class="form-label" for="leave_type">ประเภทการลา</label>
                            <select id="leave_type" name="leave_type" class="form-control" required>
                                <option value="">-- กรุณาเลือกประเภทการลา --</option>
                                <option value="ลาป่วย">ลาป่วย (30 วัน)</option>
                                <option value="ลาพักร้อน">ลาพักร้อน (6 วัน)</option>
                                <option value="ลากิจ">ลากิจ (3 วัน)</option>
                                <option value="ลาไม่รับค่าจ้าง">ลาไม่รับค่าจ้าง (ไม่จำกัด)</option>
                            </select>
                            <small class="form-hint">
                                กรุณาเลือกประเภทการลาตามความเหมาะสม
                            </small>
                            <div id="remainingInfo" class="remaining-info"></div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="start_date">วันที่เริ่มต้น</label>
                            <input type="date" id="start_date" name="start_date" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="end_date">วันที่สิ้นสุด</label>
                            <input type="date" id="end_date" name="end_date" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="reason">เหตุผลในการลา</label>
                            <textarea id="reason" name="reason" class="form-control" placeholder="กรุณาระบุเหตุผลในการลาโดยละเอียด..." required></textarea>
                            <small class="form-hint">
                                ควรระบุเหตุผลอย่างชัดเจนเพื่อประกอบการพิจารณา
                            </small>
                        </div>

                        <input type="hidden" name="action" value="submit_leave">
                        <button type="submit" class="btn btn-primary">ส่งคำขอลา</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Leave History Table -->
        <div class="card">
            <div class="card-header">
                <div class="card-header-title">
                    📜 ประวัติการยื่นคำขอลา
                </div>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ประเภทการลา</th>
                                <th>วันที่ลา</th>
                                <th>เหตุผล</th>
                                <th>สถานะ</th>
                                <th>วันที่ยื่นคำขอ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($leave_requests->num_rows > 0): ?>
                                <?php while ($leave = $leave_requests->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($leave['leave_type']); ?></strong></td>
                                    <td>
                                        <?php 
                                        echo date('d/m/Y', strtotime($leave['start_date'])) . ' - ' . 
                                             date('d/m/Y', strtotime($leave['end_date']));
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($leave['reason'], 0, 30)); ?></td>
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
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <div class="empty-state-icon">📭</div>
                                            <div class="empty-state-text">ยังไม่มีคำขอลาในระบบ</div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // ข้อมูลสิทธิ์การลาจาก PHP
        const leaveSummary = <?php echo json_encode($summary); ?>;
        // ค่า timestamp ของการอัปเดต leave_balances เมื่อโหลดหน้า
        const initialBalanceUpdatedAt = <?php echo json_encode($balance ? $balance['updated_at'] : null); ?>;

        // Show remaining days when leave type is selected
        document.getElementById('leave_type').addEventListener('change', function() {
            const infoDiv = document.getElementById('remainingInfo');
            const selectedType = this.value;
            
            if (selectedType && leaveSummary[selectedType]) {
                const data = leaveSummary[selectedType];
                const allowed = data.allowed;
                const used = parseInt(data.approved_days) || 0;
                const pending = parseInt(data.pending_days) || 0;
                
                if (allowed === null) {
                    infoDiv.innerHTML = 'ประเภทนี้สามารถลาได้ <strong>ไม่จำกัด</strong>';
                } else {
                    const remaining = Math.max(allowed - (used + pending), 0);
                    infoDiv.innerHTML = 'วันที่เหลือสำหรับประเภทนี้: <strong>' + remaining + ' วัน</strong>';
                }
                infoDiv.style.display = 'block';
            } else {
                infoDiv.style.display = 'none';
            }
        });

        // Set minimum date to today
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('start_date').setAttribute('min', today);
        document.getElementById('end_date').setAttribute('min', today);

        // Update end date minimum when start date changes
        document.getElementById('start_date').addEventListener('change', function() {
            document.getElementById('end_date').setAttribute('min', this.value);
        });

        // Poll server to detect balance changes and reload the page if changed
        (function pollBalance() {
            const POLL_INTERVAL = 10000; // 10 seconds
            setInterval(() => {
                fetch('check_balance.php', {credentials: 'same-origin'})
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            const serverUpdated = data.updated_at; // may be null
                            if (initialBalanceUpdatedAt !== serverUpdated) {
                                // If changed (including null -> timestamp or timestamp -> null), reload
                                location.reload();
                            }
                        }
                    }).catch(err => {
                        // ignore polling errors silently
                    });
            }, POLL_INTERVAL);
        })();
    </script>
</body>
</html>