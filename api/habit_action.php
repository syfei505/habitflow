<?php
require_once '../config/database.php';
requireLogin();
header('Content-Type: application/json');

$habitId = (int)($_POST['habit_id'] ?? 0);
$action  = $_POST['action'] ?? '';
$userId  = $_SESSION['user_id'];
$today   = date('Y-m-d');
$pdo     = getDB();

// Validasi habit milik user
$check = $pdo->prepare("SELECT id FROM habits WHERE id=? AND user_id=? AND is_active=1");
$check->execute([$habitId, $userId]);
if (!$check->fetch()) {
    echo json_encode(['success'=>false, 'message'=>'Habit tidak ditemukan']);
    exit();
}

if ($action === 'complete') {
    $pdo->prepare("INSERT IGNORE INTO habit_logs (habit_id, user_id, log_date, status) VALUES (?,?,?,'done')")
        ->execute([$habitId, $userId, $today]);

    // Update streak
    $lastActive = $pdo->prepare("SELECT last_active_date, current_streak FROM streaks WHERE user_id=?");
    $lastActive->execute([$userId]);
    $streakRow = $lastActive->fetch();
    $yesterday = date('Y-m-d', strtotime('-1 day'));

    if ($streakRow) {
        $newStreak = ($streakRow['last_active_date'] === $yesterday || $streakRow['last_active_date'] === $today)
            ? ($streakRow['last_active_date'] === $today ? $streakRow['current_streak'] : $streakRow['current_streak'] + 1)
            : 1;
        $pdo->prepare("UPDATE streaks SET current_streak=?, last_active_date=?, longest_streak=GREATEST(longest_streak,?) WHERE user_id=?")
            ->execute([$newStreak, $today, $newStreak, $userId]);
    }

    // Hitung completed today
    $todayDone = $pdo->prepare("SELECT COUNT(DISTINCT hl.id) FROM habit_logs hl WHERE hl.user_id=? AND hl.log_date=?");
    $todayDone->execute([$userId, $today]);

    // Update total_habits_done
    $pdo->prepare("UPDATE users SET total_habits_done = total_habits_done + 1 WHERE id=?")->execute([$userId]);

    echo json_encode(['success'=>true, 'done'=>true, 'completed_today'=>(int)$todayDone->fetchColumn()]);

} elseif ($action === 'undo') {
    $pdo->prepare("DELETE FROM habit_logs WHERE habit_id=? AND user_id=? AND log_date=?")
        ->execute([$habitId, $userId, $today]);

    $todayDone = $pdo->prepare("SELECT COUNT(*) FROM habit_logs WHERE user_id=? AND log_date=?");
    $todayDone->execute([$userId, $today]);

    $pdo->prepare("UPDATE users SET total_habits_done = GREATEST(0, total_habits_done - 1) WHERE id=?")->execute([$userId]);

    echo json_encode(['success'=>true, 'done'=>false, 'completed_today'=>(int)$todayDone->fetchColumn()]);
} else {
    echo json_encode(['success'=>false, 'message'=>'Action tidak valid']);
}
