<?php
require_once '../config/database.php';
requireLogin();
$pageTitle = 'Mood Tracker';
$pdo    = getDB();
$userId = $_SESSION['user_id'];
$today  = date('Y-m-d');

$msg = '';
$err = '';

// Handle simpan mood hari ini
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mood = clean($_POST['mood'] ?? '');
    $note = clean($_POST['note'] ?? '');
    $validMoods = ['Great','Good','Okay','Bad','Terrible'];
    if (!in_array($mood, $validMoods)) {
        $err = 'Pilih mood yang valid.';
    } else {
        // Upsert mood hari ini
        $stmt = $pdo->prepare("SELECT id FROM moods WHERE user_id = ? AND mood_date = ?");
        $stmt->execute([$userId, $today]);
        if ($stmt->fetch()) {
            $image = $_POST['image_url'] ?? '';
            $pdo->prepare("UPDATE moods SET mood=?, note=?, image=? WHERE user_id=? AND mood_date=?")
                ->execute([$mood, $note, $image, $userId, $today]);
            $msg = 'Mood hari ini berhasil diperbarui!';
        } else {
            $image = $_POST['image_url'] ?? '';
            $pdo->prepare("INSERT INTO moods (user_id, mood, mood_date, note, image) VALUES (?,?,?,?,?)")
                ->execute([$userId, $mood, $today, $note, $image]);
            $msg = 'Mood hari ini berhasil disimpan!';
        }
    }
}

// Mood hari ini
$todayMood = $pdo->prepare("SELECT * FROM moods WHERE user_id = ? AND mood_date = ?");
$todayMood->execute([$userId, $today]);
$todayMoodRow = $todayMood->fetch();

// Mood bulan ini
$monthStart = date('Y-m-01');
$monthMoods = $pdo->prepare("SELECT mood_date, mood, note FROM moods WHERE user_id = ? AND mood_date >= ? ORDER BY mood_date ASC");
$monthMoods->execute([$userId, $monthStart]);
$monthMoodsData = [];
foreach ($monthMoods->fetchAll() as $row) {
    $monthMoodsData[(int)date('j', strtotime($row['mood_date']))] = $row;
}

// Hitung statistik mood
$moodStats = $pdo->prepare("SELECT mood, COUNT(*) as cnt FROM moods WHERE user_id = ? AND mood_date >= ? GROUP BY mood");
$moodStats->execute([$userId, $monthStart]);
$moodCounts = ['Great'=>0,'Good'=>0,'Okay'=>0,'Bad'=>0,'Terrible'=>0];
foreach ($moodStats->fetchAll() as $row) {
    $moodCounts[$row['mood']] = (int)$row['cnt'];
}
$totalMoodDays = array_sum($moodCounts);

$moodEmojis = ['Great'=>'😀','Good'=>'🙂','Okay'=>'😐','Bad'=>'😞','Terrible'=>'😡'];
$moodColors = ['Great'=>'#B8F2C8','Good'=>'#B8AEFF','Okay'=>'#FFD6A5','Bad'=>'#F8A5C2','Terrible'=>'#FFB3B3'];
$moodTextColors = ['Great'=>'#1a5e32','Good'=>'#2d1b8a','Okay'=>'#7a4a00','Bad'=>'#7a1a45','Terrible'=>'#7a0a0a'];
$daysInMonth = (int)date('t');
$firstDow    = (int)date('N', strtotime(date('Y-m-01'))); // 1=Mon

include 'header.php';
?>

<div class="page-header">
  <h1>Mood Tracker 😊</h1>
  <p>Catat perasaanmu setiap hari dan lihat polanya</p>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= $err ?></div><?php endif; ?>

<!-- Mood Input Hari Ini -->
<div class="card" style="margin-bottom:20px">
  <div class="section-title" style="margin-bottom:16px">
    Bagaimana perasaanmu hari ini?
    <span style="font-size:12px;color:var(--text-muted);font-weight:400"><?= date('l, d M Y') ?></span>
  </div>

  <form method="POST">
    <div class="mood-grid" style="margin-bottom:16px">
      <?php foreach ($moodEmojis as $mood => $emoji):
        $isSelected = ($todayMoodRow && $todayMoodRow['mood'] === $mood);
      ?>
      <button type="button" class="mood-btn <?= $isSelected ? 'selected' : '' ?>" onclick="selectMood(this,'<?= $mood ?>')">
        <span class="mood-emoji"><?= $emoji ?></span>
        <span class="mood-label"><?= $mood ?></span>
      </button>
      <?php endforeach; ?>
    </div>

    <input type="hidden" name="mood" id="selectedMood" value="<?= htmlspecialchars($todayMoodRow['mood'] ?? '') ?>">

    <div id="moodMessage" style="text-align:center;font-size:14px;font-weight:600;color:var(--primary);margin-bottom:16px;min-height:22px">
      <?php if ($todayMoodRow): ?>
        Mood kamu hari ini: <?= $todayMoodRow['mood'] ?> <?= $moodEmojis[$todayMoodRow['mood']] ?>
      <?php else: ?>
        Pilih mood kamu hari ini
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label>Catatan (opsional)</label>
      <textarea class="form-control" name="note" rows="2" placeholder="Ceritakan harimu..." style="resize:vertical"><?= htmlspecialchars($todayMoodRow['note'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
      <label>Gambar (opsional)</label>
      <input
    type="text" class="form-control" name="image_url" id="image_url" placeholder="URL gambar" value="<?= htmlspecialchars($todayMoodRow['image'] ?? '') ?>">
    </div>
    <div style="margin-bottom:15px">

    <button
        type="button"
        id="upload_widget"
        class="btn btn-secondary"
        style="width:100%"
    >
        📸 Upload Foto
    </button>

</div>

<div style="text-align:center;margin-bottom:15px">

    <img
        id="preview"
        src=""
        style="
        max-width:250px;
        border-radius:12px;
        display:none;
        "
    >

</div>

    <button type="submit" class="btn btn-primary" style="width:100%">
      <i class="fa fa-heart"></i> Simpan Mood Hari Ini
    </button>
  </form>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">
  <!-- Mood Calendar -->
  <div class="card">
    <div class="section-title" style="margin-bottom:14px">Kalender Mood — <?= date('F Y') ?></div>
    <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:4px">
      <?php foreach (['S','S','R','K','J','S','M'] as $d): ?>
        <div style="text-align:center;font-size:9px;font-weight:600;color:var(--text-muted);padding:3px 0"><?= $d ?></div>
      <?php endforeach; ?>

      <?php for ($empty = 1; $empty < $firstDow; $empty++): ?>
        <div></div>
      <?php endfor; ?>

      <?php for ($day = 1; $day <= $daysInMonth; $day++):
        $dayMood = $monthMoodsData[$day] ?? null;
        $isToday = ($day === (int)date('j'));
        $bg = $dayMood ? $moodColors[$dayMood['mood']] : 'var(--border)';
        $emoji = $dayMood ? $moodEmojis[$dayMood['mood']] : '';
        $title = $dayMood ? "$day: {$dayMood['mood']}" : "$day";
      ?>
      <div style="aspect-ratio:1;border-radius:8px;background:<?= $bg ?>;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:<?= $dayMood ? '13px' : '10px' ?>;cursor:pointer;transition:all .2s;<?= $isToday ? 'box-shadow:0 0 0 2.5px var(--primary)' : '' ?>"
           title="<?= $title ?>">
        <?php if ($dayMood): ?>
          <?= $emoji ?>
        <?php else: ?>
          <span style="color:#bbb;font-size:10px"><?= $day ?></span>
        <?php endif; ?>
      </div>
      <?php endfor; ?>
    </div>
  </div>

  <!-- Mood Stats -->
  <div class="card">
    <div class="section-title" style="margin-bottom:14px">Statistik Mood Bulan Ini</div>
    <?php if ($totalMoodDays === 0): ?>
      <div style="text-align:center;padding:30px 0;color:var(--text-muted)">
        <div style="font-size:36px;margin-bottom:8px">📊</div>
        <p style="font-size:13px">Belum ada data mood bulan ini</p>
      </div>
    <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:10px">
        <?php foreach ($moodEmojis as $mood => $emoji):
          $cnt = $moodCounts[$mood];
          $pct = $totalMoodDays > 0 ? round(($cnt / $totalMoodDays) * 100) : 0;
          if ($cnt === 0) continue;
        ?>
        <div>
          <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;align-items:center">
            <span><?= $emoji ?> <?= $mood ?></span>
            <span style="color:<?= $moodTextColors[$mood] ?>;font-weight:600"><?= $cnt ?> hari (<?= $pct ?>%)</span>
          </div>
          <div style="background:var(--border);border-radius:6px;height:8px;overflow:hidden">
            <div style="background:<?= $moodColors[$mood] ?>;height:100%;border-radius:6px;width:<?= $pct ?>%;transition:width .8s ease"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <?php
        // Dominant mood
        arsort($moodCounts);
        $dominantMood = array_key_first($moodCounts);
      ?>
      <div style="margin-top:16px;padding:12px;background:<?= $moodColors[$dominantMood] ?>;border-radius:12px;text-align:center">
        <div style="font-size:22px;margin-bottom:4px"><?= $moodEmojis[$dominantMood] ?></div>
        <div style="font-size:12px;font-weight:600;color:<?= $moodTextColors[$dominantMood] ?>">Mood dominan bulan ini: <?= $dominantMood ?></div>
        <div style="font-size:10px;color:<?= $moodTextColors[$dominantMood] ?>;opacity:.75;margin-top:2px">dari <?= $totalMoodDays ?> hari tercatat</div>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Riwayat Mood -->
<?php if (!empty($monthMoodsData)): ?>
<div class="card">
  <div class="section-title" style="margin-bottom:14px">Riwayat Mood Terbaru</div>
  <div class="card" style="margin-top:20px">

<h3>📸 Mood Feed</h3>

<?php

$feed = $pdo->prepare("
SELECT *
FROM moods
WHERE user_id = ?
ORDER BY created_at DESC
");

$feed->execute([$userId]);

while($post = $feed->fetch(PDO::FETCH_ASSOC)):

?>

<div style="
background:#fff;
padding:15px;
border-radius:15px;
margin-top:15px;
border:1px solid #eee;
">

<div style="font-size:22px;">
<?= $moodEmojis[$post['mood']] ?>
<?= $post['mood'] ?>
</div>

<?php if(!empty($post['image'])): ?>

<img
src="<?= htmlspecialchars($post['image']) ?>"
style="
width:100%;
max-width:500px;
margin-top:10px;
border-radius:15px;
">

<?php endif; ?>

<?php if(!empty($post['note'])): ?>

<p style="margin-top:10px;">
<?= htmlspecialchars($post['note']) ?>
</p>

<?php endif; ?>

<small style="color:#888;">
<?= date('d M Y', strtotime($post['created_at'])) ?>
</small>

</div>

<?php endwhile; ?>

</div>
  <div style="display:flex;flex-direction:column;gap:8px">
    <?php foreach (array_reverse($monthMoodsData, true) as $day => $row):
      $dateStr = date('Y-m-') . str_pad($day, 2, '0', STR_PAD_LEFT);
      $isToday = ($dateStr === $today);
    ?>
    <div style="display:flex;align-items:center;gap:12px;padding:10px 14px;background:var(--bg);border-radius:12px;border-left:4px solid <?= $moodColors[$row['mood']] ?>">
      <span style="font-size:22px"><?= $moodEmojis[$row['mood']] ?></span>
      <div style="flex:1">
        <div style="font-size:13px;font-weight:600;color:var(--text)"><?= $row['mood'] ?> <?= $isToday ? '<span style="font-size:10px;background:var(--primary);color:#fff;padding:2px 8px;border-radius:20px;margin-left:6px">Hari ini</span>' : '' ?></div>
        <div style="font-size:11px;color:var(--text-muted);margin-top:1px"><?= date('d M Y', strtotime($dateStr)) ?><?= $row['note'] ? ' • ' . htmlspecialchars(substr($row['note'], 0, 50)) . (strlen($row['note']) > 50 ? '...' : '') : '' ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<script>
function selectMood(btn, mood) {
  document.querySelectorAll('.mood-btn').forEach(b => b.classList.remove('selected'));
  btn.classList.add('selected');
  document.getElementById('selectedMood').value = mood;
  var emojis = {Great:'😀',Good:'🙂',Okay:'😐',Bad:'😞',Terrible:'😡'};
  document.getElementById('moodMessage').textContent = 'Mood kamu hari ini: ' + mood + ' ' + (emojis[mood]||'');
}
</script>
<script src="https://upload-widget.cloudinary.com/global/all.js"></script>

<script>

var myWidget = cloudinary.createUploadWidget(
{
    cloudName: 'ddzwwzozc',
    uploadPreset: 'habitflow_moods'
},
(error, result) => {

    if (!error &&
        result &&
        result.event === "success") {

        document.getElementById('image_url').value =
            result.info.secure_url;

        document.getElementById('preview').src =
            result.info.secure_url;

        document.getElementById('preview').style.display =
            'block';
    }
});

document
.getElementById("upload_widget")
.addEventListener("click", function () {

    myWidget.open();

});

</script>
<?php include 'footer.php'; ?>
