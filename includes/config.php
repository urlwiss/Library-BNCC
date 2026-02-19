<?php
// ============================================
// config.php - ตั้งค่าระบบ
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 's673190116');       // หรือ user ที่สร้างใน cPanel
define('DB_PASS', 's673190116');
define('DB_NAME', 's673190116');       // ชื่อ database ที่เห็นในภาพ
define('DB_CHARSET', 'utf8mb4');

define('SITE_URL', 'http://hosting.bncc.ac.th/s673190116/library-system');
define('SITE_NAME', 'ห้องสมุด ระบบยืม-คืนหนังสือ');
define('ADMIN_EMAIL', 'admin@library.com');

// กำหนดจำนวนวันยืมสูงสุด
define('MAX_BORROW_DAYS', 14);
// ค่าปรับต่อวัน (บาท)
define('FINE_PER_DAY', 5);
// จำนวนหนังสือที่ยืมได้พร้อมกัน
define('MAX_BORROW_BOOKS', 3);

define('SESSION_NAME', 'library_session');
ini_set('session.cookie_httponly', 1);
session_name(SESSION_NAME);
session_start();

// เชื่อมต่อฐานข้อมูล
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . '/index.php?error=unauthorized');
        exit;
    }
}

function generateBorrowCode() {
    return 'BRW' . date('ymd') . strtoupper(substr(uniqid(), -4));
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function redirect($url, $message = null, $type = 'success') {
    if ($message) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }
    header("Location: $url");
    exit;
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function getUnreadNotificationCount($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}
