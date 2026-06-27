<?php
require_once '../config/database.php';
requireLogin();
$pageTitle = 'Kalender';
$pdo    = getDB();
$userId = $_SESSION['user_id'];

$month = (int)($_GET['month'] ?? date('n'));
$year  = (int)($_GET['year']  ?? date('Y'));
if ($month < 1) { $month = 12; $year--; }
if ($month > 12){ $month = 1;  $year++; }

$daysInMonth  = cal_days_in_month(CAL_GREGORIAN, $month, $year);
$firstDayDow  = (int)date('N', mktime(0,0,0,$month,1,$year)); // 1=Mon
$monthStart   = "$year-" . str_pad($month,2,'0',STR_PAD_LEFT) . "-01";
$monthEnd     = "$year-" . str_pad($month,2,'0',STR_PAD_LEFT) . "-$daysInMonth";

// Total habits
$totalHabits = $pdo->prepare("SELECT COUNT(*) FROM habits WHERE user_id = ? AND is_active = 1");
$totalHabits->execute([$userId]);
$totalCount = max(1, (int)$totalHabits->fetchColumn());

// Logs per day
$logsStmt = $pdo->prepare("SELECT log_date, COUNT(*) as cnt FROM habit_logs WHERE user_id = ? AND log_date BETWEEN ? AND ? GROUP BY log_date");
$logsStmt->execute([$userId, $monthStart, $monthEnd]);
$logsByDay = [];
foreach ($logsStmt->fetchAll() as $row) {
    $logsByDay[(int)date('j', strtotime($row['log_date']))] = (int)$row['cnt'];
}

$dayNames = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
$monthNames = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$today = date('Y-m-d');
$todayDay = (date('n') == $month && date('Y') == $year) ? (int)date('j') : -1;

include 'header.php';
?>

<div class="page-header">
  <h1>Kalender Aktivitas</h1>
  <p>Lihat rekam jejak kebiasaanmu setiap hari</p>
</div>

<!-- Nav Month -->
<div class="card" style="margin-bottom:20px">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
    <a href="?month=<?= $month-1 ?>&year=<?= $year ?>" class="btn" style="background:var(--bg);border:1px solid var(--border)"><i class="fa fa-chevron-left"></i></a>
    <h2 style="font-size:18px;font-weight:700"><?= $monthNames[$month] ?> <?= $year ?></h2>
    <a href="?month=<?= $month+1 ?>&year=<?= $year ?>" class="btn" style="background:var(--bg);border:1px solid var(--border)"><i class="fa fa-chevron-right"></i></a>
  </div>

  <div class="cal-grid">
    <?php foreach ($dayNames as $d): ?>
    <div class="cal-header"><?= $d ?></div>
    <?php endforeach; ?>

    <!-- Empty cells before first day -->
    <?php for ($i = 1; $i < $firstDayDow; $i++): ?>
    <div></div>
    <?php endfor; ?>

    <!-- Days -->
    <?php for ($day = 1; $day <= $daysInMonth; $day++):
      $done = $logsByDay[$day] ?? 0;
      $cls = 'empty';
      if ($done >= $totalCount) $cls = 'done';
      elseif ($done > 0) $cls = 'partial';
      $isToday = ($day === $todayDay) ? ' today' : '';
    ?>
    <div class="cal-day <?= $cls . $isToday ?>" title="<?= $day ?> <?= $monthNames[$month] ?>: <?= $done ?>/<?= $totalCount ?> selesai">
      <?= $day ?>
    </div>
    <?php endfor; ?>
  </div>

  <!-- Legend -->
  <div style="display:flex;gap:16px;margin-top:16px;font-size:12px;color:var(--text-muted);flex-wrap:wrap">
    <span style="display:flex;align-items:center;gap:6px"><span style="width:14px;height:14px;border-radius:4px;background:var(--primary);display:inline-block"></span> Semua selesai</span>
    <span style="display:flex;align-items:center;gap:6px"><span style="width:14px;height:14px;border-radius:4px;background:var(--primary-light);display:inline-block"></span> Sebagian selesai</span>
    <span style="display:flex;align-items:center;gap:6px"><span style="width:14px;height:14px;border-radius:4px;background:var(--border);display:inline-block"></span> Tidak ada</span>
  </div>
</div>

<!-- Monthly Summary -->
<?php
$totalDone = array_sum($logsByDay);
$totalPossible = $totalCount * $daysInMonth;
$monthRate = $totalPossible > 0 ? round(($totalDone/$totalPossible)*100) : 0;
$perfectDays = count(array_filter($logsByDay, fn($v) => $v >= $totalCount));
?>
<div class="stats-grid">
  <div class="stat-card stat-purple"><div class="label">Total Selesai</div><div class="value"><?= $totalDone ?></div><div class="sub">habit bulan ini</div></div>
  <div class="stat-card stat-green"><div class="label">Hari Sempurna</div><div class="value"><?= $perfectDays ?></div><div class="sub">semua habit selesai</div></div>
  <div class="stat-card stat-orange"><div class="label">Completion Rate</div><div class="value"><?= $monthRate ?>%</div><div class="sub">bulan ini</div></div>
  <div class="stat-card stat-pink"><div class="label">Hari Aktif</div><div class="value"><?= count($logsByDay) ?></div><div class="sub">dari <?= $daysInMonth ?> hari</div></div>
</div>

<?php include 'footer.php'; ?>
