<?php
// includes/sidebar.php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$notifCount  = isLoggedIn() ? getUnreadNotificationCount($_SESSION['user_id']) : 0;
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><i class="fas fa-book-open"></i></div>
    <h2>Library<span>MS</span></h2>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">หลัก</div>
    <a href="index.php" class="nav-item <?= $currentPage==='index'?'active':'' ?>">
      <i class="fas fa-th-large"></i> แดชบอร์ด
    </a>
    <a href="books.php" class="nav-item <?= $currentPage==='books'?'active':'' ?>">
      <i class="fas fa-book"></i> หนังสือทั้งหมด
    </a>
    <?php if (isLoggedIn()): ?>
    <a href="my-borrows.php" class="nav-item <?= $currentPage==='my-borrows'?'active':'' ?>">
      <i class="fas fa-hand-holding-heart"></i> การยืมของฉัน
    </a>
    <a href="notifications.php" class="nav-item <?= $currentPage==='notifications'?'active':'' ?>">
      <i class="fas fa-bell"></i> การแจ้งเตือน
      <?php if ($notifCount > 0): ?>
        <span class="nav-badge"><?= $notifCount ?></span>
      <?php endif; ?>
    </a>
    <?php endif; ?>

    <?php if (isAdmin()): ?>
    <div class="nav-section-label" style="margin-top:12px">จัดการระบบ</div>
    <a href="admin/borrows.php" class="nav-item <?= $currentPage==='borrows'?'active':'' ?>">
      <i class="fas fa-clipboard-list"></i> รายการยืม-คืน
    </a>
    <a href="admin/books.php" class="nav-item <?= $currentPage==='books'?'active':'' ?>">
      <i class="fas fa-book-medical"></i> จัดการหนังสือ
    </a>
    <a href="admin/members.php" class="nav-item <?= $currentPage==='members'?'active':'' ?>">
      <i class="fas fa-users"></i> จัดการสมาชิก
    </a>
    <a href="admin/reports.php" class="nav-item <?= $currentPage==='reports'?'active':'' ?>">
      <i class="fas fa-chart-bar"></i> รายงาน
    </a>
    <?php endif; ?>

    <div class="nav-section-label" style="margin-top:12px">บัญชี</div>
    <?php if (isLoggedIn()): ?>
    <a href="profile.php" class="nav-item <?= $currentPage==='profile'?'active':'' ?>">
      <i class="fas fa-user-circle"></i> โปรไฟล์
    </a>
    <a href="logout.php" class="nav-item">
      <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
    </a>
    <?php else: ?>
    <a href="login.php" class="nav-item">
      <i class="fas fa-sign-in-alt"></i> เข้าสู่ระบบ
    </a>
    <?php endif; ?>
  </nav>

  <?php if (isLoggedIn()): ?>
  <div class="sidebar-user">
    <div class="user-avatar"><i class="fas fa-user"></i></div>
    <div class="user-info">
      <div class="name"><?= htmlspecialchars($_SESSION['name']) ?></div>
      <div class="role"><?= $_SESSION['role'] === 'admin' ? '👑 Admin' : '📚 Member' ?></div>
    </div>
  </div>
  <?php endif; ?>
</aside>
