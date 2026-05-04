<?php
session_start();
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$host = 'localhost';
$user = 'root';
$pass = '';      // Change if you have a password
$db   = 'ue';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(["success" => false, "message" => "Email and password required"]);
        exit;
    }

    // Use 'name' column instead of 'fullname'
    $stmt = $conn->prepare("SELECT id, name, email, password, role, blocked FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user) {
        echo json_encode(["success" => false, "message" => "Email not found"]);
        exit;
    }

    if ($user['blocked'] == 1) {
        echo json_encode(["success" => false, "message" => "Account blocked. Contact admin."]);
        exit;
    }

    if (password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = strtolower($user['role']);

   $redirect = match ($_SESSION['user_role']) {
    'admin' => 'admin/index.php',   // ← now points to subfolder
    'agent' => 'agents/index.php',   // ← now points to subfolder
    default => 'user_dashboard.php',
};

        echo json_encode(["success" => true, "message" => "Login successful", "redirect" => $redirect]);
    } else {
        echo json_encode(["success" => false, "message" => "Invalid password"]);
    }
    exit;
}

// Registration (unchanged, but uses 'name' and 'fullname' is not needed)
if ($action === 'register') {
    $name = trim($_POST['fullname'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        echo json_encode(["success" => false, "message" => "All fields required"]);
        exit;
    }

    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "Email already registered"]);
        exit;
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $role = 'client';
    $blocked = 0;
    $stmt = $conn->prepare("INSERT INTO users (name, company, email, password, role, blocked) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssi", $name, $company, $email, $hashed, $role, $blocked);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Registration successful. Please login."]);
    } else {
        echo json_encode(["success" => false, "message" => "Registration failed"]);
    }
    exit;
}

echo json_encode(["success" => false, "message" => "Invalid action"]);
?>