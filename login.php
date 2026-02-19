<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['name']       = $user['name'];
            $_SESSION['email']      = $user['email'];
            $_SESSION['role']       = $user['role'];
            $_SESSION['student_id'] = $user['student_id'];
            redirect('index.php', 'ยินดีต้อนรับ ' . $user['name'] . '!');
        } else {
            $error = 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
        }
    } else {
        $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>เข้าสู่ระบบ - <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
<style>
.login-page { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%); position: relative; overflow: hidden; }
.login-page::before { content: ''; position: absolute; inset: 0; background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
.login-card { background: rgba(255,255,255,0.05); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1); border-radius: 24px; padding: 48px; width: 100%; max-width: 440px; position: relative; z-index: 1; box-shadow: 0 25px 50px rgba(0,0,0,0.5); }
.login-logo { text-align: center; margin-bottom: 32px; }
.login-logo .icon { width: 72px; height: 72px; background: linear-gradient(135deg, #e94560, #0f3460); border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-size: 32px; color: white; box-shadow: 0 8px 24px rgba(233,69,96,0.4); }
.login-logo h1 { font-family: 'Playfair Display', serif; color: white; font-size: 28px; margin: 0; }
.login-logo p { color: rgba(255,255,255,0.5); font-size: 14px; margin: 4px 0 0; }
.form-group { margin-bottom: 20px; }
.form-group label { display: block; color: rgba(255,255,255,0.7); font-size: 13px; font-weight: 500; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
.form-group input { width: 100%; padding: 14px 16px; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); border-radius: 12px; color: white; font-size: 15px; font-family: 'Sarabun', sans-serif; transition: all 0.3s; box-sizing: border-box; }
.form-group input:focus { outline: none; border-color: #e94560; background: rgba(255,255,255,0.12); box-shadow: 0 0 0 3px rgba(233,69,96,0.2); }
.form-group input::placeholder { color: rgba(255,255,255,0.3); }
.btn-login { width: 100%; padding: 15px; background: linear-gradient(135deg, #e94560, #c0392b); border: none; border-radius: 12px; color: white; font-size: 16px; font-weight: 600; font-family: 'Sarabun', sans-serif; cursor: pointer; transition: all 0.3s; margin-top: 8px; }
.btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(233,69,96,0.5); }
.error-msg { background: rgba(233,69,96,0.15); border: 1px solid rgba(233,69,96,0.4); color: #ff6b6b; padding: 12px 16px; border-radius: 10px; font-size: 14px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
.demo-accounts { margin-top: 24px; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.08); }
.demo-accounts p { color: rgba(255,255,255,0.4); font-size: 12px; text-align: center; margin: 0 0 12px; text-transform: uppercase; letter-spacing: 1px; }
.demo-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.demo-item { background: rgba(255,255,255,0.05); border-radius: 8px; padding: 10px; cursor: pointer; transition: background 0.2s; border: 1px solid rgba(255,255,255,0.08); }
.demo-item:hover { background: rgba(255,255,255,0.1); }
.demo-item .role { font-size: 10px; color: #e94560; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; }
.demo-item .cred { font-size: 12px; color: rgba(255,255,255,0.6); margin-top: 2px; }
.register-link { text-align: center; margin-top: 20px; }
.register-link a { color: rgba(255,255,255,0.5); font-size: 14px; text-decoration: none; }
.register-link a span { color: #e94560; font-weight: 600; }
.register-link a:hover span { text-decoration: underline; }
</style>
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">
      <div class="icon"><i class="fas fa-book-open"></i></div>
      <h1>LibraryMS</h1>
      <p>ระบบห้องสมุดอัจฉริยะ</p>
    </div>

    <?php if ($error): ?>
    <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>

    <form method="POST" id="loginForm">
      <div class="form-group">
        <label>อีเมล</label>
        <input type="email" name="email" id="emailInput" placeholder="your@email.com" required>
      </div>
      <div class="form-group">
        <label>รหัสผ่าน</label>
        <input type="password" name="password" placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn-login"><i class="fas fa-sign-in-alt"></i> เข้าสู่ระบบ</button>
    </form>

    <div class="demo-accounts">
      <p>บัญชีทดสอบ</p>
      <div class="demo-grid">
        <div class="demo-item" onclick="fillDemo('admin@library.com')">
          <div class="role">👑 Admin</div>
          <div class="cred">admin@library.com</div>
        </div>
        <div class="demo-item" onclick="fillDemo('student001@library.com')">
          <div class="role">📚 Member</div>
          <div class="cred">student001@library.com</div>
        </div>
      </div>
    </div>

    <div class="register-link">
      <a href="register.php">ยังไม่มีบัญชี? <span>สมัครสมาชิก</span></a>
    </div>
  </div>
</div>
<script>
function fillDemo(email) {
  document.getElementById('emailInput').value = email;
  document.querySelector('input[name="password"]').value = 'password';
}
</script>
</body>
</html>
