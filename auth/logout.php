<?php
require_once '../config/database.php';
session_start();
session_destroy();
setcookie('remember_token', '', time() - 3600, '/');
redirect('/auth/login.php');
