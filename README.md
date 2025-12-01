# ระบบอนุมัติการหยุดงาน — Pet Hospital Leave Management System

## 📋 คำอธิบายระบบ

ระบบนี้เป็นเว็บไซต์สำหรับการจัดการคำขอหยุดงาน ประกอบด้วย:

- **Admin (ผู้จัดการ)**: สามารถดูรายการคำขอหยุดงาน อนุมัติ หรือ ปฏิเสธได้
- **Employees (พนักงาน)**: สามารถยื่นคำขอหยุดงาน ดูประวัติ และตรวจสอบสถานะได้

## 📝 นโยบายการลา (Leave Policy)

- **ลาป่วย:** สูงสุด 30 วันต่อปี
- **ลาพักผ่อน (Annual):** 6 วันต่อปี (มีการจัดการยอดวันหยุดในระบบ)
- **ลากิจ:** 3 วันต่อปี
- **ลาปกติ:** เปลี่ยนเป็น "ลาไม่รับค่าจ้าง" — ไม่จำกัดจำนวนวัน (ไม่ถูกหักจากยอดลาพักผ่อน)

## 🚀 วิธีการติดตั้ง

### 1. ต้องมีการติดตั้งก่อน
- XAMPP หรือ Web Server ที่รองรับ PHP และ MySQL
- PHP 7.4 ขึ้นไป
- MySQL 5.7 ขึ้นไป

### 2. ขั้นตอนการตั้งค่า

**ขั้นที่ 1:** เปิด XAMPP Control Panel
- เปิด Apache
- เปิด MySQL

**ขั้นที่ 2:** คัดลอกโฟลเดอร์ไปยัง htdocs
```
C:\xampp\htdocs\Leave work
```

**ขั้นที่ 3:** เปิด Browser และไปที่ URL
```
http://localhost/Leave%20work/setup.php
```

**ขั้นที่ 4:** คลิกปุ่ม "⚙️ ตั้งค่าฐานข้อมูล"
- ระบบจะสร้างฐานข้อมูลและตารางโดยอัตโนมัติ
- จะเพิ่มข้อมูล Admin และ Employee 2 คน

**ขั้นที่ 5:** เข้าสู่ระบบ
```
http://localhost/Leave%20work/login.php
```

## 👥 ข้อมูลบัญชีตัวอย่าง

### Admin Account (ผู้จัดการ)
- **Email:** admin@company.com
- **Password:** admin123

### Employee Account 1
- **Email:** somchai@company.com
- **Password:** emp123

### Employee Account 2
- **Email:** suree@company.com
- **Password:** emp123

## 📁 โครงสร้างโปรแกรม

```
Leave work/
├── config/
│   ├── database.php          # การเชื่อมต่อฐานข้อมูล
│   ├── init_db.php           # สคริปต์สร้างฐานข้อมูล
│   └── session.php           # จัดการ Session
├── includes/
│   └── functions.php         # ฟังก์ชันหลักของระบบ
├── admin/
│   └── dashboard.php         # แดชบอร์ด Admin
├── employee/
│   └── dashboard.php         # แดชบอร์ด Employee
├── assets/
│   ├── css/
│   │   └── style.css         # สไตล์ CSS
│   └── js/
├── login.php                 # หน้าเข้าสู่ระบบ
├── logout.php                # ออกจากระบบ
├── index.php                 # หน้าแรก
├── setup.php                 # หน้าตั้งค่า
└── README.md                 # ไฟล์อธิบาย
```

## 🎨 คุณสมบัติหลัก

### Admin Features
- ✅ ดูรายการคำขอหยุดงานทั้งหมด
- ✅ อนุมัติคำขอหยุดงาน
- ✅ ปฏิเสธคำขอหยุดงาน
- ✅ เพิ่มหมายเหตุเมื่ออนุมัติหรือปฏิเสธ
- ✅ ดูสถิติคำขอ

### Employee Features
- ✅ ยื่นคำขอหยุดงาน
- ✅ เลือกประเภทการหยุด (ปกติ/พักผ่อน/ป่วย/กิจ)
- ✅ ดูยอดวันหยุดประจำปี
- ✅ ดูประวัติการยื่นคำขอ
- ✅ ตรวจสอบสถานะคำขอ

## 📊 ฐานข้อมูล

### ตารางที่สร้าง

#### 1. Users
```sql
- id (INT) - Primary Key
- name (VARCHAR) - ชื่อ
- email (VARCHAR) - อีเมล (Unique)
- password (VARCHAR) - รหัสผ่าน (Hashed)
- role (ENUM) - บทบาท (admin/employee)
- status (ENUM) - สถานะ (active/inactive)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```

#### 2. Leave_Requests
```sql
- id (INT) - Primary Key
- user_id (INT) - ID ของพนักงาน
- leave_type (VARCHAR) - ประเภทการหยุด
- start_date (DATE) - วันเริ่มต้น
- end_date (DATE) - วันสิ้นสุด
- reason (TEXT) - เหตุผล
- status (ENUM) - สถานะ (pending/approved/rejected)
- approved_by (INT) - ID ผู้อนุมัติ
- approved_date (DATETIME) - วันที่อนุมัติ
- comments (TEXT) - หมายเหตุ
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```

#### 3. Leave_Balances
```sql
- id (INT) - Primary Key
- user_id (INT) - ID ของพนักงาน
- total_days (INT) - วันหยุดทั้งหมด
- used_days (INT) - วันที่ใช้แล้ว
- remaining_days (INT) - วันที่เหลือ
- updated_at (TIMESTAMP)
```

## 🔐 ความปลอดภัย

- รหัสผ่านเข้ารหัสด้วย BCRYPT
- ใช้ Prepared Statements ป้องกัน SQL Injection
- ตรวจสอบสิทธิ์ของผู้ใช้
- Session Timeout (30 นาที)

## 🌐 URL หลัก

- **หน้าตั้งค่า:** http://localhost/Leave%20work/setup.php
- **เข้าสู่ระบบ:** http://localhost/Leave%20work/login.php
- **แดชบอร์ด Admin:** http://localhost/Leave%20work/admin/dashboard.php
- **แดชบอร์ด Employee:** http://localhost/Leave%20work/employee/dashboard.php

## ⚙️ การแก้ไขข้อมูลการเชื่อมต่อฐานข้อมูล

หากต้องการเปลี่ยนการตั้งค่าฐานข้อมูล แก้ไขไฟล์ `config/database.php`:

```php
define('DB_SERVER', 'localhost');    // ที่อยู่ Server
define('DB_USER', 'root');           // Username
define('DB_PASSWORD', '');           // Password
define('DB_NAME', 'leave_management_system');  // ชื่อฐานข้อมูล
```

## 📞 ความช่วยเหลือ

หากเกิดปัญหา:
1. ตรวจสอบว่า XAMPP เปิดอยู่
2. ตรวจสอบว่า MySQL กำลังทำงาน
3. ลบฐานข้อมูลและทำการตั้งค่าใหม่
4. ตรวจสอบ Error log ของ PHP

---

**สร้างเมื่อ:** 29 พฤศจิกายน 2025

**ผู้พัฒนา:** Leave Management System Development Team

