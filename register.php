<?php
session_start();

// ถ้า logged in แล้ว ให้ redirect ไปยัง dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: employee/dashboard.php');
    }
    exit;
}

require_once 'config/database.php';
require_once 'includes/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $password_confirm = trim($_POST['password_confirm']);
    
    // ตรวจสอบ
    if (empty($name) || empty($email) || empty($password) || empty($password_confirm)) {
        $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } elseif (strlen($password) < 6) {
        $error = 'รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร';
    } elseif ($password !== $password_confirm) {
        $error = 'รหัสผ่านไม่ตรงกัน';
    } else {
        // ตรวจสอบว่าอีเมลมีอยู่แล้วหรือไม่
        $check_sql = "SELECT id FROM users WHERE email = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = 'อีเมลนี้ได้ถูกสมัครแล้ว';
        } else {
            // สร้างบัญชีใหม่
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $role = 'employee';
            
            $sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $name, $email, $hashed_password, $role);
            
            if ($stmt->execute()) {
                $user_id = $conn->insert_id;
                
                // สร้าง leave_balances สำหรับพนักงานใหม่
                $balance_sql = "INSERT INTO leave_balances (user_id, total_days, used_days, remaining_days) VALUES (?, 6, 0, 6)";
                $balance_stmt = $conn->prepare($balance_sql);
                $balance_stmt->bind_param("i", $user_id);
                $balance_stmt->execute();
                
                $success = 'สมัครสมาชิกเรียบร้อย! กรุณา เข้าสู่ระบบ';
                // Clear form
                $name = '';
                $email = '';
                $password = '';
                $password_confirm = '';
            } else {
                $error = 'เกิดข้อผิดพลาด: ' . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก - THU Company</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', 'Segoe Print', Tahoma, Geneva, Verdana, sans-serif;
            background: #000000;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(3px 3px at 10% 10%, rgba(255, 255, 255, 0.8), transparent),
                radial-gradient(4px 4px at 20% 20%, rgba(255, 255, 255, 0.7), transparent),
                radial-gradient(2.5px 2.5px at 30% 30%, rgba(255, 255, 255, 0.9), transparent),
                radial-gradient(3px 3px at 40% 40%, rgba(255, 255, 255, 0.8), transparent),
                radial-gradient(4px 4px at 50% 50%, rgba(255, 255, 255, 0.7), transparent),
                radial-gradient(3px 3px at 60% 60%, rgba(255, 255, 255, 0.8), transparent),
                radial-gradient(2.5px 2.5px at 70% 70%, rgba(255, 255, 255, 0.9), transparent),
                radial-gradient(4px 4px at 80% 80%, rgba(255, 255, 255, 0.7), transparent),
                radial-gradient(3px 3px at 90% 90%, rgba(255, 255, 255, 0.8), transparent);
            background-repeat: repeat;
            background-size: 100% 100%;
            background-position: 0 0;
            animation: snowfall-layer1-login 10s linear infinite;
            z-index: 0;
            pointer-events: none;
        }

        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(5px 5px at 15% 5%, rgba(255, 255, 255, 0.6), transparent),
                radial-gradient(3.5px 3.5px at 25% 15%, rgba(255, 255, 255, 0.7), transparent),
                radial-gradient(4px 4px at 35% 25%, rgba(255, 255, 255, 0.5), transparent),
                radial-gradient(3.5px 3.5px at 45% 35%, rgba(255, 255, 255, 0.6), transparent),
                radial-gradient(4px 4px at 55% 45%, rgba(255, 255, 255, 0.7), transparent),
                radial-gradient(5px 5px at 65% 55%, rgba(255, 255, 255, 0.5), transparent),
                radial-gradient(3.5px 3.5px at 75% 65%, rgba(255, 255, 255, 0.6), transparent),
                radial-gradient(4px 4px at 85% 75%, rgba(255, 255, 255, 0.7), transparent),
                radial-gradient(3.5px 3.5px at 95% 85%, rgba(255, 255, 255, 0.6), transparent);
            background-repeat: repeat;
            background-size: 100% 100%;
            background-position: 0 0;
            animation: snowfall-layer2-login 15s linear infinite;
            z-index: 0;
            pointer-events: none;
        }

        @keyframes snowfall-layer1-login {
            0% {
                background-position: 0 -100%;
                opacity: 0;
            }
            5% {
                opacity: 1;
            }
            95% {
                opacity: 1;
            }
            100% {
                background-position: 0 100%;
                opacity: 0;
            }
        }

        @keyframes snowfall-layer2-login {
            0% {
                background-position: 0 -100%;
                opacity: 0;
            }
            5% {
                opacity: 0.8;
            }
            95% {
                opacity: 0.8;
            }
            100% {
                background-position: 0 100%;
                opacity: 0;
            }
        }

        .register-container {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(196, 30, 58, 0.2);
            width: 100%;
            max-width: 450px;
            border: 3px solid #c41e3a;
            z-index: 10;
            position: relative;
            animation: slideInRegister 0.6s ease-out;
        }

        @keyframes slideInRegister {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .register-header {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }

        .register-header h1 {
            color: #c41e3a;
            font-size: 28px;
            margin-bottom: 8px;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .register-header p {
            color: #0d5d2f;
            font-size: 14px;
            font-weight: 500;
            background: linear-gradient(90deg, #c41e3a, #0d5d2f);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #0d5d2f;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #c41e3a;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            background-color: #fffbfa;
        }

        .form-group input:focus {
            outline: none;
            border-color: #0d5d2f;
            box-shadow: 0 0 0 4px rgba(13, 93, 47, 0.1), 0 0 12px rgba(255, 215, 0, 0.3);
        }

        .error-message {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #ef4444;
            font-size: 13px;
            animation: slideInAlert 0.4s ease-out;
        }

        .success-message {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            color: #166534;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #22c55e;
            font-size: 13px;
            animation: slideInAlert 0.4s ease-out;
        }

        @keyframes slideInAlert {
            from {
                transform: translateX(-30px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .btn-register {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #0d5d2f 0%, #0a4a24 100%);
            color: white;
            border: 2px solid #ffd700;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-register::before {
            content: '🎄';
            position: absolute;
            left: -50px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            transition: left 2s ease;
        }

        .btn-register:hover {
            background: linear-gradient(135deg, #0a4a24 0%, #0d5d2f 100%);
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 6px 20px rgba(13, 93, 47, 0.3);
        }

        .btn-register:hover::before {
            left: 110%;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: #0d5d2f;
        }

        .login-link a {
            color: #c41e3a;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .login-link a:hover {
            text-decoration: underline;
            color: #a01630;
        }

        .password-requirements {
            background: linear-gradient(135deg, #fef3c7 0%, #fef08a 100%);
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #fcd34d;
            font-size: 12px;
            color: #92400e;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .password-requirements strong {
            display: block;
            margin-bottom: 5px;
            color: #b45309;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <h1>🦌 THU Company</h1>
            <p>สมัครสมาชิกใหม่</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error-message">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="success-message">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="name">ชื่อ-นามสกุล</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">อีเมล</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
            </div>

            <div class="password-requirements">
                <strong>🔐 ข้อกำหนดรหัสผ่าน:</strong>
                ✓ ต้องมีอย่างน้อย 6 ตัวอักษร<br>
                ✓ ใช้ตัวอักษร ตัวเลข และสัญลักษณ์
            </div>

            <div class="form-group">
                <label for="password">รหัสผ่าน</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div class="form-group">
                <label for="password_confirm">ยืนยันรหัสผ่าน</label>
                <input type="password" id="password_confirm" name="password_confirm" required>
            </div>

            <button type="submit" class="btn-register">สมัครสมาชิก</button>
        </form>

        <div class="login-link">
            มีบัญชีอยู่แล้ว? <a href="login.php">เข้าสู่ระบบ</a>
        </div>
    </div>
</body>
</html>
