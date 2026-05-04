<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');

// Block/Unblock / Role change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_block'])) {
        $uid = $_POST['user_id'];
        $current = $conn->query("SELECT blocked FROM users WHERE id=$uid")->fetch_assoc()['blocked'];
        $new = $current ? 0 : 1;
        $conn->query("UPDATE users SET blocked = $new WHERE id = $uid");
    } elseif (isset($_POST['change_role'])) {
        $uid = $_POST['user_id'];
        $role = $_POST['role'];
        $conn->prepare("UPDATE users SET role = ? WHERE id = ?")->bind_param("si", $role, $uid)->execute();
    }
    header("Location: users.php");
    exit;
}

$users = $conn->query("SELECT id, name, email, role, blocked FROM users ORDER BY id DESC");
?>

<div class="mb-6"><h1 class="text-3xl font-bold">👥 User Management</h1><p class="text-gray-400">Manage all registered users</p></div>

<div class="glass-card p-6">
    <div class="overflow-x-auto">
        <table class="data-table">
            <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php while($u = $users->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><?php echo htmlspecialchars($u['name']); ?></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td>
                        <form method="POST" style="display:inline-block">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <select name="role" onchange="this.form.submit()" class="bg-white/10 border border-white/20 rounded-lg px-2 py-1 text-sm">
                                <option value="client" <?php echo $u['role']=='client'?'selected':''; ?>>Client</option>
                                <option value="agent" <?php echo $u['role']=='agent'?'selected':''; ?>>Agent</option>
                                <option value="admin" <?php echo $u['role']=='admin'?'selected':''; ?>>Admin</option>
                            </select>
                            <input type="hidden" name="change_role" value="1">
                        </form>
                    </td>
                    <td><span class="status-badge <?php echo $u['blocked'] ? 'blocked' : 'active'; ?>"><?php echo $u['blocked'] ? 'Blocked' : 'Active'; ?></span></td>
                    <td>
                        <form method="POST" style="display:inline-block">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <button type="submit" name="toggle_block" class="btn-primary text-sm px-3 py-1"><?php echo $u['blocked'] ? 'Unblock' : 'Block'; ?></button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>