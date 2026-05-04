<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');

$assigned_count = $conn->query("SELECT COUNT(*) as cnt FROM shipments WHERE assigned_agent_id = $agent_id AND status != 'Delivered'")->fetch_assoc()['cnt'];
$weboctasks = $conn->query("SELECT COUNT(*) as cnt FROM shipments WHERE assigned_agent_id = $agent_id AND workflow_step < 4")->fetch_assoc()['cnt'];
$notif_count = $conn->query("SELECT COUNT(*) as cnt FROM agent_notifications WHERE agent_id = $agent_id AND is_read = 0")->fetch_assoc()['cnt'];
$recent_actions = $conn->query("SELECT * FROM agent_audit_log WHERE agent_id = $agent_id ORDER BY created_at DESC LIMIT 5");
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">Agent Dashboard</h1>
    <p class="text-gray-400">Welcome back, <?php echo htmlspecialchars($agent_name); ?> 👷</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
    <div class="glass-card text-center"><div class="text-3xl font-bold text-union-gold"><?php echo $assigned_count; ?></div><div class="text-sm">Assigned Shipments</div></div>
    <div class="glass-card text-center"><div class="text-3xl font-bold text-union-gold"><?php echo $weboctasks; ?></div><div class="text-sm">WeBOC Tasks Pending</div></div>
    <div class="glass-card text-center"><div class="text-3xl font-bold text-union-gold"><?php echo $notif_count; ?></div><div class="text-sm">Unread Notifications</div></div>
    <div class="glass-card text-center"><div class="text-3xl font-bold text-union-gold">-</div><div class="text-sm">Completed This Week</div></div>
</div>

<div class="glass-card">
    <h2 class="text-xl font-semibold mb-4">📋 Recent Activity Log</h2>
    <?php if($recent_actions->num_rows > 0): ?>
        <?php while($log = $recent_actions->fetch_assoc()): ?>
        <div class="flex justify-between py-2 border-b border-white/10 text-sm">
            <span><?php echo htmlspecialchars($log['action']); ?></span>
            <span class="text-gray-400"><?php echo $log['created_at']; ?></span>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">No recent activity.</div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>