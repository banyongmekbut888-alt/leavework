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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    
    if (empty($email) || empty($password)) {
        $error = 'กรุณากรอกอีเมลและรหัสผ่าน';
    } else {
        if (login($email, $password, $conn)) {
            if ($_SESSION['role'] == 'admin') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: employee/dashboard.php');
            }
            exit;
        } else {
            $error = 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>THU Company - ระบบอนุมัติการหยุดงาน</title>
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

        .login-container {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(196, 30, 58, 0.2);
            width: 100%;
            max-width: 420px;
            border: 3px solid #c41e3a;
            z-index: 10;
            position: relative;
            animation: slideInLogin 0.6s ease-out;
        }

        @keyframes slideInLogin {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }

        .login-header h1 {
            color: #c41e3a;
            font-size: 28px;
            margin-bottom: 8px;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .login-header p {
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

        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #c41e3a 0%, #a01630 100%);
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

        .btn-login::before {
            content: '❄️';
            position: absolute;
            left: -50px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            transition: left 2s ease;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #a01630 0%, #c41e3a 100%);
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 6px 20px rgba(196, 30, 58, 0.3);
        }

        .btn-login:hover::before {
            left: 110%;
        }

        .demo-info {
            margin-top: 30px;
            padding: 15px;
            background: linear-gradient(135deg, #fff5f0 0%, #fef3c7 100%);
            border-radius: 8px;
            border: 2px solid #ffd700;
            box-shadow: 0 4px 12px rgba(255, 215, 0, 0.2);
        }

        .demo-info h3 {
            color: #c41e3a;
            font-size: 13px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .demo-account {
            margin-bottom: 8px;
            font-size: 12px;
            color: #0d5d2f;
            line-height: 1.5;
        }

        .demo-account strong {
            color: #c41e3a;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>🦌 THU Company</h1>
            <p>ระบบอนุมัติการหยุดงาน</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">อีเมล</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="form-group">
                <label for="password">รหัสผ่าน</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn-login">เข้าสู่ระบบ</button>
        </form>


        <div style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 2px solid #e0e0e0;">
            <p style="color: #666; font-size: 13px; margin-bottom: 10px;">ยังไม่มีบัญชี?</p>
            <a href="register.php" style="display: inline-block; padding: 10px 20px; background: linear-gradient(135deg, #0d5d2f 0%, #0a4a24 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s; border: 2px solid #ffd700;">📝 สมัครสมาชิกใหม่</a>
        </div>
    </div>
</body>
</html>
