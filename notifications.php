<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');
// Mark all as read
if (isset($_GET['mark_read'])) {
    $conn->query("UPDATE user_notifications SET is_read = 1 WHERE user_id = $user_id");
    header("Location: notifications.php");
    exit;
}
$notifications = $conn->query("SELECT * FROM user_notifications WHERE user_id = $user_id ORDER BY created_at DESC");
?>

<div class="mb-6 flex justify-between items-center">
    <div><h1 class="text-3xl font-bold">🔔 Notifications</h1><p class="text-gray-400">System updates and alerts.</p></div>
    <a href="?mark_read=1" class="text-sm text-union-gold">Mark all as read</a>
</div>

<div class="space-y-4">
    <?php while($n = $notifications->fetch_assoc()): ?>
    <div class="glass-card p-4 <?php echo $n['is_read'] ? 'opacity-70' : 'border-l-4 border-union-gold'; ?>">
        <div class="flex justify-between">
            <h3 class="font-semibold"><?php echo htmlspecialchars($n['title']); ?></h3>
            <span class="text-xs text-gray-400"><?php echo $n['created_at']; ?></span>
        </div>
        <p class="text-sm text-gray-300 mt-1"><?php echo nl2br(htmlspecialchars($n['message'])); ?></p>
    </div>
    <?php endwhile; ?>
    <?php if($notifications->num_rows == 0): ?><div class="glass-card p-6 text-center">No notifications yet.</div><?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>