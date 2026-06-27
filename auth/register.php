<?php
require_once '../config/database.php';
redirectIfLoggedIn();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = clean($_POST['name'] ?? '');
    $username = clean($_POST['username'] ?? '');
    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($username) || empty($email) || empty($password)) {
        $error = 'Semua field wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $pdo = getDB();

        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $check->execute([$email, $username]);
        if ($check->fetch()) {
            $error = 'Email atau username sudah digunakan.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO users (name, username, email, password) VALUES (?, ?, ?, ?)")
                ->execute([$name, $username, $email, $hashed]);
            $userId = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO streaks (user_id) VALUES (?)")->execute([$userId]);
            $success = 'Akun berhasil dibuat! Silakan login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar — HabitFlow</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Poppins',sans-serif;background:#F8F9FD;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.bg-decor{position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;overflow:hidden;z-index:0}
.blob{position:absolute;border-radius:50%;filter:blur(80px);opacity:.35}
.blob-1{width:400px;height:400px;background:#B8F2C8;top:-100px;right:-100px}
.blob-2{width:300px;height:300px;background:#B8AEFF;bottom:-80px;left:-80px}
.card{background:#fff;border-radius:28px;padding:36px 40px;width:100%;max-width:440px;box-shadow:0 20px 60px rgba(139,124,246,.12);position:relative;z-index:1;animation:slideUp .4s ease}
@keyframes slideUp{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}
.logo{text-align:center;margin-bottom:24px}
.logo-icon{font-size:36px;margin-bottom:6px}
.logo h1{font-size:22px;font-weight:700;color:#8B7CF6}
.title{font-size:18px;font-weight:600;color:#2D3436;margin-bottom:4px}
.subtitle{font-size:13px;color:#aaa;margin-bottom:20px}
.alert{padding:12px 16px;border-radius:12px;font-size:13px;margin-bottom:16px}
.alert-error{background:#ffeded;color:#c0392b}
.alert-success{background:#edfff4;color:#27ae60}
.form-group{margin-bottom:14px}
label{display:block;font-size:12px;font-weight:500;color:#666;margin-bottom:5px}
.input-wrap{position:relative}
.input-wrap i{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#bbb;font-size:13px}
input[type=email],input[type=password],input[type=text]{width:100%;padding:11px 14px 11px 38px;border:1.5px solid #eee;border-radius:13px;font-family:'Poppins',sans-serif;font-size:13px;color:#2D3436;background:#fafafa;outline:none;transition:border-color .2s}
input:focus{border-color:#8B7CF6;background:#fff}
.btn-primary{width:100%;background:#8B7CF6;color:#fff;border:none;border-radius:13px;padding:13px;font-family:'Poppins',sans-serif;font-size:14px;font-weight:600;cursor:pointer;transition:all .2s;margin-top:6px}
.btn-primary:hover{background:#7a6ce0;transform:translateY(-1px);box-shadow:0 8px 24px rgba(139,124,246,.4)}
.login-link{text-align:center;font-size:13px;color:#888;margin-top:16px}
.login-link a{color:#8B7CF6;font-weight:600;text-decoration:none}
.strength-bar{height:4px;border-radius:4px;background:#eee;margin-top:6px;overflow:hidden}
.strength-fill{height:100%;border-radius:4px;transition:all .3s;width:0}
</style>
</head>
<body>
<div class="bg-decor"><div class="blob blob-1"></div><div class="blob blob-2"></div></div>
<div class="card">
  <div class="logo">
    <div class="logo-icon">⚡</div>
    <h1>HabitFlow</h1>
  </div>
  <div class="title">Buat Akun Baru</div>
  <div class="subtitle">Mulai perjalanan kebiasaanmu hari ini</div>

  <?php if ($error): ?><div class="alert alert-error"><i class="fa fa-circle-exclamation"></i> <?= $error ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><i class="fa fa-circle-check"></i> <?= $success ?> <a href="login.php">Login sekarang →</a></div><?php endif; ?>

  <form method="POST" novalidate>
    <div class="form-group">
      <label>Nama Lengkap</label>
      <div class="input-wrap">
        <i class="fa fa-user"></i>
        <input type="text" name="name" placeholder="Nama lengkap kamu" value="<?= clean($_POST['name'] ?? '') ?>" required>
      </div>
    </div>
    <div class="form-group">
      <label>Username</label>
      <div class="input-wrap">
        <i class="fa fa-at"></i>
        <input type="text" name="username" placeholder="username unik" value="<?= clean($_POST['username'] ?? '') ?>" required>
      </div>
    </div>
    <div class="form-group">
      <label>Email</label>
      <div class="input-wrap">
        <i class="fa fa-envelope"></i>
        <input type="email" name="email" placeholder="email@kamu.com" value="<?= clean($_POST['email'] ?? '') ?>" required>
      </div>
    </div>
    <div class="form-group">
      <label>Password</label>
      <div class="input-wrap">
        <i class="fa fa-lock"></i>
        <input type="password" name="password" id="pwInput" placeholder="Minimal 6 karakter" required oninput="checkStrength(this.value)">
      </div>
      <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
    </div>
    <div class="form-group">
      <label>Konfirmasi Password</label>
      <div class="input-wrap">
        <i class="fa fa-shield"></i>
        <input type="password" name="confirm_password" placeholder="Ulangi password" required>
      </div>
    </div>
    <button type="submit" class="btn-primary">Daftar Sekarang <i class="fa fa-arrow-right"></i></button>
  </form>
  <div class="login-link">Sudah punya akun? <a href="login.php">Masuk di sini</a></div>
</div>
<script>
function checkStrength(val){
  var fill=document.getElementById('strengthFill');
  var len=val.length;
  if(len===0){fill.style.width='0';fill.style.background=''}
  else if(len<6){fill.style.width='30%';fill.style.background='#e24b4a'}
  else if(len<10){fill.style.width='60%';fill.style.background='#FFD6A5'}
  else{fill.style.width='100%';fill.style.background='#B8F2C8'}
}
</script>
</body>
</html>
