<?php
require_once '../includes/config.php';
requireAdmin();
$db = getDB();

$monthlyBorrows = $db->query("
    SELECT DATE_FORMAT(borrow_date,'%Y-%m') as month,
           COUNT(*) as count,
           SUM(fine_amount) as fines
    FROM borrows
    WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY month ORDER BY month
")->fetchAll();

$topBooks = $db->query("
    SELECT bk.title, bk.author, COUNT(b.id) as borrows
    FROM books bk
    LEFT JOIN borrows b ON bk.id=b.book_id
    GROUP BY bk.id ORDER BY borrows DESC LIMIT 10
")->fetchAll();

$overdueFines = $db->query("SELECT SUM(fine_amount) as total, SUM(CASE WHEN fine_paid=1 THEN fine_amount ELSE 0 END) as paid FROM borrows WHERE fine_amount > 0")->fetch();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>รายงาน - <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="../css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
</head>
<body>
<?php include '../includes/sidebar.php'; ?>
<div class="main-content">
  <header class="top-header">
    <button class="icon-btn mobile-menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="fas fa-bars"></i></button>
    <h2 style="font-size:16px;color:var(--text-secondary)">รายงาน</h2>
  </header>
  <div class="page-content">
    <div class="page-header"><div><h1>รายงานและสถิติ</h1></div></div>

    <div class="stats-grid" style="margin-bottom:24px">
      <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-coins"></i></div>
        <div class="stat-info">
          <div class="value"><?= number_format($overdueFines['total'] ?? 0, 0) ?> ฿</div>
          <div class="label">ค่าปรับรวม</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
          <div class="value"><?= number_format($overdueFines['paid'] ?? 0, 0) ?> ฿</div>
          <div class="label">รับค่าปรับแล้ว</div>
        </div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px">
      <div class="card">
        <div class="card-header"><h3>📊 การยืมรายเดือน</h3></div>
        <div class="card-body">
          <canvas id="borrowChart" height="120"></canvas>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h3>🔥 หนังสือยอดนิยม Top 10</h3></div>
        <div style="padding:4px 0">
          <?php foreach($topBooks as $i=>$b): ?>
          <div style="display:flex;align-items:center;gap:12px;padding:10px 20px;border-bottom:1px solid var(--card-border)">
            <span style="font-size:16px;font-weight:800;color:<?= ['#FFD700','#C0C0C0','#CD7F32','var(--text-muted)','var(--text-muted)','var(--text-muted)','var(--text-muted)','var(--text-muted)','var(--text-muted)','var(--text-muted)'][$i] ?>;width:20px"><?= $i+1 ?></span>
            <div style="flex:1;min-width:0">
              <div style="font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($b['title']) ?></div>
              <div style="font-size:11px;color:var(--text-muted)"><?= $b['borrows'] ?> ครั้ง</div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
const ctx = document.getElementById('borrowChart').getContext('2d');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($monthlyBorrows,'month')) ?>,
    datasets: [{
      label: 'จำนวนยืม',
      data: <?= json_encode(array_column($monthlyBorrows,'count')) ?>,
      backgroundColor: 'rgba(233,69,96,0.6)',
      borderColor: '#e94560',
      borderWidth: 2,
      borderRadius: 6,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#8b949e' } },
      y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#8b949e' } }
    }
  }
});
</script>
</body>
</html>
