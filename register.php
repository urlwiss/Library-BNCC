<?php
// register.php
require_once 'includes/config.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = sanitize($_POST['name'] ?? '');
    $studentId = sanitize($_POST['student_id'] ?? '');
    $email     = sanitize($_POST['email'] ?? '');
    $phone     = sanitize($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm'] ?? '';

    if (!$name || !$studentId || !$email || !$password) {
        $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } elseif ($password !== $confirm) {
        $error = 'รหัสผ่านไม่ตรงกัน';
    } elseif (strlen($password) < 6) {
        $error = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    } else {
        $db = getDB();
        $check = $db->prepare("SELECT id FROM users WHERE email=? OR student_id=?");
        $check->execute([$email, $studentId]);
        if ($check->fetch()) {
            $error = 'อีเมลหรือรหัสนักศึกษานี้ถูกใช้งานแล้ว';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (student_id,name,email,phone,password,role) VALUES (?,?,?,?,?,'member')");
            $stmt->execute([$studentId, $name, $email, $phone, $hash]);
            redirect('login.php', 'สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบ');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>สมัครสมาชิก - <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
<style>
.reg-page { min-height:100vh; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#1a1a2e,#16213e,#0f3460); padding:20px; }
.reg-card { background:rgba(255,255,255,0.05); backdrop-filter:blur(20px); border:1px solid rgba(255,255,255,0.1); border-radius:24px; padding:40px; width:100%; max-width:520px; }
.reg-logo { text-align:center; margin-bottom:28px; }
.reg-logo .icon { width:56px; height:56px; background:linear-gradient(135deg,#e94560,#0f3460); border-radius:16px; display:flex; align-items:center; justify-content:center; margin:0 auto 12px; font-size:24px; color:white; }
.reg-logo h1 { font-family:'Playfair Display',serif; color:white; font-size:24px; margin:0; }
.form-group label { display:block; color:rgba(255,255,255,0.7); font-size:12px; font-weight:600; margin-bottom:6px; text-transform:uppercase; letter-spacing:0.5px; }
.form-group input { width:100%; padding:12px 14px; background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.15); border-radius:10px; color:white; font-size:14px; font-family:'Sarabun',sans-serif; transition:all 0.3s; box-sizing:border-box; }
.form-group input:focus { outline:none; border-color:#e94560; }
.form-group input::placeholder { color:rgba(255,255,255,0.3); }
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.btn-reg { width:100%; padding:14px; background:linear-gradient(135deg,#e94560,#c0392b); border:none; border-radius:12px; color:white; font-size:15px; font-weight:600; font-family:'Sarabun',sans-serif; cursor:pointer; margin-top:8px; transition:all 0.3s; }
.btn-reg:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(233,69,96,0.5); }
.err { background:rgba(233,69,96,0.15); border:1px solid rgba(233,69,96,0.4); color:#ff6b6b; padding:12px 16px; border-radius:10px; font-size:14px; margin-bottom:16px; }
.login-link { text-align:center; margin-top:20px; padding-top:20px; border-top:1px solid rgba(255,255,255,0.08); }
.login-link a { color:rgba(255,255,255,0.5); font-size:14px; text-decoration:none; }
.login-link a span { color:#e94560; font-weight:600; }
</style>
</head>
<body>
<div class="reg-page">
  <div class="reg-card">
    <div class="reg-logo">
      <div class="icon"><i class="fas fa-user-plus"></i></div>
      <h1>สมัครสมาชิก</h1>
    </div>
    <?php if ($error): ?>
    <div class="err"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="form-grid">
        <div class="form-group" style="grid-column:1/-1">
          <label>ชื่อ-นามสกุล *</label>
          <input type="text" name="name" placeholder="สมชาย ใจดี" required>
        </div>
        <div class="form-group">
          <label>รหัสนักศึกษา *</label>
          <input type="text" name="student_id" placeholder="STD001" required>
        </div>
        <div class="form-group">
          <label>เบอร์โทร</label>
          <input type="text" name="phone" placeholder="08x-xxx-xxxx">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>อีเมล *</label>
          <input type="email" name="email" placeholder="your@email.com" required>
        </div>
        <div class="form-group">
          <label>รหัสผ่าน *</label>
          <input type="password" name="password" placeholder="อย่างน้อย 6 ตัว" required>
        </div>
        <div class="form-group">
          <label>ยืนยันรหัสผ่าน *</label>
          <input type="password" name="confirm" placeholder="กรอกซ้ำ" required>
        </div>
      </div>
      <button type="submit" class="btn-reg"><i class="fas fa-user-plus"></i> สมัครสมาชิก</button>
    </form>
    <div class="login-link">
      <a href="login.php">มีบัญชีแล้ว? <span>เข้าสู่ระบบ</span></a>
    </div>
  </div>
</div>
</body>
</html>
