<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();
$action = sanitize($_GET['action'] ?? '');
$id     = intval($_GET['id'] ?? 0);
$flash  = getFlash();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = sanitize($_POST['action'] ?? '');

    if ($act === 'add' || $act === 'edit') {
        $data = [
            sanitize($_POST['title']),
            sanitize($_POST['author']),
            sanitize($_POST['isbn'] ?? ''),
            sanitize($_POST['publisher'] ?? ''),
            intval($_POST['year'] ?? 0) ?: null,
            intval($_POST['category_id'] ?? 0) ?: null,
            intval($_POST['total_copies'] ?? 1),
            sanitize($_POST['description'] ?? ''),
            sanitize($_POST['location'] ?? ''),
        ];
        if ($act === 'add') {
            $stmt = $db->prepare("INSERT INTO books (title,author,isbn,publisher,year,category_id,total_copies,available_copies,description,location) VALUES (?,?,?,?,?,?,?,?+0,?,?)");
            $stmt->execute($data);
            redirect('books.php', 'เพิ่มหนังสือสำเร็จ');
        } else {
            $copies = intval($_POST['total_copies']);
            $stmt = $db->prepare("UPDATE books SET title=?,author=?,isbn=?,publisher=?,year=?,category_id=?,total_copies=?,description=?,location=? WHERE id=?");
            $stmt->execute(array_merge($data, [intval($_POST['book_id'])]));
            redirect('books.php', 'แก้ไขหนังสือสำเร็จ');
        }
    }
    if ($act === 'delete') {
        $db->prepare("UPDATE books SET status='inactive' WHERE id=?")->execute([intval($_POST['book_id'])]);
        redirect('books.php', 'ลบหนังสือสำเร็จ');
    }
}

$search = sanitize($_GET['search'] ?? '');
$catFilter = intval($_GET['category'] ?? 0);
$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$offset  = ($page - 1) * $perPage;

$where  = ["bk.status='active'"];
$params = [];
if ($search) { $where[] = "(bk.title LIKE ? OR bk.author LIKE ? OR bk.isbn LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
if ($catFilter) { $where[] = "bk.category_id=?"; $params[] = $catFilter; }
$whereSQL = 'WHERE '.implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM books bk $whereSQL");
$total->execute($params);
$totalPages = ceil($total->fetchColumn() / $perPage);

$books = $db->prepare("SELECT bk.*, c.name as cat_name FROM books bk LEFT JOIN categories c ON bk.category_id=c.id $whereSQL ORDER BY bk.title LIMIT $perPage OFFSET $offset");
$books->execute($params);
$books = $books->fetchAll();

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$editBook = null;
if ($action === 'edit' && $id) {
    $stmt = $db->prepare("SELECT * FROM books WHERE id=?");
    $stmt->execute([$id]);
    $editBook = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>จัดการหนังสือ - <?= SITE_NAME ?></title>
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
    <h2 style="font-size:16px;color:var(--text-secondary)">จัดการหนังสือ</h2>
  </header>
  <div class="page-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <div class="page-header">
      <div><h1>จัดการหนังสือ</h1><p>เพิ่ม แก้ไข ลบหนังสือในระบบ</p></div>
      <button class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> เพิ่มหนังสือ</button>
    </div>

    <div class="filter-bar">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input class="form-control" placeholder="ค้นหาชื่อ, ผู้แต่ง, ISBN..." value="<?= htmlspecialchars($search) ?>"
               onkeyup="if(event.key==='Enter') window.location='books.php?search='+encodeURIComponent(this.value)">
      </div>
      <select class="form-control" style="width:auto" onchange="window.location='books.php?search=<?=urlencode($search)?>&category='+this.value">
        <option value="0">ทุกหมวดหมู่</option>
        <?php foreach($categories as $c): ?>
        <option value="<?=$c['id']?>" <?=$catFilter===$c['id']?'selected':''?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="card">
      <table>
        <thead>
          <tr><th>ISBN</th><th>ชื่อหนังสือ</th><th>ผู้แต่ง</th><th>หมวดหมู่</th><th>จำนวน</th><th>ว่าง</th><th>ตำแหน่ง</th><th>จัดการ</th></tr>
        </thead>
        <tbody>
          <?php foreach($books as $b): ?>
          <tr>
            <td style="font-family:monospace;font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($b['isbn']??'-') ?></td>
            <td>
              <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($b['title']) ?></div>
            </td>
            <td style="font-size:13px;color:var(--text-secondary)"><?= htmlspecialchars($b['author']) ?></td>
            <td><?= $b['cat_name'] ? "<span class='badge badge-info'>{$b['cat_name']}</span>" : '-' ?></td>
            <td style="text-align:center"><?= $b['total_copies'] ?></td>
            <td style="text-align:center">
              <span class="badge <?= $b['available_copies'] > 0 ? 'badge-success' : 'badge-danger' ?>"><?= $b['available_copies'] ?></span>
            </td>
            <td style="font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($b['location']??'-') ?></td>
            <td>
              <button class="btn btn-secondary btn-sm" onclick="openEditModal(<?= htmlspecialchars(json_encode($b)) ?>)">
                <i class="fas fa-edit"></i>
              </button>
              <form method="POST" style="display:inline" onsubmit="return confirm('ลบหนังสือนี้?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="book_id" value="<?= $b['id'] ?>">
                <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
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
      <a href="?page=<?=$i?>&search=<?=urlencode($search)?>&category=<?=$catFilter?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="bookModal">
  <div class="modal" style="max-width:620px">
    <div class="modal-header">
      <h3 id="modalTitle"><i class="fas fa-book" style="color:var(--primary);margin-right:8px"></i>เพิ่มหนังสือ</h3>
      <button class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" id="formAction" value="add">
      <input type="hidden" name="book_id" id="formBookId" value="">
      <div class="modal-body">
        <div class="form-grid">
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">ชื่อหนังสือ *</label>
            <input type="text" name="title" id="fTitle" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">ผู้แต่ง *</label>
            <input type="text" name="author" id="fAuthor" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">ISBN</label>
            <input type="text" name="isbn" id="fIsbn" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">สำนักพิมพ์</label>
            <input type="text" name="publisher" id="fPublisher" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">ปี พ.ศ.</label>
            <input type="number" name="year" id="fYear" class="form-control" min="2400" max="2600">
          </div>
          <div class="form-group">
            <label class="form-label">หมวดหมู่</label>
            <select name="category_id" id="fCategory" class="form-control">
              <option value="">-- เลือกหมวดหมู่ --</option>
              <?php foreach($categories as $c): ?>
              <option value="<?=$c['id']?>"><?= htmlspecialchars($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">จำนวนสำเนา</label>
            <input type="number" name="total_copies" id="fCopies" class="form-control" value="1" min="1">
          </div>
          <div class="form-group">
            <label class="form-label">ตำแหน่งชั้นวาง</label>
            <input type="text" name="location" id="fLocation" class="form-control" placeholder="เช่น A1-001">
          </div>
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">คำอธิบาย</label>
            <textarea name="description" id="fDesc" class="form-control" rows="3"></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal()">ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button>
      </div>
    </form>
  </div>
</div>

<script>
function openAddModal() {
  document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus" style="color:var(--primary);margin-right:8px"></i>เพิ่มหนังสือ';
  document.getElementById('formAction').value = 'add';
  document.getElementById('formBookId').value = '';
  ['fTitle','fAuthor','fIsbn','fPublisher','fYear','fCopies','fLocation','fDesc'].forEach(id => document.getElementById(id).value = id==='fCopies'?1:'');
  document.getElementById('fCategory').value = '';
  document.getElementById('bookModal').classList.add('active');
}
function openEditModal(book) {
  document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit" style="color:var(--primary);margin-right:8px"></i>แก้ไขหนังสือ';
  document.getElementById('formAction').value = 'edit';
  document.getElementById('formBookId').value = book.id;
  document.getElementById('fTitle').value = book.title||'';
  document.getElementById('fAuthor').value = book.author||'';
  document.getElementById('fIsbn').value = book.isbn||'';
  document.getElementById('fPublisher').value = book.publisher||'';
  document.getElementById('fYear').value = book.year||'';
  document.getElementById('fCopies').value = book.total_copies||1;
  document.getElementById('fLocation').value = book.location||'';
  document.getElementById('fDesc').value = book.description||'';
  document.getElementById('fCategory').value = book.category_id||'';
  document.getElementById('bookModal').classList.add('active');
}
function closeModal() { document.getElementById('bookModal').classList.remove('active'); }
document.getElementById('bookModal').addEventListener('click', function(e){ if(e.target===this) closeModal(); });
</script>
</body>
</html>
