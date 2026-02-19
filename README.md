# 📚 Library Management System
ระบบยืม-คืนหนังสือ (Library Management System) พัฒนาด้วย PHP + MySQL

## ✨ Features

| ฟีเจอร์ | Member | Admin |
|---|---|---|
| ดูหนังสือ / ค้นหา | ✅ | ✅ |
| ยืมหนังสือออนไลน์ | ✅ | ✅ |
| ดูประวัติการยืมของตัวเอง | ✅ | ✅ |
| รับการแจ้งเตือน | ✅ | ✅ |
| สมัครสมาชิก / Login | ✅ | - |
| จัดการหนังสือ CRUD | - | ✅ |
| รับคืนหนังสือ + คิดค่าปรับ | - | ✅ |
| จัดการสมาชิก | - | ✅ |
| ยืมหนังสือให้สมาชิก | - | ✅ |
| รายงานสถิติ + กราฟ | - | ✅ |

## 🛠️ Tech Stack
- **Backend**: PHP 8.0+
- **Database**: MySQL 5.7+ / MariaDB 10.3+
- **Frontend**: HTML5, CSS3, Vanilla JS
- **Icons**: Font Awesome 6
- **Charts**: Chart.js

## 🚀 การติดตั้ง (Setup)

### 1. Requirements
- PHP 8.0+
- MySQL 5.7+ หรือ MariaDB 10.3+
- Web Server (Apache/Nginx)

### 2. ติดตั้งบน Local (XAMPP/WAMP)

```bash
# 1. Clone หรือ copy โปรเจ็กต์ไปไว้ใน htdocs
# สำหรับ XAMPP: C:/xampp/htdocs/library-system
# สำหรับ WAMP:  C:/wamp64/www/library-system

# 2. Import Database
# เปิด phpMyAdmin -> Import -> เลือกไฟล์ database.sql

# 3. แก้ไข config
# แก้ไขไฟล์ includes/config.php
```

### 3. แก้ไข Config
แก้ไขไฟล์ `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');         // username ของคุณ
define('DB_PASS', '');             // password ของคุณ
define('DB_NAME', 'library_db');
define('SITE_URL', 'http://localhost/library-system');
```

### 4. นำเข้า Database
```sql
# วิธีที่ 1: ผ่าน phpMyAdmin
# - เปิด phpMyAdmin
# - สร้าง database ชื่อ library_db
# - Import ไฟล์ database.sql

# วิธีที่ 2: ผ่าน Command Line
mysql -u root -p < database.sql
```

### 5. เข้าใช้งาน
```
URL: http://localhost/library-system
```

## 🔐 บัญชีทดสอบ

| บทบาท | อีเมล | รหัสผ่าน |
|---|---|---|
| Admin | admin@library.com | password |
| Member | student001@library.com | password |
| Member | student002@library.com | password |

## 🌐 Deploy บน Web Server (cPanel/Shared Hosting)

### 1. อัพโหลดไฟล์
```bash
# 1. Zip โปรเจ็กต์ทั้งหมด (ยกเว้น .git)
# 2. อัพโหลดผ่าน cPanel File Manager ไปที่ public_html/
# 3. Extract ไฟล์
```

### 2. ตั้งค่า Database
- เปิด cPanel -> MySQL Databases
- สร้าง Database ใหม่
- สร้าง User และกำหนดสิทธิ์ All Privileges
- Import ไฟล์ `database.sql` ผ่าน phpMyAdmin

### 3. แก้ไข Config
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'cpanel_username_dbuser');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'cpanel_username_library_db');
define('SITE_URL', 'https://yourdomain.com');
```

## 🌐 Deploy บน VPS (Ubuntu + Apache)

```bash
# 1. ติดตั้ง LAMP
sudo apt update
sudo apt install apache2 mysql-server php8.1 php8.1-mysql libapache2-mod-php8.1

# 2. Copy ไฟล์
sudo cp -r library-system /var/www/html/

# 3. Set permissions
sudo chown -R www-data:www-data /var/www/html/library-system
sudo chmod -R 755 /var/www/html/library-system

# 4. Import database
mysql -u root -p < /var/www/html/library-system/database.sql

# 5. Restart Apache
sudo systemctl restart apache2
```

## 📁 โครงสร้างโปรเจ็กต์

```
library-system/
├── includes/
│   ├── config.php          # ตั้งค่าระบบ + Database
│   └── sidebar.php         # Navigation Sidebar
├── css/
│   └── style.css           # Main Stylesheet
├── api/
│   ├── borrow.php          # API: ยืมหนังสือ
│   ├── return.php          # API: คืนหนังสือ
│   ├── admin-borrow.php    # API: Admin ยืมให้สมาชิก
│   └── book-detail.php     # API: ดูรายละเอียดหนังสือ
├── admin/
│   ├── books.php           # จัดการหนังสือ (CRUD)
│   ├── borrows.php         # จัดการยืม-คืน
│   ├── members.php         # จัดการสมาชิก
│   └── reports.php         # รายงานและสถิติ
├── index.php               # แดชบอร์ด
├── books.php               # หน้าหนังสือ
├── my-borrows.php          # ประวัติยืมส่วนตัว
├── login.php               # เข้าสู่ระบบ
├── register.php            # สมัครสมาชิก
├── logout.php              # ออกจากระบบ
├── notifications.php       # การแจ้งเตือน
├── database.sql            # Database Schema + Sample Data
└── README.md               # คู่มือนี้
```

## ⚙️ Configuration Options

ปรับแต่งได้ใน `includes/config.php`:
```php
define('MAX_BORROW_DAYS', 14);   // จำนวนวันยืมสูงสุด
define('FINE_PER_DAY', 5);       // ค่าปรับต่อวัน (บาท)
define('MAX_BORROW_BOOKS', 3);   // จำนวนหนังสือที่ยืมพร้อมกันได้
```

## 📝 License
MIT License - Free for educational and commercial use.
