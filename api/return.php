<?php
// api/return.php
require_once '../includes/config.php';
header('Content-Type: application/json');

requireLogin();
requireAdmin();

$borrowId = intval($_POST['borrow_id'] ?? 0);
if (!$borrowId) {
    redirect('../admin/borrows.php', 'ข้อมูลไม่ถูกต้อง', 'danger');
}

$db   = getDB();
$stmt = $db->prepare("SELECT b.*, bk.title, bk.available_copies FROM borrows b JOIN books bk ON b.book_id = bk.id WHERE b.id = ?");
$stmt->execute([$borrowId]);
$borrow = $stmt->fetch();

if (!$borrow) {
    redirect('../admin/borrows.php', 'ไม่พบรายการยืม', 'danger');
}

$fine = 0;
if (strtotime($borrow['due_date']) < time()) {
    $days = ceil((time() - strtotime($borrow['due_date'])) / 86400);
    $fine = $days * FINE_PER_DAY;
}

$db->prepare("UPDATE borrows SET status='returned', return_date=CURDATE(), fine_amount=? WHERE id=?")->execute([$fine, $borrowId]);

// Notification to user
$msg = "คืนหนังสือ '{$borrow['title']}' สำเร็จ";
if ($fine > 0) $msg .= " (ค่าปรับ {$fine} บาท)";
$db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?,?,?,'return')")->execute([$borrow['user_id'], 'คืนหนังสือสำเร็จ', $msg]);

redirect('../admin/borrows.php', $msg, $fine > 0 ? 'warning' : 'success');
