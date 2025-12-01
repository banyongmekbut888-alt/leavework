<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// ตรวจสอบสิทธิ์ Admin
if ($_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

$message = '';

// ประมวลผลการเพิ่มพนักงาน
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    
    if (empty($name) || empty($email) || empty($password)) {
        $message = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } else {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'employee')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $name, $email, $hashed_password);
        
        if ($stmt->execute()) {
            $user_id = $conn->insert_id;
            $balance_sql = "INSERT INTO leave_balances (user_id, total_days, used_days, remaining_days) VALUES (?, 15, 0, 15)";
            $balance_stmt = $conn->prepare($balance_sql);
            $balance_stmt->bind_param("i", $user_id);
            $balance_stmt->execute();
            $message = 'เพิ่มพนักงานเรียบร้อย';
        } else {
            $message = 'อีเมลนี้มีอยู่แล้ว หรือ เกิดข้อผิดพลาด';
        }
    }
}

// ประมวลผลการแก้ไขพนักงาน
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $user_id = (int)$_POST['user_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    
    if (empty($name) || empty($email)) {
        $message = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } else {
        $sql = "UPDATE users SET name = ?, email = ? WHERE id = ? AND role = 'employee'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $name, $email, $user_id);
        
        if ($stmt->execute()) {
            $message = 'แก้ไขพนักงานเรียบร้อย';
        } else {
            $message = 'อีเมลนี้มีอยู่แล้ว หรือ เกิดข้อผิดพลาด';
        }
    }
}

// ประมวลผลการลบพนักงาน
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $user_id = (int)$_POST['user_id'];
    
    $sql = "DELETE FROM users WHERE id = ? AND role = 'employee'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $message = 'ลบพนักงานเรียบร้อย';
    } else {
        $message = 'เกิดข้อผิดพลาด: ' . $conn->error;
    }
}

// ประมวลผลการอัปเดตยอดวันหยุด
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_balance') {
    $user_id = (int)$_POST['user_id'];
    $total_days = (int)$_POST['total_days'];
    
    $sql = "UPDATE leave_balances SET total_days = ?, remaining_days = total_days - used_days WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $total_days, $user_id);
    
    if ($stmt->execute()) {
        $message = 'อัปเดตยอดวันหยุดเรียบร้อย';
    } else {
        $message = 'เกิดข้อผิดพลาด: ' . $conn->error;
    }
}

// ดึงข้อมูลพนักงานทั้งหมด
$employees = getAllEmployees($conn);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการพนักงาน - ระบบอนุมัติการหยุดงาน</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            background-attachment: fixed;
            color: #2c3e50;
            position: relative;
            overflow-x: hidden;
            min-height: 100vh;
        }

        body::before,
        body::after {
            content: none;
        }

        .navbar {
            background: white;
            color: #2c3e50;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border-bottom: 1px solid #e8eef5;
            position: relative;
            z-index: 100;
        }

        .navbar-brand {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            letter-spacing: -0.3px;
        }

        .navbar-user {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .navbar-user a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 5px;
        }

        .navbar-user a:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
            position: relative;
            z-index: 10;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
            margin-bottom: 20px;
            border: none;
            color: #2c3e50;
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f3f7;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead tr {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }

        tbody tr:hover {
            background: #f9f9f9;
        }

        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-edit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-edit:hover {
            box-shadow: 0 6px 16px rgba(102, 126, 234, 0.35);
            transform: translateY(-2px);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
        }

        .modal.show {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            border: none;
            color: #2c3e50;
        }

        .modal-header {
            margin-bottom: 20px;
        }

        .modal-header h2 {
            color: #333;
            margin: 0;
        }

        .close-btn {
            cursor: pointer;
            font-size: 20px;
            color: #999;
            float: right;
        }

        .close-btn:hover {
            color: #333;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .modal-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-submit:hover {
            box-shadow: 0 6px 16px rgba(102, 126, 234, 0.35);
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
        }

        .nav-links {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            background: rgba(102, 126, 234, 0.3);
            border-radius: 5px;
            transition: background 0.3s;
        }

        .nav-links a:hover {
            background: rgba(102, 126, 234, 0.5);
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">🦌 THU Company - Admin</div>
        <div class="navbar-user">
            <span style="color: white; font-weight: bold;">สวัสดี, <?php echo htmlspecialchars($_SESSION['name']); ?> ❄️</span>
            <a href="../logout.php">ออกจากระบบ</a>
        </div>
    </nav>

    <div class="container">
        <div style="margin-bottom: 20px; display: flex; gap: 10px;">
            <a href="dashboard.php" style="color: white; text-decoration: none; padding: 8px 16px; background: #667eea; border-radius: 6px; font-weight: 500; transition: all 0.3s; display: inline-block;">← กลับไปแดชบอร์ด</a>
            <button onclick="openCreateModal()" style="color: white; text-decoration: none; padding: 8px 16px; background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); border: none; border-radius: 6px; font-weight: 500; cursor: pointer; transition: all 0.3s;">+ เพิ่มพนักงานใหม่</button>
        </div>

        <?php if (!empty($message)): ?>
            <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">👥 จัดการพนักงาน</div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ชื่อ</th>
                            <th>อีเมล</th>
                            <th>วันหยุดทั้งหมด</th>
                            <th>วันที่ใช้</th>
                            <th>วันที่เหลือ</th>
                            <th>การกระทำ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($emp = $employees->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($emp['name']); ?></td>
                            <td><?php echo htmlspecialchars($emp['email']); ?></td>
                            <td><?php echo $emp['total_days'] ?? 15; ?></td>
                            <td><?php echo $emp['used_days'] ?? 0; ?></td>
                            <td><?php echo $emp['remaining_days'] ?? 15; ?></td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn btn-edit" onclick="openEditModal(<?php echo $emp['id']; ?>, '<?php echo htmlspecialchars($emp['name']); ?>', '<?php echo htmlspecialchars($emp['email']); ?>', <?php echo $emp['total_days'] ?? 15; ?>)">แก้ไข</button>
                                    <button class="btn btn-reject" onclick="openDeleteModal(<?php echo $emp['id']; ?>, '<?php echo htmlspecialchars($emp['name']); ?>')">ลบ</button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Create Employee Modal -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <span class="close-btn" onclick="closeCreateModal()">&times;</span>
                <h2>สร้างบัญชีพนักงานใหม่</h2>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="createName">ชื่อพนักงาน</label>
                        <input type="text" id="createName" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="createEmail">อีเมล</label>
                        <input type="email" id="createEmail" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="createPassword">รหัสผ่าน</label>
                        <input type="password" id="createPassword" name="password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="create">
                    <button type="submit" class="btn btn-submit">สร้างบัญชี</button>
                    <button type="button" class="btn btn-cancel" onclick="closeCreateModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Employee Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <span class="close-btn" onclick="closeEditModal()">&times;</span>
                <h2>แก้ไขข้อมูลพนักงาน</h2>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="editName">ชื่อพนักงาน</label>
                        <input type="text" id="editName" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="editEmail">อีเมล</label>
                        <input type="email" id="editEmail" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="editTotalDays">วันหยุดทั้งหมด</label>
                        <input type="number" id="editTotalDays" name="total_days" min="1" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" id="editUserId" name="user_id">
                    <button type="submit" class="btn btn-submit">บันทึก</button>
                    <button type="button" class="btn btn-cancel" onclick="closeEditModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Employee Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <span class="close-btn" onclick="closeDeleteModal()">&times;</span>
                <h2>ยืนยันการลบพนักงาน</h2>
            </div>
            <div class="modal-body">
                <p>คุณแน่ใจว่าต้องการลบพนักงาน <strong id="deleteEmployeeName"></strong> หรือไม่?</p>
                <p style="color: #e74c3c; font-weight: 600; margin-top: 10px;">⚠️ การกระทำนี้ไม่สามารถยกเลิกได้</p>
            </div>
            <form method="POST" action="" style="margin-top: 20px;">
                <div class="modal-footer">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" id="deleteUserId" name="user_id">
                    <button type="submit" class="btn btn-reject" style="background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%); border: none;">ยืนยันการลบ</button>
                    <button type="button" class="btn btn-cancel" onclick="closeDeleteModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCreateModal() {
            document.getElementById('createModal').classList.add('show');
        }

        function closeCreateModal() {
            document.getElementById('createModal').classList.remove('show');
        }

        function openEditModal(userId, employeeName, employeeEmail, totalDays) {
            document.getElementById('editUserId').value = userId;
            document.getElementById('editName').value = employeeName;
            document.getElementById('editEmail').value = employeeEmail;
            document.getElementById('editTotalDays').value = totalDays;
            document.getElementById('editModal').classList.add('show');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('show');
        }

        function openDeleteModal(userId, employeeName) {
            document.getElementById('deleteUserId').value = userId;
            document.getElementById('deleteEmployeeName').textContent = employeeName;
            document.getElementById('deleteModal').classList.add('show');
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('show');
        }

        window.onclick = function(event) {
            let createModal = document.getElementById('createModal');
            let editModal = document.getElementById('editModal');
            let deleteModal = document.getElementById('deleteModal');
            
            if (event.target == createModal) {
                createModal.classList.remove('show');
            }
            if (event.target == editModal) {
                editModal.classList.remove('show');
            }
            if (event.target == deleteModal) {
                deleteModal.classList.remove('show');
            }
        }
    </script>
</body>
</html>
