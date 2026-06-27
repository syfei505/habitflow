<?php
require_once '../config/database.php';
requireLogin();
$pageTitle = 'Statistik';
$pdo    = getDB();
$userId = $_SESSION['user_id'];
$today  = date('Y-m-d');

// 7 hari terakhir
$last7 = [];
$last7Labels = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $last7[] = $date;
    $last7Labels[] = date('d/m', strtotime($date));
}

// Daily done per 7 hari
$totalHabits = $pdo->prepare("SELECT COUNT(*) FROM habits WHERE user_id = ? AND is_active = 1");
$totalHabits->execute([$userId]);
$totalCount = (int)$totalHabits->fetchColumn();

$dailyCounts = [];
foreach ($last7 as $date) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM habit_logs WHERE user_id = ? AND log_date = ?");
    $stmt->execute([$userId, $date]);
    $dailyCounts[] = (int)$stmt->fetchColumn();
}

// Per kategori (bulan ini)
$monthStart = date('Y-m-01');
$categories = ['Health','Study','Work','Sport','Personal','Productivity'];
$catStats = [];
foreach ($categories as $cat) {
    $total = $pdo->prepare("SELECT COUNT(*) FROM habits WHERE user_id = ? AND category = ? AND is_active = 1");
    $total->execute([$userId, $cat]);
    $catCount = (int)$total->fetchColumn();
    if ($catCount === 0) continue;

    $done = $pdo->prepare("SELECT COUNT(DISTINCT hl.id) FROM habit_logs hl JOIN habits h ON h.id=hl.habit_id WHERE hl.user_id=? AND h.category=? AND hl.log_date>=?");
    $done->execute([$userId, $cat, $monthStart]);
    $doneCnt = (int)$done->fetchColumn();

    $possible = $catCount * (date('d'));
    $catStats[$cat] = $possible > 0 ? round(($doneCnt/$possible)*100) : 0;
}

// Streak
$streakRow = $pdo->prepare("
    SELECT *
    FROM streaks
    WHERE user_id = ?
    LIMIT 1
");

$streakRow->execute([$userId]);

$streakData = $streakRow->fetch(PDO::FETCH_ASSOC);

$currentStreak = isset($streakData['current_streak'])
    ? (int)$streakData['current_streak']
    : 0;

$longestStreak = isset($streakData['longest_streak'])
    ? (int)$streakData['longest_streak']
    : 0;

// Completion rate bulan ini
$monthTotal = $totalCount * (int)date('d');
$monthDone = $pdo->prepare("SELECT COUNT(*) FROM habit_logs WHERE user_id = ? AND log_date >= ?");
$monthDone->execute([$userId, $monthStart]);
$monthDoneCnt = (int)$monthDone->fetchColumn();
$monthRate = $monthTotal > 0 ? round(($monthDoneCnt/$monthTotal)*100) : 0;

$catColors = ['Health'=>'#8B7CF6','Study'=>'#B8AEFF','Work'=>'#F8A5C2','Sport'=>'#FFD6A5','Personal'=>'#A7D8FF','Productivity'=>'#B8F2C8'];

include 'header.php';
?>

<div class="page-header">
  <h1>Statistik</h1>
  <p>Pantau perkembangan kebiasaanmu</p>
</div>

<!-- Summary Cards -->
<div class="stats-grid">
  <div class="stat-card stat-purple">
    <div class="label">Completion Rate</div>
    <div class="value"><?= $monthRate ?>%</div>
    <div class="sub">bulan ini</div>
  </div>
<div class="stat-card stat-green">
    <div class="label">Current Streak</div>
    <div class="value"><?= $currentStreak ?></div>
    <div class="sub">hari</div>
</div>
<div class="stat-card stat-orange">
    <div class="label">Best Streak</div>
    <div class="value"><?= $longestStreak ?></div>
    <div class="sub">hari terpanjang</div>
</div>
  <div class="stat-card stat-pink">
    <div class="label">Selesai Bulan Ini</div>
    <div class="value"><?= $monthDoneCnt ?></div>
    <div class="sub">habit selesai</div>
  </div>
</div>

<div class="grid-2" style="margin-bottom:20px">
  <!-- Bar Chart -->
  <div class="chart-card">
    <div class="chart-title">Habit Selesai — 7 Hari Terakhir</div>
    <canvas id="barChart" height="180"></canvas>
  </div>

  <!-- Donut Chart -->
  <div class="chart-card" style="display:flex;flex-direction:column;align-items:center">
    <div class="chart-title" style="width:100%">Completion Rate Bulan Ini</div>
    <canvas id="donutChart" width="160" height="160" style="max-width:160px"></canvas>
    <div style="text-align:center;margin-top:12px">
      <div style="font-size:28px;font-weight:700;color:var(--primary)"><?= $monthRate ?>%</div>
      <div style="font-size:12px;color:var(--text-muted)">rata-rata bulanan</div>
    </div>
  </div>
</div>

<!-- Category Progress -->
<div class="chart-card" style="margin-bottom:20px">
  <div class="chart-title">Progress Per Kategori (Bulan Ini)</div>
  <?php if (empty($catStats)): ?>
    <p style="color:var(--text-muted);text-align:center;padding:20px">Belum ada data. Mulai complete habit kamu!</p>
  <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:14px;padding-top:4px">
      <?php foreach ($catStats as $cat => $pct): ?>
      <div>
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px">
          <span style="font-weight:500"><?= $cat ?></span>
          <span style="color:<?= $catColors[$cat] ?? '#8B7CF6' ?>;font-weight:700"><?= $pct ?>%</span>
        </div>
        <div style="background:var(--border);border-radius:8px;height:10px;overflow:hidden">
          <div style="background:<?= $catColors[$cat] ?? '#8B7CF6' ?>;height:100%;border-radius:8px;width:<?= $pct ?>%;transition:width .8s ease"></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
const barCtx = document.getElementById('barChart').getContext('2d');
new Chart(barCtx, {
  type: 'bar',
  data: {
    labels: <?= json_encode($last7Labels) ?>,
    datasets: [{
      label: 'Habit Selesai',
      data: <?= json_encode($dailyCounts) ?>,
      backgroundColor: '#B8AEFF',
      borderRadius: 10,
      borderSkipped: false,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.05)' } },
      x: { grid: { display: false } }
    }
  }
});

const donutCtx = document.getElementById('donutChart').getContext('2d');
new Chart(donutCtx, {
  type: 'doughnut',
  data: {
    datasets: [{
      data: [<?= $monthRate ?>, <?= 100 - $monthRate ?>],
      backgroundColor: ['#8B7CF6', '#EDE9FF'],
      borderWidth: 0,
      hoverOffset: 4
    }]
  },
  options: {
    cutout: '70%',
    plugins: { legend: { display: false }, tooltip: { enabled: false } }
  }
});
</script>

<?php include 'footer.php'; ?>
