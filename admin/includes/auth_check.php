<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.html");
    exit;
}
$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];
?>