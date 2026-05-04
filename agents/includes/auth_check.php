<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'agent') {
    header("Location: ../login.html");
    exit;
}
$agent_id = $_SESSION['user_id'];
$agent_name = $_SESSION['user_name'];
?>