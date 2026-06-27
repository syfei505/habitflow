<?php
require_once '../config/database.php';
redirectIfLoggedIn();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_start();
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['user_photo']= $user['photo'];

            if ($remember) {
                $token = bin2hex(random_bytes(32));
                setcookie('remember_token', $token, time() + SESSION_LIFETIME, '/');
            }

            redirect('/dashboard/home.php');
        } else {
            $error = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — HabitFlow</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Poppins',sans-serif;background:#F8F9FD;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.bg-decor{position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;overflow:hidden;z-index:0}
.blob{position:absolute;border-radius:50%;filter:blur(80px);opacity:.35}
.blob-1{width:400px;height:400px;background:#B8AEFF;top:-100px;left:-100px}
.blob-2{width:300px;height:300px;background:#F8A5C2;bottom:-80px;right:-80px}
.blob-3{width:250px;height:250px;background:#A7D8FF;top:50%;left:60%}
.card{background:#fff;border-radius:28px;padding:40px;width:100%;max-width:420px;box-shadow:0 20px 60px rgba(139,124,246,.12);position:relative;z-index:1;animation:slideUp .4s ease}
@keyframes slideUp{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}
.logo{text-align:center;margin-bottom:28px}
.logo-icon{font-size:40px;margin-bottom:8px}
.logo h1{font-size:24px;font-weight:700;color:#8B7CF6}
.logo p{font-size:13px;color:#aaa;margin-top:2px}
.title{font-size:20px;font-weight:600;color:#2D3436;margin-bottom:4px}
.subtitle{font-size:13px;color:#aaa;margin-bottom:24px}
.alert{padding:12px 16px;border-radius:12px;font-size:13px;margin-bottom:16px}
.alert-error{background:#ffeded;color:#c0392b;border:1px solid #ffc0c0}
.alert-success{background:#edfff4;color:#27ae60;border:1px solid #a8f0c4}
.form-group{margin-bottom:16px}
label{display:block;font-size:12px;font-weight:500;color:#666;margin-bottom:6px}
.input-wrap{position:relative}
.input-wrap i{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#bbb;font-size:14px}
input[type=email],input[type=password],input[type=text]{width:100%;padding:12px 14px 12px 40px;border:1.5px solid #eee;border-radius:14px;font-family:'Poppins',sans-serif;font-size:14px;color:#2D3436;background:#fafafa;outline:none;transition:border-color .2s}
input:focus{border-color:#8B7CF6;background:#fff}
.check-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;font-size:13px}
.check-row label{margin:0;color:#666;cursor:pointer;display:flex;align-items:center;gap:6px}
.check-row a{color:#8B7CF6;text-decoration:none}
.btn-primary{width:100%;background:#8B7CF6;color:#fff;border:none;border-radius:14px;padding:14px;font-family:'Poppins',sans-serif;font-size:15px;font-weight:600;cursor:pointer;transition:all .2s;letter-spacing:.3px}
.btn-primary:hover{background:#7a6ce0;transform:translateY(-1px);box-shadow:0 8px 24px rgba(139,124,246,.4)}
.btn-primary:active{transform:translateY(0)}
.divider{text-align:center;color:#ccc;font-size:12px;margin:20px 0;position:relative}
.divider::before,.divider::after{content:'';position:absolute;top:50%;width:42%;height:1px;background:#eee}
.divider::before{left:0}.divider::after{right:0}
.register-link{text-align:center;font-size:13px;color:#888;margin-top:16px}
.register-link a{color:#8B7CF6;font-weight:600;text-decoration:none}
</style>
</head>
<body>
<div class="bg-decor">
  <div class="blob blob-1"></div>
  <div class="blob blob-2"></div>
  <div class="blob blob-3"></div>
</div>

<div class="card">
  <div class="logo">
    <div class="logo-icon">⚡</div>
    <h1>HabitFlow</h1>
    <p>Bangun kebiasaan, ubah hidupmu</p>
  </div>

  <div class="title">Welcome Back!</div>
  <div class="subtitle">Masuk ke akun kamu untuk melanjutkan</div>

  <?php if ($error): ?><div class="alert alert-error"><i class="fa fa-circle-exclamation"></i> <?= $error ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><i class="fa fa-circle-check"></i> <?= $success ?></div><?php endif; ?>

  <form method="POST" novalidate>
    <div class="form-group">
      <label for="email">Email</label>
      <div class="input-wrap">
        <i class="fa fa-envelope"></i>
        <input type="email" id="email" name="email" placeholder="email@kamu.com" value="<?= clean($_POST['email'] ?? '') ?>" required>
      </div>
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <div class="input-wrap">
        <i class="fa fa-lock"></i>
        <input type="password" id="password" name="password" placeholder="••••••••" required>
      </div>
    </div>
    <div class="check-row">
      <label><input type="checkbox" name="remember"> Ingat Saya</label>
      <a href="forgot.php">Lupa Password?</a>
    </div>
    <button type="submit" class="btn-primary">Masuk <i class="fa fa-arrow-right"></i></button>
  </form>

  <div class="divider">atau</div>
  <div class="register-link">Belum punya akun? <a href="register.php">Daftar sekarang</a></div>
</div>
</body>
</html>
