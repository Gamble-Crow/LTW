<?php
session_start();

if (!empty($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}

header('Location: pages/login.php');
exit;
