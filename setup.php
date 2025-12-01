<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบอนุมัติการหยุดงาน - Setup</title>
        <title>🦌 THU Company - System Setup</title>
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
            padding: 20px;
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
            animation: snowfall-layer1-setup 10s linear infinite;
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
            animation: snowfall-layer2-setup 15s linear infinite;
            z-index: 0;
            pointer-events: none;
        }

        @keyframes snowfall-layer1-setup {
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

        @keyframes snowfall-layer2-setup {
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

        .container {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(196, 30, 58, 0.2);
            border: 3px solid #c41e3a;
            width: 100%;
            max-width: 500px;
            text-align: center;
            z-index: 10;
            position: relative;
            animation: slideInSetup 0.6s ease-out;
        }

        @keyframes slideInSetup {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        h1 {
            color: #c41e3a;
            margin-bottom: 10px;
            font-size: 28px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        p {
            color: #0d5d2f;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #c41e3a 0%, #a01630 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid #ffd700;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '✨';
            position: absolute;
            left: -50px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            transition: left 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-2px) scale(1.05);
            background: linear-gradient(135deg, #a01630 0%, #c41e3a 100%);
            box-shadow: 0 6px 20px rgba(196, 30, 58, 0.3);
        }

        .btn:hover::before {
            left: 110%;
        }

        .info {
            background: linear-gradient(135deg, #fff5f0 0%, #fef3c7 100%);
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            border: 2px solid #ffd700;
            text-align: left;
            box-shadow: 0 4px 12px rgba(255, 215, 0, 0.2);
        }

        .info h3 {
            color: #c41e3a;
            margin-bottom: 10px;
        }

        .info p {
            margin: 5px 0;
            font-size: 14px;
            color: #0d5d2f;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="setup-header" style="text-align:center; margin-bottom:12px;">
            <h1>🦌 THU Company</h1>
        </div>
        <p>🎅 ยินดีต้อนรับสู่ระบบจัดการการหยุดงาน! กรุณาคลิกปุ่มด้านล่างเพื่อทำการตั้งค่าฐานข้อมูล 🎅</p>
        
        <a href="config/init_db.php" class="btn">⚙️ ตั้งค่าฐานข้อมูล ❄️</a>
        
        <p style="margin-top: 30px; color: #0d5d2f; font-size: 12px;">หลังจากตั้งค่าเสร็จแล้ว กรุณา <a href="login.php" style="color: #c41e3a; font-weight: bold;">คลิก</a> เพื่อไปหน้าเข้าสู่ระบบ</p>

        <div class="info">
            <h3>📋 ข้อมูลระบบ (Demo Accounts):</h3>
            <p><strong>👨‍💼 Admin Account:</strong></p>
            <p>Email: admin@company.com</p>
            <p>Password: admin123</p>
            <p style="margin-top: 10px;"><strong>👩‍💼 Employee Accounts:</strong></p>
            <p>Email: somchai@company.com (Password: emp123)</p>
            <p>Email: suree@company.com (Password: emp123)</p>
        </div>
    </div>
</body>
</html>
