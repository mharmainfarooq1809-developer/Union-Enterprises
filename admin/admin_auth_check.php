<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Database connection to verify role (in case session role is not set)
$conn = new mysqli('localhost', 'root', '', 'ue');
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$role = $user['role'] ? strtolower(trim($user['role'])) : '';
if (!$user || !in_array($role, ['admin', 'clearing_agent'])) {
    // Not authorized – redirect to client dashboard
    header('Location: ../dashboard.php');
    exit;
}

// Store normalized role in session for future use
$_SESSION['role'] = $role;
$conn->close();
?>