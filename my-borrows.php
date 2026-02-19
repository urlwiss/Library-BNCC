<?php
require_once 'includes/config.php';
requireLogin();

$db = getDB();
$stmt = $db->prepare("
    SELECT b.*, bk.title, bk.author, bk.isbn, bk.location,
           DATEDIFF(CURDATE(), b.due_date) AS days_overdue
    FROM borrows b
    JOIN books bk ON b.book_id = bk.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$borrows = $stmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>การยืมของฉัน - <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
  <header class="top-header">
    <button class="icon-btn mobile-menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="fas fa-bars"></i></button>
    <h2 style="font-size: 16px; color: var(--text-secondary)">การยืมของฉัน</h2>
  </header>
  <div class="page-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>"><i class="fas fa-info-circle"></i> <?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <div class="page-header">
      <div><h1>ประวัติการยืมหนังสือ</h1><p>รายการยืม-คืนทั้งหมดของคุณ</p></div>
      <a href="books.php" class="btn btn-primary"><i class="fas fa-plus"></i> ยืมเพิ่ม</a>
    </div>

    <div class="card">
      <table>
        <thead>
          <tr>
            <th>รหัสยืม</th>
            <th>หนังสือ</th>
            <th>วันยืม</th>
            <th>กำหนดคืน</th>
            <th>วันคืน</th>
            <th>ค่าปรับ</th>
            <th>สถานะ</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($borrows)): ?>
          <tr><td colspan="7">
            <div class="empty-state">
              <i class="fas fa-book"></i>
              <h3>ยังไม่มีประวัติการยืม</h3>
              <p>เริ่มต้นยืมหนังสือได้เลย!</p>
              <a href="books.php" class="btn btn-primary" style="margin-top: 16px">ดูหนังสือ</a>
            </div>
          </td></tr>
          <?php else: foreach($borrows as $b):
            $isOverdue = $b['status'] === 'borrowed' && $b['days_overdue'] > 0;
          ?>
          <tr>
            <td><span style="font-family: monospace; font-size: 13px; color: var(--primary)"><?= $b['borrow_code'] ?></span></td>
            <td>
              <div style="font-weight:600; font-size: 13px"><?= htmlspecialchars($b['title']) ?></div>
              <div style="color: var(--text-muted); font-size: 12px"><?= htmlspecialchars($b['author']) ?></div>
            </td>
            <td style="font-size: 13px"><?= date('d/m/Y', strtotime($b['borrow_date'])) ?></td>
            <td style="font-size: 13px; color: <?= $isOverdue ? 'var(--danger)' : 'var(--text-primary)' ?>">
              <?= date('d/m/Y', strtotime($b['due_date'])) ?>
              <?php if ($isOverdue): ?>
                <br><small style="color: var(--danger)">เกิน <?= $b['days_overdue'] ?> วัน</small>
              <?php endif; ?>
            </td>
            <td style="font-size: 13px; color: var(--text-secondary)">
              <?= $b['return_date'] ? date('d/m/Y', strtotime($b['return_date'])) : '-' ?>
            </td>
            <td>
              <?php if ($b['fine_amount'] > 0): ?>
                <span style="color: <?= $b['fine_paid'] ? 'var(--success)' : 'var(--danger)' ?>; font-weight: 600; font-size: 13px">
                  <?= number_format($b['fine_amount'], 2) ?> ฿
                  <?= $b['fine_paid'] ? '<small>(จ่ายแล้ว)</small>' : '' ?>
                </span>
              <?php else: echo '-'; endif; ?>
            </td>
            <td>
              <?php
              $s = $b['status'];
              if ($isOverdue) $s = 'overdue';
              $badges = ['borrowed' => ['badge-info', 'กำลังยืม'], 'returned' => ['badge-success', 'คืนแล้ว'], 'overdue' => ['badge-danger', 'เกินกำหนด'], 'lost' => ['badge-secondary', 'สูญหาย']];
              [$cls, $lbl] = $badges[$s] ?? ['badge-secondary', 'ไม่ทราบ'];
              echo "<span class='badge $cls'>$lbl</span>";
              ?>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>
