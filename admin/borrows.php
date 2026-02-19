<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();

// Update overdue
$db->exec("UPDATE borrows SET status='overdue' WHERE status='borrowed' AND due_date < CURDATE()");

$search  = sanitize($_GET['search'] ?? '');
$status  = sanitize($_GET['status'] ?? '');
$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];
if ($search) {
    $where[]  = "(u.name LIKE ? OR bk.title LIKE ? OR b.borrow_code LIKE ? OR u.student_id LIKE ?)";
    $params   = array_merge($params, ["%$search%","%$search%","%$search%","%$search%"]);
}
if ($status) { $where[] = "b.status = ?"; $params[] = $status; }
$whereSQL = implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM borrows b JOIN users u ON b.user_id=u.id JOIN books bk ON b.book_id=bk.id WHERE $whereSQL");
$total->execute($params);
$totalRows  = $total->fetchColumn();
$totalPages = ceil($totalRows / $perPage);

$stmt = $db->prepare("
    SELECT b.*, u.name as user_name, u.student_id, bk.title as book_title, bk.author
    FROM borrows b
    JOIN users u ON b.user_id = u.id
    JOIN books bk ON b.book_id = bk.id
    WHERE $whereSQL
    ORDER BY b.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$borrows = $stmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>จัดการยืม-คืน - <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/sidebar.php'; ?>
<div class="main-content">
  <header class="top-header">
    <button class="icon-btn mobile-menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="fas fa-bars"></i></button>
    <h2 style="font-size:16px; color:var(--text-secondary)">รายการยืม-คืน</h2>
  </header>
  <div class="page-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <div class="page-header">
      <div><h1>จัดการการยืม-คืน</h1><p>พบ <?= number_format($totalRows) ?> รายการ</p></div>
      <button class="btn btn-primary" onclick="document.getElementById('addBorrowModal').classList.add('active')">
        <i class="fas fa-plus"></i> เพิ่มการยืม
      </button>
    </div>

    <div class="filter-bar">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input class="form-control" type="text" placeholder="ค้นหา ชื่อ, หนังสือ, รหัส..." value="<?= htmlspecialchars($search) ?>" onkeyup="if(event.key==='Enter') doFilter()">
      </div>
      <select class="form-control" style="width:auto" id="statusFilter" onchange="doFilter()">
        <option value="">สถานะทั้งหมด</option>
        <option value="borrowed" <?= $status==='borrowed'?'selected':'' ?>>กำลังยืม</option>
        <option value="returned" <?= $status==='returned'?'selected':'' ?>>คืนแล้ว</option>
        <option value="overdue"  <?= $status==='overdue' ?'selected':'' ?>>เกินกำหนด</option>
      </select>
    </div>

    <div class="card">
      <table>
        <thead>
          <tr><th>รหัส</th><th>สมาชิก</th><th>หนังสือ</th><th>วันยืม</th><th>กำหนดคืน</th><th>ค่าปรับ</th><th>สถานะ</th><th>จัดการ</th></tr>
        </thead>
        <tbody>
          <?php if (empty($borrows)): ?>
          <tr><td colspan="8"><div class="empty-state"><i class="fas fa-clipboard-list"></i><h3>ไม่มีรายการ</h3></div></td></tr>
          <?php else: foreach($borrows as $b):
            $isOverdue = ($b['status'] === 'borrowed') && strtotime($b['due_date']) < time();
            $daysDiff  = round((time() - strtotime($b['due_date'])) / 86400);
          ?>
          <tr>
            <td><span style="font-family:monospace; font-size:12px; color:var(--primary)"><?= $b['borrow_code'] ?></span></td>
            <td>
              <div style="font-size:13px; font-weight:600"><?= htmlspecialchars($b['user_name']) ?></div>
              <div style="font-size:11px; color:var(--text-muted)"><?= $b['student_id'] ?></div>
            </td>
            <td>
              <div style="font-size:13px; font-weight:500; max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap"><?= htmlspecialchars($b['book_title']) ?></div>
              <div style="font-size:11px; color:var(--text-muted)"><?= htmlspecialchars($b['author']) ?></div>
            </td>
            <td style="font-size:13px"><?= date('d/m/Y', strtotime($b['borrow_date'])) ?></td>
            <td style="font-size:13px; color: <?= $isOverdue?'var(--danger)':'var(--text-primary)' ?>">
              <?= date('d/m/Y', strtotime($b['due_date'])) ?>
              <?php if ($isOverdue): ?><br><small>เกิน <?= $daysDiff ?> วัน</small><?php endif; ?>
            </td>
            <td>
              <?php if ($b['fine_amount'] > 0): ?>
                <span style="color: <?= $b['fine_paid']?'var(--success)':'var(--danger)' ?>; font-weight:600; font-size:13px">
                  <?= number_format($b['fine_amount'], 2) ?> ฿
                </span>
              <?php else: echo '-'; endif; ?>
            </td>
            <td>
              <?php
              $s = $isOverdue ? 'overdue' : $b['status'];
              $badges = ['borrowed'=>['badge-info','กำลังยืม'],'returned'=>['badge-success','คืนแล้ว'],'overdue'=>['badge-danger','เกินกำหนด'],'lost'=>['badge-secondary','สูญหาย']];
              [$cls,$lbl] = $badges[$s]??['badge-secondary','ไม่ทราบ'];
              echo "<span class='badge $cls'>$lbl</span>";
              ?>
            </td>
            <td>
              <?php if ($b['status'] === 'borrowed' || $b['status'] === 'overdue'): ?>
              <form method="POST" action="../api/return.php" style="display:inline" onsubmit="return confirm('ยืนยันรับคืนหนังสือ?')">
                <input type="hidden" name="borrow_id" value="<?= $b['id'] ?>">
                <button class="btn btn-success btn-sm"><i class="fas fa-undo"></i> รับคืน</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
      <a href="?page=<?=$i?>&search=<?=urlencode($search)?>&status=<?=$status?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Add Borrow Modal -->
<div class="modal-overlay" id="addBorrowModal">
  <div class="modal">
    <div class="modal-header">
      <h3><i class="fas fa-plus-circle" style="color:var(--primary);margin-right:8px"></i>เพิ่มรายการยืม</h3>
      <button class="modal-close" onclick="document.getElementById('addBorrowModal').classList.remove('active')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST" action="../api/admin-borrow.php">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">รหัสนักศึกษา / อีเมล</label>
          <input type="text" name="student_id" class="form-control" placeholder="เช่น STD001" required>
        </div>
        <div class="form-group">
          <label class="form-label">ISBN / ชื่อหนังสือ</label>
          <input type="text" name="book_search" class="form-control" placeholder="เช่น 9789740336921" required>
        </div>
        <div class="form-group">
          <label class="form-label">จำนวนวันยืม (สูงสุด <?= MAX_BORROW_DAYS ?> วัน)</label>
          <input type="number" name="days" class="form-control" value="<?= MAX_BORROW_DAYS ?>" min="1" max="<?= MAX_BORROW_DAYS ?>">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('addBorrowModal').classList.remove('active')">ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> บันทึก</button>
      </div>
    </form>
  </div>
</div>

<script>
function doFilter() {
  const s = document.querySelector('.search-box input').value;
  const st = document.getElementById('statusFilter').value;
  window.location.href = `borrows.php?search=${encodeURIComponent(s)}&status=${st}`;
}
document.getElementById('addBorrowModal').addEventListener('click', function(e){ if(e.target===this) this.classList.remove('active'); });
</script>
</body>
</html>
