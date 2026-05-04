<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');

// Broadcast notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['broadcast'])) {
    $title = $_POST['title'];
    $message = $_POST['message'];
    $sent_to = $_POST['sent_to'];
    $stmt = $conn->prepare("INSERT INTO broadcast_notifications (title, message, sent_to) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $title, $message, $sent_to);
    $stmt->execute();
    // Also insert into user_notifications for each target user (simplified: all)
    if ($sent_to == 'all') {
        $users = $conn->query("SELECT id FROM users");
        while($u = $users->fetch_assoc()) {
            $ins = $conn->prepare("INSERT INTO user_notifications (user_id, title, message) VALUES (?, ?, ?)");
            $ins->bind_param("iss", $u['id'], $title, $message);
            $ins->execute();
        }
    }
    header("Location: notifications.php");
    exit;
}

$broadcasts = $conn->query("SELECT * FROM broadcast_notifications ORDER BY created_at DESC");
?>

<div class="mb-6"><h1 class="text-3xl font-bold">🔔 Notifications System</h1><p class="text-gray-400">Send alerts to users and agents</p></div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">📢 Send Broadcast</h2>
        <form method="POST" class="space-y-4">
            <input type="text" name="title" placeholder="Notification Title" class="w-full bg-white/10 border border-white/20 rounded-lg p-3" required>
            <textarea name="message" rows="3" placeholder="Message content..." class="w-full bg-white/10 border border-white/20 rounded-lg p-3" required></textarea>
            <select name="sent_to" class="w-full bg-white/10 border border-white/20 rounded-lg p-3">
                <option value="all">All Users</option>
                <option value="agents">Agents Only</option>
                <option value="clients">Clients Only</option>
            </select>
            <button type="submit" name="broadcast" class="btn-primary w-full">Send Notification</button>
        </form>
    </div>

    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">📜 Broadcast History</h2>
        <?php while($b = $broadcasts->fetch_assoc()): ?>
        <div class="border-b border-white/10 py-3">
            <div class="font-semibold"><?php echo htmlspecialchars($b['title']); ?></div>
            <div class="text-sm text-gray-400"><?php echo htmlspecialchars($b['message']); ?></div>
            <div class="text-xs text-gray-500 mt-1">Sent to: <?php echo $b['sent_to']; ?> | <?php echo $b['created_at']; ?></div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>