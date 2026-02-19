<?php
require_once 'includes/config.php';
requireLogin();

$db = getDB();

// Stats
$totalBooks     = $db->query("SELECT COUNT(*) FROM books WHERE status='active'")->fetchColumn();
$totalBorrowed  = $db->query("SELECT COUNT(*) FROM borrows WHERE status='borrowed'")->fetchColumn();
$totalOverdue   = $db->query("SELECT COUNT(*) FROM borrows WHERE status='borrowed' AND due_date < CURDATE()")->fetchColumn();
$totalMembers   = $db->query("SELECT COUNT(*) FROM users WHERE role='member' AND status='active'")->fetchColumn();

// Update overdue
$db->exec("UPDATE borrows SET status='overdue' WHERE status='borrowed' AND due_date < CURDATE()");

// Recent borrows
$recentBorrows = $db->query("
    SELECT b.*, u.name as user_name, u.student_id, bk.title as book_title
    FROM borrows b
    JOIN users u ON b.user_id = u.id
    JOIN books bk ON b.book_id = bk.id
    ORDER BY b.created_at DESC LIMIT 8
")->fetchAll();

// My borrows if member
$myBorrows = [];
if (!isAdmin()) {
    $stmt = $db->prepare("
        SELECT b.*, bk.title, bk.author FROM borrows b
        JOIN books bk ON b.book_id = bk.id
        WHERE b.user_id = ? AND b.status IN ('borrowed','overdue')
        ORDER BY b.due_date ASC LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $myBorrows = $stmt->fetchAll();
}

// Popular books
$popularBooks = $db->query("
    SELECT bk.*, COUNT(b.id) as borrow_count, c.name as category_name
    FROM books bk
    LEFT JOIN borrows b ON bk.id = b.book_id
    LEFT JOIN categories c ON bk.category_id = c.id
    WHERE bk.status = 'active'
    GROUP BY bk.id
    ORDER BY borrow_count DESC LIMIT 5
")->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>แดชบอร์ด - <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="main-content">
  <header class="top-header">
    <button class="icon-btn mobile-menu-btn" onclick="toggleSidebar()">
      <i class="fas fa-bars"></i>
    </button>
    <div class="search-bar">
      <i class="fas fa-search"></i>
      <input type="text" placeholder="ค้นหาหนังสือ..." id="globalSearch" onkeyup="globalSearch(this.value)">
    </div>
    <div class="header-actions">
      <a href="notifications.php" class="icon-btn">
        <i class="fas fa-bell"></i>
        <?php if (getUnreadNotificationCount($_SESSION['user_id']) > 0): ?>
          <span class="notification-dot"></span>
        <?php endif; ?>
      </a>
      <a href="profile.php" class="icon-btn">
        <i class="fas fa-user"></i>
      </a>
    </div>
  </header>

  <div class="page-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>">
      <i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash['message']) ?>
    </div>
    <?php endif; ?>

    <div class="page-header">
      <div>
        <h1>สวัสดี, <?= htmlspecialchars($_SESSION['name']) ?> 👋</h1>
        <p><?= date('วันl ที่ j F Y', strtotime('now')) ?></p>
      </div>
      <?php if (isAdmin()): ?>
      <a href="admin/books.php?action=add" class="btn btn-primary">
        <i class="fas fa-plus"></i> เพิ่มหนังสือ
      </a>
      <?php else: ?>
      <a href="books.php" class="btn btn-primary">
        <i class="fas fa-search"></i> ค้นหาหนังสือ
      </a>
      <?php endif; ?>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-books"></i></div>
        <div class="stat-info">
          <div class="value"><?= number_format($totalBooks) ?></div>
          <div class="label">หนังสือทั้งหมด</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-hand-holding-heart"></i></div>
        <div class="stat-info">
          <div class="value"><?= number_format($totalBorrowed) ?></div>
          <div class="label">กำลังยืม</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon red"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-info">
          <div class="value"><?= number_format($totalOverdue) ?></div>
          <div class="label">เกินกำหนด</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-users"></i></div>
        <div class="stat-info">
          <div class="value"><?= number_format($totalMembers) ?></div>
          <div class="label">สมาชิกทั้งหมด</div>
        </div>
      </div>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px">

      <!-- Recent Borrows -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-history" style="color: var(--primary); margin-right:8px"></i>
            <?= isAdmin() ? 'รายการยืมล่าสุด' : 'หนังสือที่กำลังยืม' ?>
          </h3>
          <a href="<?= isAdmin() ? 'admin/borrows.php' : 'my-borrows.php' ?>" class="btn btn-secondary btn-sm">ดูทั้งหมด</a>
        </div>
        <table>
          <thead>
            <tr>
              <?php if (isAdmin()): ?><th>สมาชิก</th><?php endif; ?>
              <th>หนังสือ</th>
              <th>กำหนดคืน</th>
              <th>สถานะ</th>
              <?php if (isAdmin()): ?><th>จัดการ</th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php
            $rows = isAdmin() ? $recentBorrows : $myBorrows;
            if (empty($rows)):
            ?>
            <tr><td colspan="5" style="text-align:center; color: var(--text-muted); padding: 32px">ไม่มีรายการ</td></tr>
            <?php else: foreach($rows as $row):
              $isOverdue = $row['status'] === 'borrowed' && strtotime($row['due_date']) < time();
              $daysDiff  = (strtotime($row['due_date']) - time()) / 86400;
            ?>
            <tr>
              <?php if (isAdmin()): ?>
              <td>
                <div style="font-size: 13px; font-weight: 600"><?= htmlspecialchars($row['user_name']) ?></div>
                <div style="font-size: 11px; color: var(--text-muted)"><?= $row['student_id'] ?></div>
              </td>
              <?php endif; ?>
              <td>
                <div style="font-size: 13px; font-weight: 500; max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis">
                  <?= htmlspecialchars($row['book_title']) ?>
                </div>
              </td>
              <td>
                <div style="font-size: 13px"><?= date('d/m/Y', strtotime($row['due_date'])) ?></div>
                <?php if ($isOverdue): ?>
                  <div style="font-size: 11px; color: var(--danger)">เกิน <?= abs(round($daysDiff)) ?> วัน</div>
                <?php elseif ($daysDiff <= 3): ?>
                  <div style="font-size: 11px; color: var(--warning)">เหลือ <?= ceil($daysDiff) ?> วัน</div>
                <?php endif; ?>
              </td>
              <td>
                <?php
                $s = $row['status'];
                if ($isOverdue) $s = 'overdue';
                $badges = ['borrowed' => 'badge-info กำลังยืม', 'returned' => 'badge-success คืนแล้ว', 'overdue' => 'badge-danger เกินกำหนด', 'lost' => 'badge-secondary สูญหาย'];
                [$cls, $lbl] = explode(' ', $badges[$s] ?? 'badge-secondary ไม่ทราบ', 2);
                echo "<span class='badge $cls'>$lbl</span>";
                ?>
              </td>
              <?php if (isAdmin()): ?>
              <td>
                <?php if ($row['status'] === 'borrowed' || $row['status'] === 'overdue'): ?>
                <form method="POST" action="api/return.php" style="display:inline">
                  <input type="hidden" name="borrow_id" value="<?= $row['id'] ?>">
                  <button class="btn btn-success btn-sm" type="submit">
                    <i class="fas fa-undo"></i> รับคืน
                  </button>
                </form>
                <?php endif; ?>
              </td>
              <?php endif; ?>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Popular Books -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-fire" style="color: var(--warning); margin-right:8px"></i>ยอดนิยม</h3>
        </div>
        <div style="padding: 8px 0">
          <?php foreach($popularBooks as $i => $book): ?>
          <a href="books.php?id=<?= $book['id'] ?>" style="display:flex; align-items:center; gap:14px; padding: 12px 20px; text-decoration:none; transition: background 0.2s" onmouseover="this.style.background='rgba(255,255,255,0.04)'" onmouseout="this.style.background='transparent'">
            <div style="font-size: 20px; font-weight: 800; color: <?= ['#FFD700','#C0C0C0','#CD7F32','var(--text-muted)','var(--text-muted)'][$i] ?>; width: 24px; text-align: center"><?= $i+1 ?></div>
            <div class="book-cover" style="width:36px; height:50px; font-size: 18px">📚</div>
            <div style="flex:1; min-width:0">
              <div style="font-size: 13px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--text-primary)"><?= htmlspecialchars($book['title']) ?></div>
              <div style="font-size: 11px; color: var(--text-secondary)"><?= htmlspecialchars($book['author']) ?></div>
              <div style="font-size: 11px; color: var(--text-muted)"><?= $book['borrow_count'] ?> ครั้ง</div>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
}

function globalSearch(q) {
  if (q.length > 2) {
    window.location.href = 'books.php?search=' + encodeURIComponent(q);
  }
}
</script>
</body>
</html>
