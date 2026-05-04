<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $company = $_POST['company'];
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, company=? WHERE id=?");
        $stmt->bind_param("sssi", $name, $email, $company, $user_id);
        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
            $msg = '<div class="bg-green-600/20 text-green-400 p-3 rounded-lg mb-4">Profile updated.</div>';
            $user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
        }
    } elseif (isset($_POST['change_password'])) {
        $new_pass = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param("si", $new_pass, $user_id);
        if ($stmt->execute()) $msg = '<div class="bg-green-600/20 text-green-400 p-3 rounded-lg mb-4">Password changed.</div>';
    }
}
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">👤 My Profile</h1>
    <p class="text-gray-400">Manage your account information.</p>
</div>

<?php echo $msg; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="glass-card p-6">
        <h2 class="text-xl font-semibold mb-4">Personal Information</h2>
        <form method="POST">
            <div class="space-y-4">
                <div><label class="block text-sm mb-1">Full Name</label><input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
                <div><label class="block text-sm mb-1">Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
                <div><label class="block text-sm mb-1">Company</label><input type="text" name="company" value="<?php echo htmlspecialchars($user['company'] ?? ''); ?>" class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
                <button type="submit" name="update_profile" class="btn-primary w-full md:w-auto">Save Changes</button>
            </div>
        </form>
    </div>

    <div class="glass-card p-6">
        <h2 class="text-xl font-semibold mb-4">Change Password</h2>
        <form method="POST">
            <div class="space-y-4">
                <div><label class="block text-sm mb-1">New Password</label><input type="password" name="new_password" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
                <button type="submit" name="change_password" class="btn-primary w-full md:w-auto">Update Password</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>