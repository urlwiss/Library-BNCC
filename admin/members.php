<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();
$flash = getFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = sanitize($_POST['action'] ?? '');
    if ($act === 'toggle') {
        $uid = intval($_POST['user_id']);
        $db->prepare("UPDATE users SET status = IF(status='active','inactive','active') WHERE id=? AND role='member'")->execute([$uid]);
        redirect('members.php', 'อัพเดทสถานะสำเร็จ');
    }
}

$search = sanitize($_GET['search'] ?? '');
$page   = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

$where  = ["u.role='member'"];
$params = [];
if ($search) { $where[] = "(u.name LIKE ? OR u.email LIKE ? OR u.student_id LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
$whereSQL = 'WHERE '.implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM users u $whereSQL");
$total->execute($params);
$totalPages = ceil($total->fetchColumn() / $perPage);

$members = $db->prepare("
    SELECT u.*,
           COUNT(CASE WHEN b.status IN ('borrowed','overdue') THEN 1 END) as active_borrows,
           COUNT(b.id) as total_borrows,
           SUM(CASE WHEN b.fine_amount > 0 AND b.fine_paid=0 THEN b.fine_amount ELSE 0 END) as unpaid_fines
    FROM users u
    LEFT JOIN borrows b ON u.id = b.user_id
    $whereSQL
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$members->execute($params);
$members = $members->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>จัดการสมาชิก - <?= SITE_NAME ?></title>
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
    <h2 style="font-size:16px;color:var(--text-secondary)">จัดการสมาชิก</h2>
  </header>
  <div class="page-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <div class="page-header">
      <div><h1>จัดการสมาชิก</h1></div>
    </div>

    <div class="filter-bar">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input class="form-control" placeholder="ค้นหาชื่อ, อีเมล, รหัส..." value="<?= htmlspecialchars($search) ?>"
               onkeyup="if(event.key==='Enter') window.location='members.php?search='+encodeURIComponent(this.value)">
      </div>
    </div>

    <div class="card">
      <table>
        <thead>
          <tr><th>รหัส</th><th>ชื่อ</th><th>อีเมล</th><th>โทร</th><th>ยืมอยู่</th><th>ยืมรวม</th><th>ค้างค่าปรับ</th><th>สถานะ</th><th>จัดการ</th></tr>
        </thead>
        <tbody>
          <?php foreach($members as $m): ?>
          <tr>
            <td style="font-family:monospace;font-size:12px;color:var(--primary)"><?= $m['student_id'] ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <div class="user-avatar" style="width:32px;height:32px;font-size:13px"><i class="fas fa-user"></i></div>
                <span style="font-size:13px;font-weight:600"><?= htmlspecialchars($m['name']) ?></span>
              </div>
            </td>
            <td style="font-size:13px;color:var(--text-secondary)"><?= htmlspecialchars($m['email']) ?></td>
            <td style="font-size:13px;color:var(--text-muted)"><?= htmlspecialchars($m['phone']??'-') ?></td>
            <td style="text-align:center">
              <span class="badge <?= $m['active_borrows']>0?'badge-warning':'badge-secondary' ?>"><?= $m['active_borrows'] ?></span>
            </td>
            <td style="text-align:center;font-size:13px"><?= $m['total_borrows'] ?></td>
            <td>
              <?php if ($m['unpaid_fines'] > 0): ?>
                <span style="color:var(--danger);font-weight:600;font-size:13px"><?= number_format($m['unpaid_fines'], 2) ?> ฿</span>
              <?php else: echo '<span style="color:var(--success)">-</span>'; endif; ?>
            </td>
            <td>
              <span class="badge <?= $m['status']==='active'?'badge-success':'badge-danger' ?>">
                <?= $m['status']==='active'?'ใช้งาน':'ระงับ' ?>
              </span>
            </td>
            <td>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="user_id" value="<?= $m['id'] ?>">
                <button class="btn btn-secondary btn-sm">
                  <i class="fas fa-<?= $m['status']==='active'?'ban':'check' ?>"></i>
                  <?= $m['status']==='active'?'ระงับ':'เปิดใช้' ?>
                </button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
      <a href="?page=<?=$i?>&search=<?=urlencode($search)?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
