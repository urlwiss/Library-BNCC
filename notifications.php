<?php
require_once 'includes/config.php';
requireLogin();

$db = getDB();
$db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$_SESSION['user_id']]);

$notifs = $db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$notifs->execute([$_SESSION['user_id']]);
$notifs = $notifs->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>การแจ้งเตือน - <?= SITE_NAME ?></title>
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
    <h2 style="font-size:16px;color:var(--text-secondary)">การแจ้งเตือน</h2>
  </header>
  <div class="page-content">
    <div class="page-header"><div><h1>การแจ้งเตือน</h1></div></div>
    <div class="card">
      <?php if (empty($notifs)): ?>
      <div class="empty-state"><i class="fas fa-bell-slash"></i><h3>ไม่มีการแจ้งเตือน</h3></div>
      <?php else: foreach($notifs as $n):
        $icons = ['info'=>'fas fa-info-circle','warning'=>'fas fa-exclamation-triangle','overdue'=>'fas fa-clock','return'=>'fas fa-undo'];
        $colors = ['info'=>'var(--info)','warning'=>'var(--warning)','overdue'=>'var(--danger)','return'=>'var(--success)'];
        $icon = $icons[$n['type']] ?? 'fas fa-bell';
        $color = $colors[$n['type']] ?? 'var(--text-secondary)';
      ?>
      <div style="display:flex;gap:14px;padding:16px 20px;border-bottom:1px solid var(--card-border)">
        <div style="width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,0.06);display:flex;align-items:center;justify-content:center;flex-shrink:0">
          <i class="<?= $icon ?>" style="color:<?= $color ?>"></i>
        </div>
        <div style="flex:1">
          <div style="font-weight:600;font-size:14px;margin-bottom:4px"><?= htmlspecialchars($n['title']) ?></div>
          <div style="font-size:13px;color:var(--text-secondary)"><?= htmlspecialchars($n['message']) ?></div>
          <div style="font-size:11px;color:var(--text-muted);margin-top:6px"><?= date('d/m/Y H:i', strtotime($n['created_at'])) ?></div>
        </div>
      </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>
</body>
</html>
