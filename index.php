<?php
require_once 'config/database.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['user_id'])) {
    redirect('/dashboard/home.php');
} else {
    redirect('/auth/login.php');
}
