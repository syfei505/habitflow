<?php
require_once '../config/database.php';
requireLogin();
$pageTitle = 'Profil';
$pdo    = getDB();
$userId = $_SESSION['user_id'];

$msg = '';
$err = '';

// Handle update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name  = clean($_POST['name'] ?? '');
        $email = clean($_POST['email'] ?? '');
        if (empty($name) || empty($email)) {
            $err = 'Nama dan email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = 'Format email tidak valid.';
        } else {
            $check = $pdo->prepare("SELECT id FROM users WHERE email=? AND id!=?");
            $check->execute([$email, $userId]);
            if ($check->fetch()) {
                $err = 'Email sudah digunakan akun lain.';
            } else {
                $photoPath = null;
                if (!empty($_FILES['photo']['name'])) {
                    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                        $err = 'Format foto tidak didukung (jpg/png/gif/webp).';
                    } elseif ($_FILES['photo']['size'] > MAX_FILE_SIZE) {
                        $err = 'Ukuran foto maksimal 2MB.';
                    } else {
                        $uploadDir = UPLOAD_DIR;
                        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                        $filename = 'user_' . $userId . '_' . time() . '.' . $ext;
                        if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $filename)) {
                            $photoPath = $filename;
                        }
                    }
                }
                if (empty($err)) {
                    if ($photoPath) {
                        $pdo->prepare("UPDATE users SET name=?, email=?, photo=? WHERE id=?")
                            ->execute([$name, $email, $photoPath, $userId]);
                        $_SESSION['user_photo'] = $photoPath;
                    } else {
                        $pdo->prepare("UPDATE users SET name=?, email=? WHERE id=?")
                            ->execute([$name, $email, $userId]);
                    }
                    $_SESSION['user_name'] = $name;
                    $msg = 'Profil berhasil diperbarui!';
                }
            }
        }
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $userRow = $pdo->prepare("SELECT password FROM users WHERE id=?");
        $userRow->execute([$userId]);
        $userRow = $userRow->fetch(PDO::FETCH_ASSOC);

        if (!$userRow || !password_verify($current, $userRow['password'])) {
            $err = 'Password lama tidak sesuai.';
        } elseif (strlen($new) < 6) {
            $err = 'Password baru minimal 6 karakter.';
        } elseif ($new !== $confirm) {
            $err = 'Konfirmasi password tidak cocok.';
        } else {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")
                ->execute([password_hash($new, PASSWORD_BCRYPT), $userId]);
            $msg = 'Password berhasil diubah!';
        }
    }
}

// Ambil data user terbaru
$userStmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

// Stats habits
$totalHabitsStmt = $pdo->prepare("SELECT COUNT(*) FROM habits WHERE user_id=? AND is_active=1");
$totalHabitsStmt->execute([$userId]);
$totalHabits = (int)$totalHabitsStmt->fetchColumn();

// Total done
$totalDoneStmt = $pdo->prepare("SELECT COUNT(*) FROM habit_logs WHERE user_id=?");
$totalDoneStmt->execute([$userId]);
$totalDone = (int)$totalDoneStmt->fetchColumn();

// Badge count
$badgeStmt = $pdo->prepare("SELECT COUNT(*) FROM achievements WHERE user_id=?");
$badgeStmt->execute([$userId]);
$badgeCount = (int)$badgeStmt->fetchColumn();

// ============================================================
// FIX UTAMA: Streak — pastikan row ada, buat jika belum ada
// ============================================================
$streakStmt = $pdo->prepare("SELECT current_streak, longest_streak FROM streaks WHERE user_id=?");
$streakStmt->execute([$userId]);
$streakRaw = $streakStmt->fetch(PDO::FETCH_ASSOC);

// Jika row belum ada di tabel streaks, insert dulu
if (!$streakRaw) {
    $pdo->prepare("INSERT IGNORE INTO streaks (user_id, current_streak, longest_streak) VALUES (?, 0, 0)")
        ->execute([$userId]);
    $streakRaw = ['current_streak' => 0, 'longest_streak' => 0];
}

// Paksa integer agar tidak undefined/null
$currentStreak = (int)($streakRaw['current_streak'] ?? 0);
$longestStreak = (int)($streakRaw['longest_streak'] ?? 0);

// Level calc
$levelDefs = [
    1 => ['name'=>'Pemula',   'req'=>0,   'next'=>10],
    2 => ['name'=>'Pejuang',  'req'=>10,  'next'=>50],
    3 => ['name'=>'Juara',    'req'=>50,  'next'=>100],
    4 => ['name'=>'Legenda',  'req'=>100, 'next'=>250],
    5 => ['name'=>'Maestro',  'req'=>250, 'next'=>500],
    6 => ['name'=>'God Mode', 'req'=>500, 'next'=>null],
];
$currentLevel = 1;
foreach ($levelDefs as $lvl => $def) {
    if ($totalDone >= $def['req']) $currentLevel = $lvl;
}
$levelInfo  = $levelDefs[$currentLevel];
$nextReq    = $levelInfo['next'] ?? $totalDone;
$levelPct   = ($nextReq && $nextReq > $levelInfo['req'])
    ? min(100, round((($totalDone - $levelInfo['req']) / ($nextReq - $levelInfo['req'])) * 100))
    : 100;
$levelIcons = [1=>'🌱', 2=>'⚔️', 3=>'🏅', 4=>'🏆', 5=>'👑', 6=>'⚡'];

$joinDate  = date('M Y', strtotime($user['created_at']));
$initials  = strtoupper(substr($user['name'], 0, 1));
$photoUrl  = !empty($user['photo']) ? UPLOAD_URL . $user['photo'] : null;

include 'header.php';
?>

<div class="page-header">
  <h1>Profil Saya</h1>
  <p>Kelola akun dan lihat pencapaianmu</p>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:320px 1fr;gap:20px;align-items:start">

  <!-- ===== LEFT: Profile Card + Menu ===== -->
  <div>
    <div class="card" style="text-align:center;margin-bottom:16px">

      <!-- Avatar -->
      <div style="position:relative;display:inline-block;margin-bottom:12px">
        <?php if ($photoUrl): ?>
          <img src="<?= htmlspecialchars($photoUrl) ?>" alt="Foto Profil"
               style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--primary-light)">
        <?php else: ?>
          <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,#8B7CF6,#F8A5C2);display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:700;color:#fff;margin:0 auto">
            <?= htmlspecialchars($initials) ?>
          </div>
        <?php endif; ?>
        <div onclick="document.getElementById('photoInput').click()"
             style="position:absolute;bottom:0;right:0;width:24px;height:24px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;border:2px solid var(--card)">
          <i class="fa fa-camera" style="color:#fff;font-size:10px"></i>
        </div>
      </div>

      <div style="font-size:18px;font-weight:700;color:var(--text);margin-bottom:4px"><?= htmlspecialchars($user['name']) ?></div>
      <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px">@<?= htmlspecialchars($user['username']) ?></div>
      <div style="font-size:11px;color:var(--text-muted);margin-bottom:14px"><?= htmlspecialchars($user['email']) ?></div>

      <!-- Level Badge -->
      <div style="background:var(--primary-pale);border-radius:12px;padding:10px 14px;margin-bottom:14px">
        <div style="font-size:22px;margin-bottom:4px"><?= $levelIcons[$currentLevel] ?></div>
        <div style="font-size:13px;font-weight:700;color:var(--primary)">Level <?= $currentLevel ?> — <?= $levelInfo['name'] ?></div>
        <div style="background:rgba(139,124,246,.2);border-radius:20px;height:7px;margin:8px 0 4px;overflow:hidden">
          <div style="background:var(--primary);height:100%;border-radius:20px;width:<?= $levelPct ?>%"></div>
        </div>
        <?php if ($levelInfo['next']): ?>
          <div style="font-size:10px;color:var(--text-muted)"><?= $totalDone ?> / <?= $levelInfo['next'] ?> habit · <?= $levelPct ?>%</div>
        <?php else: ?>
          <div style="font-size:10px;color:var(--primary);font-weight:600">Level Maksimal! 🎉</div>
        <?php endif; ?>
      </div>

      <!-- Stats -->
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:14px">
        <div style="background:var(--bg);border-radius:12px;padding:10px">
          <div style="font-size:20px;font-weight:700;color:var(--primary)"><?= $totalHabits ?></div>
          <div style="font-size:9px;color:var(--text-muted);margin-top:2px">Habits</div>
        </div>
        <div style="background:var(--bg);border-radius:12px;padding:10px">
          <div style="font-size:20px;font-weight:700;color:var(--primary)"><?= $badgeCount ?></div>
          <div style="font-size:9px;color:var(--text-muted);margin-top:2px">Badges</div>
        </div>
        <div style="background:var(--bg);border-radius:12px;padding:10px">
          <div style="font-size:20px;font-weight:700;color:var(--primary)"><?= $currentStreak ?></div>
          <div style="font-size:9px;color:var(--text-muted);margin-top:2px">Streak</div>
        </div>
      </div>

      <div style="font-size:11px;color:var(--text-muted)">
        <i class="fa fa-calendar" style="color:var(--primary)"></i> Bergabung sejak <?= $joinDate ?>
        &nbsp;·&nbsp;
        <i class="fa fa-star" style="color:#FFD6A5"></i> <?= $totalDone ?> selesai
      </div>
    </div>

    <!-- Menu -->
    <div class="card" style="padding:8px">
      <button onclick="showTab('edit')" id="tab-btn-edit" class="profile-menu-btn active-menu">
        <i class="fa fa-user-pen" style="color:var(--primary)"></i> Edit Profil
      </button>
      <button onclick="showTab('password')" id="tab-btn-password" class="profile-menu-btn">
        <i class="fa fa-lock" style="color:var(--primary)"></i> Ubah Password
      </button>
      <button onclick="showTab('stats')" id="tab-btn-stats" class="profile-menu-btn">
        <i class="fa fa-chart-bar" style="color:var(--primary)"></i> Statistik Lengkap
      </button>
      <a href="<?= APP_URL ?>/auth/logout.php" class="profile-menu-btn" style="display:flex;text-decoration:none;color:#c0392b">
        <i class="fa fa-right-from-bracket" style="color:#c0392b"></i> Logout
      </a>
    </div>
  </div>

  <!-- ===== RIGHT: Tab Content ===== -->
  <div>

    <!-- Tab: Edit Profil -->
    <div id="tab-edit" class="profile-tab">
      <div class="card">
        <div class="section-title" style="margin-bottom:20px">Edit Profil</div>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="action" value="update_profile">
          <input type="file" id="photoInput" name="photo" accept="image/*" style="display:none" onchange="previewPhoto(this)">

          <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;padding:16px;background:var(--bg);border-radius:14px">
            <?php if ($photoUrl): ?>
              <img id="photoPreview" src="<?= htmlspecialchars($photoUrl) ?>"
                   style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:3px solid var(--primary-light)">
            <?php else: ?>
              <div id="photoPreview" style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#8B7CF6,#F8A5C2);display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:700;color:#fff">
                <?= htmlspecialchars($initials) ?>
              </div>
            <?php endif; ?>
            <div>
              <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('photoInput').click()">
                <i class="fa fa-camera"></i> Ganti Foto
              </button>
              <div style="font-size:10px;color:var(--text-muted);margin-top:4px">JPG/PNG/WebP, maks 2MB</div>
            </div>
          </div>

          <div class="form-group">
            <label>Nama Lengkap</label>
            <input class="form-control" type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
          </div>
          <div class="form-group">
            <label>Username</label>
            <input class="form-control" type="text" value="@<?= htmlspecialchars($user['username']) ?>" disabled style="opacity:.6;cursor:not-allowed">
          </div>
          <div class="form-group">
            <label>Email</label>
            <input class="form-control" type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%">
            <i class="fa fa-floppy-disk"></i> Simpan Perubahan
          </button>
        </form>
      </div>
    </div>

    <!-- Tab: Ubah Password -->
    <div id="tab-password" class="profile-tab" style="display:none">
      <div class="card">
        <div class="section-title" style="margin-bottom:20px">Ubah Password</div>
        <form method="POST">
          <input type="hidden" name="action" value="change_password">
          <div class="form-group">
            <label>Password Lama</label>
            <input class="form-control" type="password" name="current_password" placeholder="••••••••" required>
          </div>
          <div class="form-group">
            <label>Password Baru</label>
            <input class="form-control" type="password" name="new_password" placeholder="Minimal 6 karakter" required oninput="checkStrength(this.value)">
            <div style="background:var(--border);border-radius:6px;height:5px;margin-top:6px;overflow:hidden">
              <div id="strengthFill" style="height:100%;border-radius:6px;transition:all .3s;width:0"></div>
            </div>
          </div>
          <div class="form-group">
            <label>Konfirmasi Password Baru</label>
            <input class="form-control" type="password" name="confirm_password" placeholder="Ulangi password baru" required>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%">
            <i class="fa fa-key"></i> Ubah Password
          </button>
        </form>
      </div>
    </div>

    <!-- Tab: Statistik Lengkap -->
    <div id="tab-stats" class="profile-tab" style="display:none">
      <div class="card">
        <div class="section-title" style="margin-bottom:20px">Statistik Lengkap</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px">
          <div style="background:var(--primary-pale);border-radius:14px;padding:16px;text-align:center">
            <div style="font-size:28px;font-weight:700;color:var(--primary)"><?= $totalDone ?></div>
            <div style="font-size:11px;color:var(--text-muted)">Total Habit Selesai</div>
          </div>
          <div style="background:#E8FAEE;border-radius:14px;padding:16px;text-align:center">
            <div style="font-size:28px;font-weight:700;color:#2d8a50"><?= $longestStreak ?></div>
            <div style="font-size:11px;color:var(--text-muted)">Streak Terpanjang</div>
          </div>
          <div style="background:#FFF5E6;border-radius:14px;padding:16px;text-align:center">
            <div style="font-size:28px;font-weight:700;color:#cc8020"><?= $currentStreak ?></div>
            <div style="font-size:11px;color:var(--text-muted)">Streak Saat Ini</div>
          </div>
          <div style="background:#FFF0F8;border-radius:14px;padding:16px;text-align:center">
            <div style="font-size:28px;font-weight:700;color:#d4538d"><?= $badgeCount ?></div>
            <div style="font-size:11px;color:var(--text-muted)">Badge Terkumpul</div>
          </div>
        </div>

        <?php
        $recentLogs = $pdo->prepare("SELECT hl.log_date, h.title, h.icon FROM habit_logs hl JOIN habits h ON h.id=hl.habit_id WHERE hl.user_id=? ORDER BY hl.log_date DESC LIMIT 8");
        $recentLogs->execute([$userId]);
        $recentActivity = $recentLogs->fetchAll(PDO::FETCH_ASSOC);
        ?>
        <?php if ($recentActivity): ?>
        <div class="section-title" style="margin-bottom:10px;font-size:13px">Aktivitas Terbaru</div>
        <div style="display:flex;flex-direction:column;gap:6px">
          <?php foreach ($recentActivity as $act): ?>
          <div style="display:flex;align-items:center;gap:10px;padding:8px 12px;background:var(--bg);border-radius:10px">
            <span style="font-size:18px"><?= htmlspecialchars($act['icon']) ?></span>
            <span style="font-size:13px;flex:1;color:var(--text)"><?= htmlspecialchars($act['title']) ?></span>
            <span style="font-size:11px;color:var(--text-muted)"><?= date('d M', strtotime($act['log_date'])) ?></span>
            <span style="color:#2d8a50;font-size:13px">✓</span>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div style="text-align:center;padding:30px 0;color:var(--text-muted)">
          <div style="font-size:36px;margin-bottom:10px">📋</div>
          <p>Belum ada aktivitas. Mulai complete habitmu!</p>
        </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<style>
.profile-menu-btn {
  width:100%;background:none;border:none;border-radius:10px;
  padding:11px 14px;text-align:left;cursor:pointer;
  font-family:'Poppins',sans-serif;font-size:13px;
  display:flex;align-items:center;gap:10px;
  color:var(--text);transition:all .2s;
}
.profile-menu-btn:hover,.profile-menu-btn.active-menu {
  background:var(--primary-pale);color:var(--primary);
}
.profile-tab { display:block; }
</style>

<script>
function showTab(name) {
  document.querySelectorAll('.profile-tab').forEach(t => t.style.display = 'none');
  document.querySelectorAll('.profile-menu-btn').forEach(b => b.classList.remove('active-menu'));
  document.getElementById('tab-' + name).style.display = 'block';
  document.getElementById('tab-btn-' + name).classList.add('active-menu');
}
// Tampilkan tab edit secara default
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.profile-tab').forEach(t => t.style.display = 'none');
  document.getElementById('tab-edit').style.display = 'block';
});
function previewPhoto(input) {
  if (!input.files || !input.files[0]) return;
  var reader = new FileReader();
  reader.onload = function(e) {
    var p = document.getElementById('photoPreview');
    if (p.tagName === 'IMG') {
      p.src = e.target.result;
    } else {
      var img = document.createElement('img');
      img.id = 'photoPreview';
      img.style.cssText = 'width:64px;height:64px;border-radius:50%;object-fit:cover;border:3px solid var(--primary-light)';
      img.src = e.target.result;
      p.replaceWith(img);
    }
  };
  reader.readAsDataURL(input.files[0]);
}
</script>

<?php include 'footer.php'; ?>
