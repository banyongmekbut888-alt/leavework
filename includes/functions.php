<?php
require_once dirname(__FILE__) . '/../config/database.php';

// กำหนดนโยบายจำนวนวันลาต่อประเภท (ค่าหน่วยเป็นวัน)
// ลาป่วย = 30, ลาพักผ่อน (annual) = 6, ลากิจ = 3, ลาไม่รับค่าจ้าง = ไม่จำกัด (null)
$LEAVE_TYPE_LIMITS = array(
    'ลาป่วย' => 30,
    'ลาพักร้อน' => 6,
    'ลากิจ' => 3,
    'ลาไม่รับค่าจ้าง' => null
);

// กำหนด aliases สำหรับประเภทลาเดิมที่อาจถูกใช้ใน DB ('ลาปกติ' => 'ลาไม่รับค่าจ้าง')
$LEAVE_TYPE_ALIASES = array(
    'ลาปกติ' => 'ลาไม่รับค่าจ้าง'
);

// ฟังก์ชันเข้าสู่ระบบ
function login($email, $password, $conn) {
    $sql = "SELECT id, name, email, password, role FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            return true;
        }
    }
    return false;
}

// ฟังก์ชันยื่นคำขอหยุดงาน
function submitLeaveRequest($user_id, $leave_type, $start_date, $end_date, $reason, $conn) {
    // คำนวณจำนวนวัน
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $days = $start->diff($end)->days + 1;
    
    // ตรวจสอบวันหยุดสุดสัปดาห์
    $count = 0;
    $current = clone $start;
    while ($current <= $end) {
        $day_of_week = $current->format('w');
        if ($day_of_week != 0 && $day_of_week != 6) { // 0 = Sunday, 6 = Saturday
            $count++;
        }
        $current->modify('+1 day');
    }
    $days = $count;
    
    // ตรวจสอบนโยบายจำนวนวันตามประเภท
    global $LEAVE_TYPE_LIMITS;
    $limit = isset($LEAVE_TYPE_LIMITS[$leave_type]) ? $LEAVE_TYPE_LIMITS[$leave_type] : null;

    if ($limit !== null) {
        // คำนวณจำนวนวันที่ผู้ใช้เคยขอ (ทั้ง approved และ pending) สำหรับประเภทนี้
        $sql_existing = "SELECT start_date, end_date FROM leave_requests WHERE user_id = ? AND leave_type = ? AND status IN ('approved','pending')";
        $stmt_existing = $conn->prepare($sql_existing);
        $stmt_existing->bind_param("is", $user_id, $leave_type);
        $stmt_existing->execute();
        $res_existing = $stmt_existing->get_result();

        $existing_days = 0;
        while ($row = $res_existing->fetch_assoc()) {
            $s = new DateTime($row['start_date']);
            $e = new DateTime($row['end_date']);
            $current2 = clone $s;
            while ($current2 <= $e) {
                $dow = $current2->format('w');
                if ($dow != 0 && $dow != 6) {
                    $existing_days++;
                }
                $current2->modify('+1 day');
            }
        }

        if (($existing_days + $days) > $limit) {
            $available = $limit - $existing_days;
            if ($available < 0) $available = 0;
            return array('success' => false, 'message' => "ไม่สามารถยื่นคำขอ: เหลือสิทธิ์สำหรับประเภทนี้ {$available} วัน (รวมคำขอที่รออยู่และที่อนุมัติ)");
        }
    }
    
    // เพิ่มคำขอหยุดงาน
    $sql = "INSERT INTO leave_requests (user_id, leave_type, start_date, end_date, reason) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issss", $user_id, $leave_type, $start_date, $end_date, $reason);
    
    if ($stmt->execute()) {
        return array('success' => true, 'message' => 'ยื่นคำขอหยุดงานเรียบร้อย');
    } else {
        return array('success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $conn->error);
    }
}

// ฟังก์ชันอนุมัติคำขอหยุดงาน
function approveLeave($leave_id, $admin_id, $comments, $conn) {
    // อัปเดตสถานะคำขอ
    $sql = "UPDATE leave_requests SET status = 'approved', approved_by = ?, approved_date = NOW(), comments = ? 
            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isi", $admin_id, $comments, $leave_id);
    
    if ($stmt->execute()) {
        // อัปเดต Leave Balance เฉพาะสำหรับ 'ลาพักผ่อน' (annual)
        $leave_sql2 = "SELECT user_id, start_date, end_date, leave_type FROM leave_requests WHERE id = ?";
        $leave_stmt2 = $conn->prepare($leave_sql2);
        $leave_stmt2->bind_param("i", $leave_id);
        $leave_stmt2->execute();
        $leave_result2 = $leave_stmt2->get_result();
        $leave2 = $leave_result2->fetch_assoc();

        if ($leave2 && $leave2['leave_type'] === 'ลาพักผ่อน') {
            $start = new DateTime($leave2['start_date']);
            $end = new DateTime($leave2['end_date']);
            $count = 0;
            $current = clone $start;
            while ($current <= $end) {
                $day_of_week = $current->format('w');
                if ($day_of_week != 0 && $day_of_week != 6) {
                    $count++;
                }
                $current->modify('+1 day');
            }

            $balance_sql = "UPDATE leave_balances SET used_days = used_days + ?, remaining_days = total_days - (used_days + ?) 
                            WHERE user_id = ?";
            $balance_stmt = $conn->prepare($balance_sql);
            $balance_stmt->bind_param("iii", $count, $count, $leave2['user_id']);
            $balance_stmt->execute();
        }
        
        return array('success' => true, 'message' => 'อนุมัติคำขอหยุดงานเรียบร้อย');
    } else {
        return array('success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $conn->error);
    }
}

// ฟังก์ชันปฏิเสธคำขอหยุดงาน
function rejectLeave($leave_id, $admin_id, $comments, $conn) {
    $sql = "UPDATE leave_requests SET status = 'rejected', approved_by = ?, approved_date = NOW(), comments = ? 
            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isi", $admin_id, $comments, $leave_id);
    
    if ($stmt->execute()) {
        return array('success' => true, 'message' => 'ปฏิเสธคำขอหยุดงานเรียบร้อย');
    } else {
        return array('success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $conn->error);
    }
}

// ฟังก์ชันดึงข้อมูลคำขอหยุดงานของพนักงาน
function getEmployeeLeaveRequests($user_id, $conn) {
    $sql = "SELECT lr.*, u.name as approved_by_name FROM leave_requests lr 
            LEFT JOIN users u ON lr.approved_by = u.id 
            WHERE lr.user_id = ? 
            ORDER BY lr.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result();
}

// ฟังก์ชันดึงข้อมูลคำขอหยุดงานทั้งหมด (สำหรับ Admin)
function getAllLeaveRequests($conn) {
    $sql = "SELECT lr.*, u.name as employee_name, u.email, admin.name as approved_by_name 
            FROM leave_requests lr 
            LEFT JOIN users u ON lr.user_id = u.id 
            LEFT JOIN users admin ON lr.approved_by = admin.id 
            ORDER BY lr.created_at DESC";
    return $conn->query($sql);
}

// ฟังก์ชันดึงข้อมูลยอดวันหยุด
function getLeaveBalance($user_id, $conn) {
    $sql = "SELECT * FROM leave_balances WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

// ฟังก์ชันสรุปการใช้สิทธิ์การลาของผู้ใช้แยกตามประเภท
function getUserLeaveSummary($user_id, $conn) {
    global $LEAVE_TYPE_LIMITS;

    // เตรียมผลลัพธ์เริ่มต้น
    $summary = array();
    foreach ($LEAVE_TYPE_LIMITS as $type => $limit) {
        $summary[$type] = array(
            'allowed' => $limit, // null means unlimited
            'approved_days' => 0,
            'pending_days' => 0
        );
    }

    // หากมีการเก็บยอดวันพักผ่อนในตาราง leave_balances ให้ใช้ค่าจากตรงนั้นสำหรับ 'ลาพักร้อน'
    $annual_sql = "SELECT total_days, used_days, remaining_days FROM leave_balances WHERE user_id = ?";
    $stmt = $conn->prepare($annual_sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $has_annual_balance = false;
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $summary['ลาพักร้อน']['allowed'] = (int)$row['total_days'];
        $summary['ลาพักร้อน']['approved_days'] = (int)$row['used_days'];
        $has_annual_balance = true;
    }

    // ตรวจสอบว่ามีการรีเซ็ตยอดวันก่อนหน้านี้หรือไม่ (ใช้ตาราง leave_balance_resets)
    $last_reset_at = null;
    $checkResetTable = $conn->query("SHOW TABLES LIKE 'leave_balance_resets'");
    if ($checkResetTable && $checkResetTable->num_rows > 0) {
        $sql_last = "SELECT MAX(created_at) as last_reset FROM leave_balance_resets WHERE user_id = ?";
        $stmt_last = $conn->prepare($sql_last);
        $stmt_last->bind_param("i", $user_id);
        $stmt_last->execute();
        $res_last = $stmt_last->get_result();
        if ($res_last && $res_last->num_rows > 0) {
            $rla = $res_last->fetch_assoc();
            if (!empty($rla['last_reset'])) {
                $last_reset_at = $rla['last_reset'];
            }
        }
    }

    // คำนวณจำนวนวัน (วันทำการเท่านั้น) แยกสถานะ approved / pending สำหรับทุกประเภท
    // หากมีการรีเซ็ตก่อนหน้า ให้นับเฉพาะคำขอที่สร้างหลังการรีเซ็ต
    if ($last_reset_at) {
        $sql = "SELECT leave_type, start_date, end_date, status FROM leave_requests WHERE user_id = ? AND created_at > ?";
        $stmt2 = $conn->prepare($sql);
        $stmt2->bind_param("is", $user_id, $last_reset_at);
    } else {
        $sql = "SELECT leave_type, start_date, end_date, status FROM leave_requests WHERE user_id = ?";
        $stmt2 = $conn->prepare($sql);
        $stmt2->bind_param("i", $user_id);
    }
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    if ($res2) {
        while ($r = $res2->fetch_assoc()) {
            $type = $r['leave_type'];
            // ถ้าเป็น alias ให้แมปเป็นประเภทใหม่ (เช่น 'ลาปกติ' -> 'ลาไม่รับค่าจ้าง')
            global $LEAVE_TYPE_ALIASES;
            if (isset($LEAVE_TYPE_ALIASES[$type])) {
                $type = $LEAVE_TYPE_ALIASES[$type];
            }
            $s = new DateTime($r['start_date']);
            $e = new DateTime($r['end_date']);
            $current = clone $s;
            $count = 0;
            while ($current <= $e) {
                $dow = $current->format('w');
                if ($dow != 0 && $dow != 6) {
                    $count++;
                }
                $current->modify('+1 day');
            }

            if (!isset($summary[$type])) {
                // ถ้าเป็นประเภทใหม่ ให้ผนวกเข้าไป
                $summary[$type] = array('allowed' => null, 'approved_days' => 0, 'pending_days' => 0);
            }

            if ($r['status'] === 'approved') {
                // หากเป็น 'ลาพักร้อน' และมีข้อมูลจากตาราง leave_balances อยู่แล้ว
                // ให้ใช้ค่า approved_days จาก leave_balances แทนการนับจาก leave_requests เพื่อป้องกันการนับซ้ำ
                if ($type === 'ลาพักร้อน' && $has_annual_balance) {
                    // skip adding approved days from leave_requests since leave_balances is authoritative
                } else {
                    $summary[$type]['approved_days'] += $count;
                }
            } elseif ($r['status'] === 'pending') {
                $summary[$type]['pending_days'] += $count;
            }
        }
    }

    return $summary;
}

// ฟังก์ชันดึงสถิติแยกตามประเภทสำหรับ Admin (จำนวน pending / approved)
function getLeaveTypeStats($conn) {
    $types = array();
    $sql = "SELECT leave_type, status, COUNT(*) as cnt FROM leave_requests GROUP BY leave_type, status";
    $res = $conn->query($sql);
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $t = $r['leave_type'];
            $st = $r['status'];
            if (!isset($types[$t])) $types[$t] = array('pending' => 0, 'approved' => 0, 'rejected' => 0);
            $types[$t][$st] = (int)$r['cnt'];
        }
    }
    return $types;
}

// ฟังก์ชันดึงข้อมูลพนักงานทั้งหมด
function getAllEmployees($conn) {
    // If the audit table `leave_balance_resets` doesn't exist yet, avoid querying it.
    $hasResetTable = false;
    $check = $conn->query("SHOW TABLES LIKE 'leave_balance_resets'");
    if ($check && $check->num_rows > 0) {
        $hasResetTable = true;
    }

    if ($hasResetTable) {
        $sql = "SELECT u.*, lb.total_days, lb.used_days, lb.remaining_days, 
                (SELECT MAX(created_at) FROM leave_balance_resets r WHERE r.user_id = u.id) AS last_reset_at
                FROM users u 
                LEFT JOIN leave_balances lb ON u.id = lb.user_id 
                WHERE u.role = 'employee' 
                ORDER BY u.name";
    } else {
        $sql = "SELECT u.*, lb.total_days, lb.used_days, lb.remaining_days 
                FROM users u 
                LEFT JOIN leave_balances lb ON u.id = lb.user_id 
                WHERE u.role = 'employee' 
                ORDER BY u.name";
    }

    return $conn->query($sql);
}

// ฟังก์ชันอัปเดตข้อมูลผู้ใช้
function updateUser($user_id, $name, $email, $conn) {
    $sql = "UPDATE users SET name = ?, email = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $name, $email, $user_id);
    
    if ($stmt->execute()) {
        return array('success' => true, 'message' => 'อัปเดตข้อมูลเรียบร้อย');
    } else {
        return array('success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $conn->error);
    }
}

// ฟังก์ชันเปลี่ยนรหัสผ่าน
function changePassword($user_id, $old_password, $new_password, $conn) {
    // ตรวจสอบรหัสผ่านเก่า
    $sql = "SELECT password FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!password_verify($old_password, $user['password'])) {
        return array('success' => false, 'message' => 'รหัสผ่านเก่าไม่ถูกต้อง');
    }
    
    // อัปเดตรหัสผ่านใหม่
    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
    $sql = "UPDATE users SET password = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $hashed_password, $user_id);
    
    if ($stmt->execute()) {
        return array('success' => true, 'message' => 'เปลี่ยนรหัสผ่านเรียบร้อย');
    } else {
        return array('success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $conn->error);
    }
}

// ฟังก์ชันรีเซ็ตยอดวันพักผ่อนของพนักงาน (ลาพักร้อน)
function resetLeaveBalance($user_id, $conn) {
    global $LEAVE_TYPE_LIMITS;

    // ค่าเริ่มต้นของวันพักร้อน ถ้ามีการตั้งค่าไว้ในนโยบาย
    $annual_total = isset($LEAVE_TYPE_LIMITS['ลาพักร้อน']) && $LEAVE_TYPE_LIMITS['ลาพักร้อน'] !== null
        ? (int)$LEAVE_TYPE_LIMITS['ลาพักร้อน']
        : 6;

    // ตรวจสอบว่ามีเรคอร์ดในตาราง leave_balances อยู่แล้วหรือไม่
    $sql_check = "SELECT id, total_days FROM leave_balances WHERE user_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $user_id);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();

    if ($res_check && $res_check->num_rows > 0) {
        // อัปเดตให้ used_days = 0 และ remaining_days = total_days และอัปเดต timestamp
        $sql_upd = "UPDATE leave_balances SET used_days = 0, remaining_days = total_days, updated_at = NOW() WHERE user_id = ?";
        $stmt_upd = $conn->prepare($sql_upd);
        $stmt_upd->bind_param("i", $user_id);
        if ($stmt_upd->execute()) {
            return array('success' => true, 'message' => 'รีเซ็ตยอดวันพักร้อนเรียบร้อย');
        } else {
            return array('success' => false, 'message' => 'เกิดข้อผิดพลาดในการอัปเดต: ' . $conn->error);
        }
    } else {
        // ถ้าไม่มีเรคอร์ด ให้สร้างเรคอร์ดใหม่ด้วยค่า total_days = annual_total
        // ระบุค่า updated_at เพื่อให้การสร้างเรคอร์ดถูกตรวจจับโดยการ polling ทันที
        $sql_ins = "INSERT INTO leave_balances (user_id, total_days, used_days, remaining_days, updated_at) VALUES (?, ?, 0, ?, NOW())";
        $remaining = $annual_total;
        $stmt_ins = $conn->prepare($sql_ins);
        $stmt_ins->bind_param("iii", $user_id, $annual_total, $remaining);
        if ($stmt_ins->execute()) {
            return array('success' => true, 'message' => 'สร้างและรีเซ็ตยอดวันพักร้อนเรียบร้อย');
        } else {
            return array('success' => false, 'message' => 'เกิดข้อผิดพลาดในการสร้างเรคอร์ด: ' . $conn->error);
        }
    }
}

// ฟังก์ชันรีเซ็ตยอดวันพักร้อนสำหรับพนักงานทุกคน
function resetAllLeaveBalances($conn) {
    // ดึงรายการพนักงานทั้งหมด
    $sql = "SELECT id FROM users WHERE role = 'employee'";
    $res = $conn->query($sql);
    if (!$res) {
        return array('success' => false, 'message' => 'ไม่สามารถดึงรายการพนักงาน: ' . $conn->error);
    }

    $errors = array();
    while ($r = $res->fetch_assoc()) {
        $user_id = (int)$r['id'];
        $res_reset = resetLeaveBalance($user_id, $conn);
        if (!$res_reset['success']) {
            $errors[] = "User {$user_id}: " . $res_reset['message'];
        }
    }

    if (count($errors) > 0) {
        return array('success' => false, 'message' => 'รีเซ็ตสำเร็จบางส่วน: ' . implode('; ', $errors));
    }
    return array('success' => true, 'message' => 'รีเซ็ตยอดวันพักร้อนของพนักงานทั้งหมดเรียบร้อย');
}
?>
