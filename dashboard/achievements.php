<?php
require_once '../config/database.php';
requireLogin();
$pageTitle = 'Achievements';
$pdo    = getDB();
$userId = $_SESSION['user_id'];

// Ambil total habit selesai user
$totalDone = $pdo->prepare("SELECT COUNT(*) FROM habit_logs WHERE user_id = ?");
$totalDone->execute([$userId]);
$totalDone = (int)$totalDone->fetchColumn();

// Ambil streak
// Ambil streak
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

// Definisi semua badge
$allBadges = [
    ['key'=>'first_step',   'icon'=>'🌟', 'name'=>'First Step',      'desc'=>'Selesaikan 10 habit pertama',        'req'=>10,   'type'=>'total'],
    ['key'=>'on_fire',      'icon'=>'🔥', 'name'=>'On Fire',          'desc'=>'Selesaikan 50 habit',                'req'=>50,   'type'=>'total'],
    ['key'=>'century',      'icon'=>'💎', 'name'=>'Century Club',     'desc'=>'Selesaikan 100 habit',               'req'=>100,  'type'=>'total'],
    ['key'=>'rising_star',  'icon'=>'🚀', 'name'=>'Rising Star',      'desc'=>'Selesaikan 250 habit',               'req'=>250,  'type'=>'total'],
    ['key'=>'champion',     'icon'=>'👑', 'name'=>'Champion',         'desc'=>'Selesaikan 500 habit',               'req'=>500,  'type'=>'total'],
    ['key'=>'legend',       'icon'=>'⚡', 'name'=>'Legend',           'desc'=>'Selesaikan 1000 habit',              'req'=>1000, 'type'=>'total'],
    ['key'=>'streak_7',     'icon'=>'🌈', 'name'=>'Week Warrior',     'desc'=>'7 hari streak berturut-turut',        'req'=>7,    'type'=>'streak'],
    ['key'=>'streak_14',    'icon'=>'💪', 'name'=>'Fortnight Fighter', 'desc'=>'14 hari streak berturut-turut',      'req'=>14,   'type'=>'streak'],
    ['key'=>'streak_30',    'icon'=>'🏆', 'name'=>'Streak God',       'desc'=>'30 hari streak berturut-turut',       'req'=>30,   'type'=>'streak'],
    ['key'=>'streak_100',   'icon'=>'🌙', 'name'=>'100 Day Hero',     'desc'=>'100 hari streak berturut-turut',      'req'=>100,  'type'=>'streak'],
];

// Auto-unlock badge berdasarkan progress
$unlockedKeys = $pdo->prepare("SELECT badge_key FROM achievements WHERE user_id = ?");
$unlockedKeys->execute([$userId]);
$unlockedKeys = array_column($unlockedKeys->fetchAll(), 'badge_key', 'badge_key');

foreach ($allBadges as $badge) {
    if (isset($unlockedKeys[$badge['key']])) continue;

    $val = $badge['type'] === 'streak'
    ? $longestStreak
    : $totalDone;

    if ($val >= $badge['req']) {
        $pdo->prepare("INSERT IGNORE INTO achievements (user_id, badge_key, title, description, icon) VALUES (?,?,?,?,?)")
            ->execute([$userId, $badge['key'], $badge['name'], $badge['desc'], $badge['icon']]);
        $unlockedKeys[$badge['key']] = $badge['key'];
    }
}

// Hitung level
$levelDefs = [
    1 => ['name'=>'Pemula',     'req'=>0,    'next'=>10],
    2 => ['name'=>'Pejuang',    'req'=>10,   'next'=>50],
    3 => ['name'=>'Juara',      'req'=>50,   'next'=>100],
    4 => ['name'=>'Legenda',    'req'=>100,  'next'=>250],
    5 => ['name'=>'Maestro',    'req'=>250,  'next'=>500],
    6 => ['name'=>'God Mode',   'req'=>500,  'next'=>1000],
];
$currentLevel = 1;
foreach ($levelDefs as $lvl => $def) {
    if ($totalDone >= $def['req']) $currentLevel = $lvl;
}
$levelInfo  = $levelDefs[$currentLevel];
$nextLevel  = $levelDefs[$currentLevel + 1] ?? null;
$levelPct   = $nextLevel ? round((($totalDone - $levelInfo['req']) / ($nextLevel['req'] - $levelInfo['req'])) * 100) : 100;
$levelPct   = min(100, max(0, $levelPct));

$levelIcons = [1=>'🌱',2=>'⚔️',3=>'🏅',4=>'🏆',5=>'👑',6=>'⚡'];

$unlockedCount = count($unlockedKeys);
$totalBadges   = count($allBadges);

include 'header.php';
?>

<div class="page-header">
  <h1>Achievements 🏆</h1>
  <p>Kumpulkan badge dan naiki level kebiasaanmu</p>
</div>

<!-- Level Banner -->
<div style="background:linear-gradient(135deg,#8B7CF6,#B8AEFF);border-radius:20px;padding:24px;color:#fff;margin-bottom:20px;position:relative;overflow:hidden">
  <div style="position:absolute;right:-20px;top:-20px;font-size:100px;opacity:.15"><?= $levelIcons[$currentLevel] ?></div>
  <div style="display:flex;align-items:center;gap:20px">
    <div style="font-size:52px"><?= $levelIcons[$currentLevel] ?></div>
    <div style="flex:1">
      <div style="font-size:12px;opacity:.8;font-weight:600;letter-spacing:1px;text-transform:uppercase">LEVEL <?= $currentLevel ?></div>
      <div style="font-size:26px;font-weight:700;margin:2px 0"><?= $levelInfo['name'] ?></div>
      <div style="font-size:12px;opacity:.85"><?= $totalDone ?> habit selesai</div>
      <?php if ($nextLevel): ?>
        <div style="background:rgba(255,255,255,.25);border-radius:20px;height:8px;margin-top:12px;overflow:hidden">
          <div style="background:#fff;height:100%;border-radius:20px;width:<?= $levelPct ?>%;transition:width 1s ease"></div>
        </div>
        <div style="font-size:10px;opacity:.8;margin-top:5px"><?= $levelPct ?>% menuju Level <?= $currentLevel+1 ?> — <?= $nextLevel['name'] ?> (<?= $nextLevel['req'] ?> habit)</div>
      <?php else: ?>
        <div style="font-size:12px;opacity:.8;margin-top:8px">🎉 Level Maksimal! Kamu luar biasa!</div>
      <?php endif; ?>
    </div>
    <div style="text-align:center">
      <div style="font-size:28px;font-weight:700"><?= $unlockedCount ?>/<?= $totalBadges ?></div>
      <div style="font-size:11px;opacity:.8">badge terkumpul</div>
    </div>
  </div>
</div>

<!-- Stats Row -->
<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card stat-purple"><div class="label">Total Selesai</div><div class="value"><?= $totalDone ?></div><div class="sub">habit</div></div>
  <div class="stat-card stat-green"><div class="label">Badge Didapat</div><div class="value"><?= $unlockedCount ?></div><div class="sub">dari <?= $totalBadges ?></div></div>
  <div class="stat-card stat-orange"><div class="label">Streak Terbaik</div><div class="value"><?= $longestStreak ?></div><div class="sub">hari</div></div>
  <div class="stat-card stat-pink"><div class="label">Level Saat Ini</div><div class="value"><?= $currentLevel ?></div><div class="sub"><?= $levelInfo['name'] ?></div></div>
</div>

<!-- Progress Semua Level -->
<div class="card" style="margin-bottom:20px">
  <div class="section-title" style="margin-bottom:16px">Perjalanan Level</div>
  <div style="display:flex;align-items:center;gap:0;position:relative">
    <?php foreach ($levelDefs as $lvl => $def):
      $isReached  = $totalDone >= $def['req'];
      $isCurrent  = $lvl === $currentLevel;
    ?>
    <div style="flex:1;text-align:center;position:relative">
      <?php if ($lvl < count($levelDefs)): ?>
      <div style="position:absolute;top:20px;left:50%;right:-50%;height:4px;background:<?= $isReached ? 'var(--primary)' : 'var(--border)' ?>;z-index:0"></div>
      <?php endif; ?>
      <div style="position:relative;z-index:1;display:inline-flex;flex-direction:column;align-items:center;gap:6px">
        <div style="width:40px;height:40px;border-radius:50%;background:<?= $isReached ? 'var(--primary)' : 'var(--border)' ?>;display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:<?= $isCurrent ? '0 0 0 4px rgba(139,124,246,.3)' : 'none' ?>">
          <?= $isReached ? $levelIcons[$lvl] : '<span style="color:#bbb;font-size:14px">'.$lvl.'</span>' ?>
        </div>
        <div style="font-size:9px;font-weight:600;color:<?= $isReached ? 'var(--primary)' : 'var(--text-muted)' ?>"><?= $def['name'] ?></div>
        <div style="font-size:9px;color:var(--text-muted)"><?= $def['req'] ?>+</div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Badge Grid -->
<div class="section-title" style="margin-bottom:14px">
  Semua Badge
  <span style="font-size:12px;color:var(--text-muted);font-weight:400"><?= $unlockedCount ?> terbuka</span>
</div>

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px">
<?php foreach ($allBadges as $badge):
    $isUnlocked = isset($unlockedKeys[$badge['key']]);

    $val = $badge['type'] === 'streak'
    ? $longestStreak
    : $totalDone;

    $progPct = min(100, $badge['req'] > 0 ? round(($val / $badge['req']) * 100) : 0);
?>
<?php
    $unlockedAt = null;
    if ($isUnlocked) {
      $stmt = $pdo->prepare("SELECT unlocked_at FROM achievements WHERE user_id=? AND badge_key=?");
      $stmt->execute([$userId, $badge['key']]);
      $row = $stmt->fetch();
      $unlockedAt = $row ? date('d M Y', strtotime($row['unlocked_at'])) : null;
    }
  ?>
  <div style="background:var(--card);border-radius:18px;padding:18px;text-align:center;border:2px solid <?= $isUnlocked ? 'var(--primary)' : 'var(--border)' ?>;transition:all .25s;position:relative;overflow:hidden;box-shadow:var(--shadow)">
    <?php if ($isUnlocked): ?>
      <div style="position:absolute;top:8px;right:8px;background:var(--primary);color:#fff;font-size:9px;font-weight:700;padding:2px 8px;border-radius:20px">✓ UNLOCKED</div>
    <?php endif; ?>

    <div style="font-size:36px;margin-bottom:8px;<?= !$isUnlocked ? 'filter:grayscale(1);opacity:.4' : '' ?>"><?= $badge['icon'] ?></div>
    <div style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:4px"><?= $badge['name'] ?></div>
    <div style="font-size:11px;color:var(--text-muted);margin-bottom:10px"><?= $badge['desc'] ?></div>

    <?php if ($isUnlocked): ?>
      <div style="font-size:10px;color:var(--primary);font-weight:600">🎉 Diraih <?= $unlockedAt ?></div>
    <?php else: ?>
      <!-- Progress bar menuju badge -->
      <div style="background:var(--border);border-radius:6px;height:6px;overflow:hidden;margin-bottom:4px">
        <div style="background:var(--primary-light);height:100%;border-radius:6px;width:<?= $progPct ?>%;transition:width .8s ease"></div>
      </div>
      <div style="font-size:10px;color:var(--text-muted)"><?= $val ?> / <?= $badge['req'] ?> <?= $badge['type']==='streak' ? 'hari' : 'habit' ?></div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<?php include 'footer.php'; ?>
