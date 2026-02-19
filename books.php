<?php
require_once 'includes/config.php';

$db = getDB();

$search   = sanitize($_GET['search'] ?? '');
$category = intval($_GET['category'] ?? 0);
$page     = max(1, intval($_GET['page'] ?? 1));
$perPage  = 12;
$offset   = ($page - 1) * $perPage;

// Build query
$where = ["bk.status = 'active'"];
$params = [];
if ($search) {
    $where[] = "(bk.title LIKE ? OR bk.author LIKE ? OR bk.isbn LIKE ?)";
    $params  = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($category) {
    $where[] = "bk.category_id = ?";
    $params[] = $category;
}
$whereSQL = 'WHERE ' . implode(' AND ', $where);

$total     = $db->prepare("SELECT COUNT(*) FROM books bk $whereSQL");
$total->execute($params);
$totalBooks = $total->fetchColumn();
$totalPages = ceil($totalBooks / $perPage);

$stmt = $db->prepare("
    SELECT bk.*, c.name as category_name, c.color as category_color
    FROM books bk
    LEFT JOIN categories c ON bk.category_id = c.id
    $whereSQL
    ORDER BY bk.title ASC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$books = $stmt->fetchAll();

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Single book detail
$bookDetail = null;
if (isset($_GET['id']) && intval($_GET['id'])) {
    $s = $db->prepare("SELECT bk.*, c.name as category_name FROM books bk LEFT JOIN categories c ON bk.category_id = c.id WHERE bk.id = ?");
    $s->execute([intval($_GET['id'])]);
    $bookDetail = $s->fetch();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>หนังสือ - <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="main-content">
  <header class="top-header">
    <button class="icon-btn mobile-menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">
      <i class="fas fa-bars"></i>
    </button>
    <div class="search-bar">
      <i class="fas fa-search"></i>
      <input type="text" placeholder="ค้นหาหนังสือ..." value="<?= htmlspecialchars($search) ?>"
             onkeyup="if(event.key==='Enter') window.location='books.php?search='+encodeURIComponent(this.value)">
    </div>
    <div class="header-actions">
      <?php if (isLoggedIn()): ?>
      <a href="notifications.php" class="icon-btn"><i class="fas fa-bell"></i></a>
      <?php else: ?>
      <a href="login.php" class="btn btn-primary btn-sm"><i class="fas fa-sign-in-alt"></i> เข้าสู่ระบบ</a>
      <?php endif; ?>
    </div>
  </header>

  <div class="page-content">
    <div class="page-header">
      <div>
        <h1>หนังสือทั้งหมด</h1>
        <p>พบ <?= number_format($totalBooks) ?> รายการ</p>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input class="form-control" type="text" placeholder="ค้นหาชื่อ, ผู้แต่ง, ISBN..."
               value="<?= htmlspecialchars($search) ?>"
               onkeyup="if(event.key==='Enter') doSearch(this.value)">
      </div>
      <select class="form-control" style="width:auto; min-width:160px" onchange="filterCategory(this.value)">
        <option value="0">หมวดหมู่ทั้งหมด</option>
        <?php foreach($categories as $cat): ?>
        <option value="<?= $cat['id'] ?>" <?= $category === $cat['id'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($cat['name']) ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Books Grid -->
    <?php if (empty($books)): ?>
    <div class="empty-state">
      <i class="fas fa-search"></i>
      <h3>ไม่พบหนังสือ</h3>
      <p>ลองค้นหาด้วยคำอื่น หรือเปลี่ยนหมวดหมู่</p>
    </div>
    <?php else: ?>
    <div class="books-grid">
      <?php foreach($books as $book): ?>
      <div class="book-card" onclick="showBook(<?= $book['id'] ?>)">
        <div class="book-card-cover">
          <?php
          $emojis = ['📚','📖','📗','📘','📙','📕','🔬','🌍','💡','🎨'];
          echo $emojis[$book['id'] % count($emojis)];
          ?>
          <?php if ($book['available_copies'] <= 0): ?>
          <div style="position:absolute; top:8px; right:8px; background: rgba(248,81,73,0.9); color: white; font-size: 10px; padding: 3px 8px; border-radius: 6px; font-weight: 700">หมด</div>
          <?php endif; ?>
        </div>
        <div class="book-card-body">
          <div class="book-card-title"><?= htmlspecialchars($book['title']) ?></div>
          <div class="book-card-author"><i class="fas fa-user-edit" style="font-size:11px"></i> <?= htmlspecialchars($book['author']) ?></div>
          <div class="book-card-footer">
            <span class="availability <?= $book['available_copies'] > 0 ? 'available' : 'unavailable' ?>">
              <i class="fas fa-circle" style="font-size: 8px"></i>
              <?= $book['available_copies'] > 0 ? "ว่าง {$book['available_copies']}" : 'ไม่ว่าง' ?>
            </span>
            <?php if ($book['category_name']): ?>
            <span style="font-size: 11px; color: var(--text-muted)"><?= htmlspecialchars($book['category_name']) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <?php for($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
      <a href="?page=<?=$i?>&search=<?=urlencode($search)?>&category=<?=$category?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Book Detail Modal -->
<div class="modal-overlay" id="bookModal">
  <div class="modal" style="max-width: 580px">
    <div class="modal-header">
      <h3 id="modalTitle">รายละเอียดหนังสือ</h3>
      <button class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body" id="modalBody">
      <div style="text-align:center; padding: 32px"><i class="fas fa-spinner fa-spin" style="font-size: 32px; color: var(--primary)"></i></div>
    </div>
  </div>
</div>

<script>
function doSearch(val) {
  window.location.href = 'books.php?search=' + encodeURIComponent(val) + '&category=<?= $category ?>';
}
function filterCategory(val) {
  window.location.href = 'books.php?search=<?= urlencode($search) ?>&category=' + val;
}
function showBook(id) {
  document.getElementById('bookModal').classList.add('active');
  fetch('api/book-detail.php?id=' + id)
    .then(r => r.json())
    .then(data => {
      if (data.error) { document.getElementById('modalBody').innerHTML = '<p>เกิดข้อผิดพลาด</p>'; return; }
      const b = data.book;
      const canBorrow = <?= isLoggedIn() ? 'true' : 'false' ?>;
      document.getElementById('modalTitle').textContent = b.title;
      document.getElementById('modalBody').innerHTML = `
        <div style="display:flex; gap: 20px; margin-bottom: 20px">
          <div style="width:80px; height:110px; background: linear-gradient(135deg, #1e3a5f, #0f3460); border-radius:10px; display:flex; align-items:center; justify:center; font-size:40px; flex-shrink:0; align-items:center; justify-content:center">📚</div>
          <div>
            <h2 style="font-size: 20px; margin-bottom: 4px">${escHtml(b.title)}</h2>
            <p style="color: var(--text-secondary); margin-bottom: 12px"><i class="fas fa-user-edit"></i> ${escHtml(b.author)}</p>
            <div style="display:flex; gap:8px; flex-wrap:wrap">
              ${b.category_name ? `<span class="badge badge-info">${escHtml(b.category_name)}</span>` : ''}
              ${b.year ? `<span class="badge badge-secondary"><i class="fas fa-calendar"></i> ${b.year}</span>` : ''}
              <span class="badge ${b.available_copies > 0 ? 'badge-success' : 'badge-danger'}">
                <i class="fas fa-book"></i> ว่าง ${b.available_copies}/${b.total_copies}
              </span>
            </div>
          </div>
        </div>
        ${b.description ? `<p style="color: var(--text-secondary); font-size: 14px; margin-bottom: 16px; line-height: 1.8">${escHtml(b.description)}</p>` : ''}
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px; font-size: 13px">
          ${b.isbn ? `<div><span style="color:var(--text-muted)">ISBN:</span> ${escHtml(b.isbn)}</div>` : ''}
          ${b.publisher ? `<div><span style="color:var(--text-muted)">สำนักพิมพ์:</span> ${escHtml(b.publisher)}</div>` : ''}
          ${b.location ? `<div><span style="color:var(--text-muted)">ตำแหน่ง:</span> ${escHtml(b.location)}</div>` : ''}
        </div>
        ${canBorrow && b.available_copies > 0 ? `
          <form onsubmit="borrowBook(event, ${b.id})">
            <button type="submit" class="btn btn-primary" style="width:100%">
              <i class="fas fa-hand-holding-heart"></i> ยืมหนังสือเล่มนี้
            </button>
          </form>
        ` : (!canBorrow ? `
          <a href="login.php" class="btn btn-secondary" style="width:100%; justify-content:center">
            <i class="fas fa-sign-in-alt"></i> เข้าสู่ระบบเพื่อยืม
          </a>
        ` : `<div class="alert alert-danger" style="margin:0"><i class="fas fa-times-circle"></i> หนังสือเล่มนี้ถูกยืมออกทั้งหมด</div>`)}
      `;
    });
}
function closeModal() {
  document.getElementById('bookModal').classList.remove('active');
}
function escHtml(str) {
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function borrowBook(e, bookId) {
  e.preventDefault();
  if (!confirm('ต้องการยืมหนังสือเล่มนี้?')) return;
  fetch('api/borrow.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'book_id=' + bookId
  }).then(r => r.json()).then(data => {
    if (data.success) {
      alert('✅ ยืมหนังสือสำเร็จ!\nรหัส: ' + data.borrow_code + '\nกำหนดคืน: ' + data.due_date);
      closeModal();
      location.reload();
    } else {
      alert('❌ ' + data.error);
    }
  });
}
document.getElementById('bookModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>
</body>
</html>
