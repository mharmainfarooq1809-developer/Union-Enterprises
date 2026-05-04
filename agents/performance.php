<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');
$total_assigned = $conn->query("SELECT COUNT(*) as cnt FROM shipments WHERE assigned_agent_id = $agent_id")->fetch_assoc()['cnt'];
$completed = $conn->query("SELECT COUNT(*) as cnt FROM shipments WHERE assigned_agent_id = $agent_id AND status = 'Delivered'")->fetch_assoc()['cnt'];
$in_progress = $conn->query("SELECT COUNT(*) as cnt FROM shipments WHERE assigned_agent_id = $agent_id AND status NOT IN ('Delivered')")->fetch_assoc()['cnt'];
$avg_time = $conn->query("SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, step_updated_at)) as avg_hours FROM shipments WHERE assigned_agent_id = $agent_id AND step_updated_at IS NOT NULL")->fetch_assoc()['avg_hours'];
$avg_time_display = $avg_time ? round($avg_time,1).' hours' : 'N/A';
$success_rate = $total_assigned > 0 ? round(($completed/$total_assigned)*100,1) : 0;
$recent_completed = $conn->query("SELECT tracking_id, updated_at FROM shipments WHERE assigned_agent_id = $agent_id AND status = 'Delivered' ORDER BY updated_at DESC LIMIT 5");
?>

<div class="mb-6"><h1 class="text-3xl font-bold">📈 My Performance</h1><p class="text-gray-400">Track your efficiency and completed tasks</p></div>
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
    <div class="glass-card text-center"><div class="text-3xl font-bold text-union-gold"><?php echo $total_assigned; ?></div><div class="text-sm">Total Assigned</div></div>
    <div class="glass-card text-center"><div class="text-3xl font-bold text-union-gold"><?php echo $completed; ?></div><div class="text-sm">Completed</div></div>
    <div class="glass-card text-center"><div class="text-3xl font-bold text-union-gold"><?php echo $in_progress; ?></div><div class="text-sm">In Progress</div></div>
    <div class="glass-card text-center"><div class="text-3xl font-bold text-union-gold"><?php echo $success_rate; ?>%</div><div class="text-sm">Success Rate</div></div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="glass-card"><h2 class="text-xl font-semibold mb-4">⏱️ Average Processing Time</h2><div class="text-4xl font-bold text-union-gold text-center py-6"><?php echo $avg_time_display; ?></div><p class="text-center text-gray-400">From assignment to delivery</p></div>
    <div class="glass-card"><h2 class="text-xl font-semibold mb-4">✅ Recently Completed</h2><?php if($recent_completed->num_rows>0): ?><?php while($row=$recent_completed->fetch_assoc()): ?><div class="flex justify-between py-2 border-b border-white/10"><span><?php echo htmlspecialchars($row['tracking_id']); ?></span><span class="text-gray-400"><?php echo $row['updated_at']; ?></span></div><?php endwhile; ?><?php else: ?><div class="empty-state">No completed shipments yet.</div><?php endif; ?></div>
</div>
<div class="glass-card mt-6"><h2 class="text-xl font-semibold mb-4">📊 Workload Overview</h2><div class="grid grid-cols-3 gap-4 text-center"><div><div class="text-sm text-gray-400">Processing</div><div class="text-xl font-bold"><?php echo $conn->query("SELECT COUNT(*) as cnt FROM shipments WHERE assigned_agent_id = $agent_id AND status='Processing'")->fetch_assoc()['cnt']; ?></div></div><div><div class="text-sm text-gray-400">In WeBOC</div><div class="text-xl font-bold"><?php echo $conn->query("SELECT COUNT(*) as cnt FROM shipments WHERE assigned_agent_id = $agent_id AND status='In WeBOC'")->fetch_assoc()['cnt']; ?></div></div><div><div class="text-sm text-gray-400">Cleared</div><div class="text-xl font-bold"><?php echo $conn->query("SELECT COUNT(*) as cnt FROM shipments WHERE assigned_agent_id = $agent_id AND status='Cleared'")->fetch_assoc()['cnt']; ?></div></div></div></div>

<?php require_once 'includes/footer.php'; ?>