<?php
// Panggil requireLogin() sebelum include file ini
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Ambil streak user
$pdo = getDB();
$streak = $pdo->prepare("SELECT current_streak FROM streaks WHERE user_id = ?");
$streak->execute([$_SESSION['user_id']]);
$streakData = $streak->fetch();
$currentStreak = $streakData['current_streak'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'HabitFlow' ?> — HabitFlow</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="<?= isset($_COOKIE['dark_mode']) && $_COOKIE['dark_mode'] === '1' ? 'dark' : '' ?>">

<nav class="navbar">
  <div class="nav-brand">
    <span class="nav-logo">⚡</span>
    <span class="nav-title">HabitFlow</span>
  </div>
  <div class="nav-links">
    <a href="<?= APP_URL ?>/dashboard/home.php" class="nav-item <?= $currentPage === 'home' ? 'active' : '' ?>">
      <i class="fa fa-house"></i><span>Home</span>
    </a>
    <a href="<?= APP_URL ?>/dashboard/habits.php" class="nav-item <?= $currentPage === 'habits' ? 'active' : '' ?>">
      <i class="fa fa-list-check"></i><span>Habits</span>
    </a>
    <a href="<?= APP_URL ?>/dashboard/statistics.php" class="nav-item <?= $currentPage === 'statistics' ? 'active' : '' ?>">
      <i class="fa fa-chart-line"></i><span>Statistik</span>
    </a>
    <a href="<?= APP_URL ?>/dashboard/calendar.php" class="nav-item <?= $currentPage === 'calendar' ? 'active' : '' ?>">
      <i class="fa fa-calendar"></i><span>Kalender</span>
    </a>
    <a href="<?= APP_URL ?>/dashboard/mood.php" class="nav-item <?= $currentPage === 'mood' ? 'active' : '' ?>">
      <i class="fa fa-face-smile"></i><span>Mood</span>
    </a>
    <a href="<?= APP_URL ?>/dashboard/achievements.php" class="nav-item <?= $currentPage === 'achievements' ? 'active' : '' ?>">
      <i class="fa fa-trophy"></i><span>Badges</span>
    </a>
    <a href="<?= APP_URL ?>/dashboard/profile.php" class="nav-item <?= $currentPage === 'profile' ? 'active' : '' ?>">
      <i class="fa fa-user"></i><span>Profil</span>
    </a>
  </div>
  <div class="nav-right">
    <span class="streak-badge" title="Streak kamu saat ini">🔥 <?= $currentStreak ?></span>
    <button class="dark-toggle" onclick="toggleDark()" title="Toggle dark mode">
      <i class="fa <?= isset($_COOKIE['dark_mode']) && $_COOKIE['dark_mode'] === '1' ? 'fa-sun' : 'fa-moon' ?>"></i>
    </button>
    <a href="<?= APP_URL ?>/auth/logout.php" class="logout-btn" title="Logout">
      <i class="fa fa-right-from-bracket"></i>
    </a>
  </div>
</nav>
<div class="main-wrapper">
