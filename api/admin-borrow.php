<?php
// api/admin-borrow.php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();
$studentSearch = sanitize($_POST['student_id'] ?? '');
$bookSearch    = sanitize($_POST['book_search'] ?? '');
$days          = min(MAX_BORROW_DAYS, max(1, intval($_POST['days'] ?? MAX_BORROW_DAYS)));

// Find user
$userStmt = $db->prepare("SELECT * FROM users WHERE (student_id=? OR email=?) AND status='active' AND role='member'");
$userStmt->execute([$studentSearch, $studentSearch]);
$user = $userStmt->fetch();
if (!$user) { redirect('../admin/borrows.php', 'ไม่พบสมาชิก: '.$studentSearch, 'danger'); }

// Find book
$bookStmt = $db->prepare("SELECT * FROM books WHERE (isbn=? OR title LIKE ?) AND status='active' AND available_copies > 0 LIMIT 1");
$bookStmt->execute([$bookSearch, "%$bookSearch%"]);
$book = $bookStmt->fetch();
if (!$book) { redirect('../admin/borrows.php', 'ไม่พบหนังสือหรือไม่มีในคลัง', 'danger'); }

$code = generateBorrowCode();
$due  = date('Y-m-d', strtotime("+$days days"));
$db->prepare("INSERT INTO borrows (borrow_code,user_id,book_id,borrow_date,due_date,status,approved_by) VALUES (?,?,?,CURDATE(),?,'borrowed',?)")
   ->execute([$code, $user['id'], $book['id'], $due, $_SESSION['user_id']]);

$db->prepare("INSERT INTO notifications (user_id,title,message,type) VALUES (?,?,?,'info')")
   ->execute([$user['id'], 'ยืมหนังสือใหม่', "Admin ทำการยืม '{$book['title']}' ให้คุณ กำหนดคืน ".date('d/m/Y',strtotime($due))]);

redirect('../admin/borrows.php', "ยืมหนังสือ '{$book['title']}' ให้ {$user['name']} สำเร็จ (รหัส: $code)");
