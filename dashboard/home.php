<?php
require_once '../config/database.php';
requireLogin();
$pageTitle = 'Home';
$pdo = getDB();
$userId = $_SESSION['user_id'];
$today  = date('Y-m-d');
$dayNames = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];

// Ambil semua habit aktif
$habits = $pdo->prepare("SELECT * FROM habits WHERE user_id = ? AND is_active = 1 ORDER BY time_of_day, id");
$habits->execute([$userId]);
$habits = $habits->fetchAll();

// Ambil log hari ini
$logs = $pdo->prepare("SELECT habit_id FROM habit_logs WHERE user_id = ? AND log_date = ?");
$logs->execute([$userId, $today]);
$doneToday = array_column($logs->fetchAll(), 'habit_id', 'habit_id');

// Stats
$totalHabits    = count($habits);
$completedToday = count($doneToday);
$streakRow = $pdo->prepare("SELECT current_streak, longest_streak FROM streaks WHERE user_id = ?");
$streakRow->execute([$userId]);
$streakData = $streakRow->fetch();
$currentStreak = $streakData['current_streak'] ?? 0;

// Completion rate minggu ini
$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekLogs  = $pdo->prepare("SELECT COUNT(*) as done FROM habit_logs WHERE user_id = ? AND log_date >= ? AND log_date <= ?");
$weekLogs->execute([$userId, $weekStart, $today]);
$weekDone    = $weekLogs->fetchColumn();
$weekPossible= $totalHabits * 7;
$completionRate = $weekPossible > 0 ? round(($weekDone / $weekPossible) * 100) : 0;

// Weekly log untuk tabel
$weekDays = [];
for ($i = 0; $i < 7; $i++) {
    $weekDays[] = date('Y-m-d', strtotime("monday this week +$i days"));
}
$weeklyLogs = $pdo->prepare("SELECT habit_id, log_date FROM habit_logs WHERE user_id = ? AND log_date >= ? AND log_date <= ?");
$weeklyLogs->execute([$userId, $weekDays[0], $weekDays[6]]);
$weeklyDone = [];
foreach ($weeklyLogs->fetchAll() as $row) {
    $weeklyDone[$row['habit_id']][$row['log_date']] = true;
}

$habitColors = ['#B8AEFF'=>'hc-purple','#B8F2C8'=>'hc-green','#FFD6A5'=>'hc-orange','#F8A5C2'=>'hc-pink','#A7D8FF'=>'hc-blue','#FFB3B3'=>'hc-red'];

include 'header.php';
?>

<div class="page-header">
  <h1>Selamat pagi, <?= htmlspecialchars($_SESSION['user_name']) ?>! 👋</h1>
  <p>Kamu punya <?= $totalHabits - $completedToday ?> habit yang belum selesai hari ini</p>
</div>

<!-- Streak Banner -->
<div class="streak-banner">
  <div class="flame">🔥</div>
  <div>
    <h3><?= $currentStreak ?> Hari Streak!</h3>
    <p>Keep it up — jangan putus rantainya hari ini</p>
  </div>
  <div style="margin-left:auto;text-align:right">
    <div style="font-size:22px;font-weight:700"><?= $completionRate ?>%</div>
    <div style="font-size:11px;opacity:.8">completion rate minggu ini</div>
  </div>
</div>

<!-- Stats -->
<div class="stats-grid">
  <div class="stat-card stat-purple">
    <div class="label">Total Habits</div>
    <div class="value"><?= $totalHabits ?></div>
    <div class="sub">habit aktif</div>
  </div>
  <div class="stat-card stat-pink">
    <div class="label">Selesai Hari Ini</div>
    <div class="value" id="completedToday"><?= $completedToday ?></div>
    <div class="sub">dari <?= $totalHabits ?></div>
  </div>
  <div class="stat-card stat-green">
    <div class="label">Streak Saat Ini</div>
    <div class="value"><?= $currentStreak ?></div>
    <div class="sub">hari berturut-turut</div>
  </div>
  <div class="stat-card stat-orange">
    <div class="label">Completion Rate</div>
    <div class="value"><?= $completionRate ?>%</div>
    <div class="sub">minggu ini</div>
  </div>
</div>

<div class="grid-2">
  <!-- Habit Hari Ini -->
  <div>
    <div class="section-title">
      Habit Hari Ini
      <span style="font-size:12px;color:var(--text-muted);font-weight:400"><?= date('l, d M Y') ?></span>
    </div>
    <div class="filter-row">
      <button class="filter-pill active" onclick="filterHabits('all',this)">Semua</button>
      <button class="filter-pill" onclick="filterHabits('morning',this)">Pagi</button>
      <button class="filter-pill" onclick="filterHabits('afternoon',this)">Siang</button>
      <button class="filter-pill" onclick="filterHabits('evening',this)">Malam</button>
    </div>

    <?php if (empty($habits)): ?>
      <div class="card" style="text-align:center;padding:40px">
        <div style="font-size:40px;margin-bottom:12px">🌱</div>
        <p style="color:var(--text-muted)">Belum ada habit. <a href="habits.php" style="color:var(--primary);font-weight:600">Tambah sekarang!</a></p>
      </div>
    <?php else: ?>
      <div class="habit-list">
        <?php foreach ($habits as $h):
          $colorClass = $habitColors[$h['color']] ?? 'hc-purple';
          $isDone = isset($doneToday[$h['id']]);
          $pct = $isDone ? 100 : 0;
        ?>
        <div class="habit-card <?= $colorClass ?>" data-time="<?= $h['time_of_day'] ?>">
          <div class="habit-icon"><?= htmlspecialchars($h['icon']) ?></div>
          <div class="habit-info">
            <div class="habit-name"><?= htmlspecialchars($h['title']) ?></div>
            <div class="habit-meta"><?= ucfirst($h['time_of_day']) ?> • <?= $h['category'] ?></div>
          </div>
          <div class="habit-progress">
            <div class="prog-bar"><div class="prog-fill" style="width:<?= $pct ?>%"></div></div>
            <div class="prog-pct"><?= $pct ?>%</div>
          </div>
          <button class="check-btn <?= $isDone ? 'done' : '' ?>" onclick="toggleHabit(<?= $h['id'] ?>, this)">
            <i class="fa fa-check"></i>
          </button>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Weekly View -->
  <div>
    <div class="section-title">Tampilan Mingguan</div>
    <div class="card">
      <table class="weekly-table">
        <thead>
          <tr>
            <th style="text-align:left;padding-left:4px">Habit</th>
            <?php foreach ($dayNames as $day): ?>
              <th><?= $day ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach (array_slice($habits, 0, 5) as $h): ?>
          <tr>
            <td class="habit-label"><?= htmlspecialchars($h['icon'].' '.$h['title']) ?></td>
            <?php foreach ($weekDays as $day): ?>
            <td>
              <div class="day-dot <?= isset($weeklyDone[$h['id']][$day]) ? 'done' : 'miss' ?>">
                <?= isset($weeklyDone[$h['id']][$day]) ? '✓' : '○' ?>
              </div>
            </td>
            <?php endforeach; ?>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>
