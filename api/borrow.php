<?php
// api/borrow.php
require_once '../includes/config.php';
header('Content-Type: application/json');

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$bookId = intval($_POST['book_id'] ?? 0);
$userId = $_SESSION['user_id'];
$db     = getDB();

if (!$bookId) {
    echo json_encode(['error' => 'Book ID required']);
    exit;
}

// Check book available
$book = $db->prepare("SELECT * FROM books WHERE id = ? AND status = 'active'");
$book->execute([$bookId]);
$book = $book->fetch();

if (!$book) {
    echo json_encode(['error' => 'ไม่พบหนังสือ']);
    exit;
}

if ($book['available_copies'] <= 0) {
    echo json_encode(['error' => 'หนังสือถูกยืมออกทั้งหมดแล้ว']);
    exit;
}

// Check user already borrowed this book
$existing = $db->prepare("SELECT id FROM borrows WHERE user_id = ? AND book_id = ? AND status IN ('borrowed','overdue')");
$existing->execute([$userId, $bookId]);
if ($existing->fetch()) {
    echo json_encode(['error' => 'คุณกำลังยืมหนังสือเล่มนี้อยู่แล้ว']);
    exit;
}

// Check max borrow limit
$count = $db->prepare("SELECT COUNT(*) FROM borrows WHERE user_id = ? AND status IN ('borrowed','overdue')");
$count->execute([$userId]);
if ($count->fetchColumn() >= MAX_BORROW_BOOKS) {
    echo json_encode(['error' => "ยืมได้สูงสุด " . MAX_BORROW_BOOKS . " เล่มเท่านั้น"]);
    exit;
}

$borrowCode = generateBorrowCode();
$borrowDate = date('Y-m-d');
$dueDate    = date('Y-m-d', strtotime('+' . MAX_BORROW_DAYS . ' days'));

try {
    $db->beginTransaction();

    $stmt = $db->prepare("INSERT INTO borrows (borrow_code, user_id, book_id, borrow_date, due_date, status) VALUES (?,?,?,?,?,'borrowed')");
    $stmt->execute([$borrowCode, $userId, $bookId, $borrowDate, $dueDate]);

    // Notification
    $notif = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?,?,?,'info')");
    $notif->execute([$userId, 'ยืมหนังสือสำเร็จ', "ยืม '{$book['title']}' สำเร็จ กำหนดคืน " . date('d/m/Y', strtotime($dueDate))]);

    $db->commit();

    echo json_encode([
        'success'    => true,
        'borrow_code' => $borrowCode,
        'due_date'   => date('d/m/Y', strtotime($dueDate)),
        'message'    => 'ยืมหนังสือสำเร็จ'
    ]);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['error' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
}
