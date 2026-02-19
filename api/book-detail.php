<?php
// api/book-detail.php
require_once '../includes/config.php';
header('Content-Type: application/json');

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['error' => 'Invalid ID']); exit; }

$db   = getDB();
$stmt = $db->prepare("SELECT bk.*, c.name as category_name FROM books bk LEFT JOIN categories c ON bk.category_id = c.id WHERE bk.id = ?");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) { echo json_encode(['error' => 'Book not found']); exit; }

echo json_encode(['book' => $book]);
