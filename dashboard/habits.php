<?php
require_once '../config/database.php';
requireLogin();
$pageTitle = 'Habits';
$pdo    = getDB();
$userId = $_SESSION['user_id'];
$msg    = '';
$err    = '';

$colors = ['#B8AEFF','#B8F2C8','#FFD6A5','#F8A5C2','#A7D8FF','#FFB3B3','#EDE9FF','#FFEAA7','#DDA0DD'];
$icons  = ['⭐','🧘','📚','🏀','💼','😴','🏃','💪','🥗','🎯','🎨','🎵','💻','🌿','📝','🧠','🚴','🤸'];
$habitColors = ['#B8AEFF'=>'hc-purple','#B8F2C8'=>'hc-green','#FFD6A5'=>'hc-orange','#F8A5C2'=>'hc-pink','#A7D8FF'=>'hc-blue','#FFB3B3'=>'hc-red'];

// Handle POST (Add / Edit / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title    = clean($_POST['title'] ?? '');
        $category = clean($_POST['category'] ?? 'Personal');
        $color    = clean($_POST['color'] ?? '#B8AEFF');
        $icon     = clean($_POST['icon'] ?? '⭐');
        $target   = (int)($_POST['target'] ?? 1);
        $timeOfDay= clean($_POST['time_of_day'] ?? 'all');
        $reminder = clean($_POST['reminder'] ?? '');

        if (empty($title)) { $err = 'Nama habit wajib diisi.'; }
        else {
            $pdo->prepare("INSERT INTO habits (user_id,title,category,color,icon,target,time_of_day,reminder_time) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$userId,$title,$category,$color,$icon,$target,$timeOfDay,$reminder ?: null]);
            $msg = "Habit '$title' berhasil ditambahkan!";
        }
    }

    if ($action === 'delete') {
        $hid = (int)($_POST['habit_id'] ?? 0);
        $pdo->prepare("DELETE FROM habits WHERE id = ? AND user_id = ?")->execute([$hid,$userId]);
        $msg = 'Habit berhasil dihapus.';
    }

    if ($action === 'edit') {
        $hid   = (int)($_POST['habit_id'] ?? 0);
        $title = clean($_POST['title'] ?? '');
        $category = clean($_POST['category'] ?? 'Personal');
        $color = clean($_POST['color'] ?? '#B8AEFF');
        $icon  = clean($_POST['icon'] ?? '⭐');
        $target= (int)($_POST['target'] ?? 1);
        $timeOfDay = clean($_POST['time_of_day'] ?? 'all');
        $pdo->prepare("UPDATE habits SET title=?,category=?,color=?,icon=?,target=?,time_of_day=? WHERE id=? AND user_id=?")
            ->execute([$title,$category,$color,$icon,$target,$timeOfDay,$hid,$userId]);
        $msg = 'Habit berhasil diperbarui!';
    }
}

$habits = $pdo->prepare("SELECT * FROM habits WHERE user_id = ? ORDER BY is_active DESC, time_of_day, id");
$habits->execute([$userId]);
$habits = $habits->fetchAll();

include 'header.php';
?>

<div class="page-header">
  <h1>Kelola Habits</h1>
  <p>Tambah, edit, atau hapus kebiasaan kamu</p>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= $err ?></div><?php endif; ?>

<div style="margin-bottom:20px">
  <button class="btn btn-primary" onclick="openModal('addModal')"><i class="fa fa-plus"></i> Tambah Habit Baru</button>
</div>

<!-- Habit List -->
<?php if (empty($habits)): ?>
<div class="card" style="text-align:center;padding:60px 20px">
  <div style="font-size:50px;margin-bottom:16px">🌱</div>
  <h3 style="margin-bottom:8px">Belum ada habit</h3>
  <p style="color:var(--text-muted)">Mulai bangun kebiasaan pertamamu sekarang!</p>
</div>
<?php else: ?>
<div class="habit-list">
  <?php foreach ($habits as $h):
    $colorClass = $habitColors[$h['color']] ?? 'hc-purple';
  ?>
  <div class="habit-card <?= $colorClass ?>">
    <div class="habit-icon"><?= htmlspecialchars($h['icon']) ?></div>
    <div class="habit-info">
      <div class="habit-name"><?= htmlspecialchars($h['title']) ?></div>
      <div class="habit-meta"><?= $h['category'] ?> • <?= ucfirst($h['time_of_day']) ?> • Target: <?= $h['target'] ?>x/hari</div>
    </div>
    <div style="display:flex;gap:8px;align-items:center">
      <button class="btn btn-sm" style="background:rgba(255,255,255,.5);border:none;cursor:pointer"
        onclick="openEditModal(<?= htmlspecialchars(json_encode($h)) ?>)">
        <i class="fa fa-pen"></i>
      </button>
      <form method="POST" onsubmit="return confirmDelete('Hapus habit <?= htmlspecialchars($h['title']) ?>?')">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="habit_id" value="<?= $h['id'] ?>">
        <button type="submit" class="btn btn-sm" style="background:rgba(255,255,255,.5);border:none;cursor:pointer;color:#c0392b">
          <i class="fa fa-trash"></i>
        </button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title">✨ Tambah Habit Baru</div>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label>Nama Habit</label>
        <input class="form-control" type="text" name="title" placeholder="contoh: Morning Run" required>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label>Kategori</label>
          <select class="form-control" name="category">
            <?php foreach (['Health','Study','Work','Sport','Personal','Productivity'] as $cat): ?>
            <option><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Waktu</label>
          <select class="form-control" name="time_of_day">
            <option value="all">Sepanjang Hari</option>
            <option value="morning">Pagi</option>
            <option value="afternoon">Siang</option>
            <option value="evening">Malam</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label>Icon</label>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <?php foreach ($icons as $ic): ?>
          <button type="button" onclick="selectIcon(this,'<?= $ic ?>')" class="icon-btn" style="font-size:20px;background:var(--bg);border:2px solid var(--border);border-radius:10px;padding:6px 8px;cursor:pointer;transition:all .2s"><?= $ic ?></button>
          <?php endforeach; ?>
        </div>
        <input type="hidden" name="icon" id="selectedIcon" value="⭐">
      </div>
      <div class="form-group">
        <label>Warna</label>
        <div class="color-picker-row">
          <?php foreach ($colors as $c): ?>
          <div class="color-dot <?= $c === '#B8AEFF' ? 'selected' : '' ?>" style="background:<?= $c ?>" data-color="<?= $c ?>" onclick="selectColor(this)"></div>
          <?php endforeach; ?>
        </div>
        <input type="hidden" name="color" id="selectedColor" value="#B8AEFF">
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label>Target Harian</label>
          <input class="form-control" type="number" name="target" value="1" min="1" max="99">
        </div>
        <div class="form-group">
          <label>Reminder (opsional)</label>
          <input class="form-control" type="time" name="reminder">
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%">Simpan Habit</button>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title">✏️ Edit Habit</div>
      <button class="modal-close" onclick="closeModal('editModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="habit_id" id="editId">
      <div class="form-group">
        <label>Nama Habit</label>
        <input class="form-control" type="text" name="title" id="editTitle" required>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label>Kategori</label>
          <select class="form-control" name="category" id="editCategory">
            <?php foreach (['Health','Study','Work','Sport','Personal','Productivity'] as $cat): ?>
            <option><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Waktu</label>
          <select class="form-control" name="time_of_day" id="editTime">
            <option value="all">Sepanjang Hari</option>
            <option value="morning">Pagi</option>
            <option value="afternoon">Siang</option>
            <option value="evening">Malam</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label>Icon</label>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <?php foreach ($icons as $ic): ?>
          <button type="button" onclick="selectIconEdit(this,'<?= $ic ?>')" class="icon-btn-edit" style="font-size:20px;background:var(--bg);border:2px solid var(--border);border-radius:10px;padding:6px 8px;cursor:pointer;transition:all .2s"><?= $ic ?></button>
          <?php endforeach; ?>
        </div>
        <input type="hidden" name="icon" id="editIcon" value="⭐">
      </div>
      <div class="form-group">
        <label>Warna</label>
        <div class="color-picker-row" id="editColorPicker">
          <?php foreach ($colors as $c): ?>
          <div class="color-dot" style="background:<?= $c ?>" data-color="<?= $c ?>" onclick="selectEditColor(this)"></div>
          <?php endforeach; ?>
        </div>
        <input type="hidden" name="color" id="editColor" value="#B8AEFF">
      </div>
      <div class="form-group">
        <label>Target Harian</label>
        <input class="form-control" type="number" name="target" id="editTarget" value="1" min="1">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%">Perbarui Habit</button>
    </form>
  </div>
</div>

<script>
function selectIcon(btn, icon) {
  document.querySelectorAll('.icon-btn').forEach(b => b.style.borderColor = 'var(--border)');
  btn.style.borderColor = 'var(--primary)';
  document.getElementById('selectedIcon').value = icon;
}
function selectIconEdit(btn, icon) {
  document.querySelectorAll('.icon-btn-edit').forEach(b => b.style.borderColor = 'var(--border)');
  btn.style.borderColor = 'var(--primary)';
  document.getElementById('editIcon').value = icon;
}
function selectEditColor(dot) {
  document.querySelectorAll('#editColorPicker .color-dot').forEach(d => d.classList.remove('selected'));
  dot.classList.add('selected');
  document.getElementById('editColor').value = dot.dataset.color;
}
function openEditModal(h) {
  document.getElementById('editId').value = h.id;
  document.getElementById('editTitle').value = h.title;
  document.getElementById('editCategory').value = h.category;
  document.getElementById('editTime').value = h.time_of_day;
  document.getElementById('editIcon').value = h.icon;
  document.getElementById('editColor').value = h.color;
  document.getElementById('editTarget').value = h.target;
  document.querySelectorAll('#editColorPicker .color-dot').forEach(d => {
    d.classList.toggle('selected', d.dataset.color === h.color);
  });
  openModal('editModal');
}
</script>

<?php include 'footer.php'; ?>
