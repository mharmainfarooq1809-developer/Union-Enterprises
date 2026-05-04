<?php
require_once '../includes/db.php';
require_once 'includes/auth_check.php';   // if you have agent auth inside agents/includes/

// Lock shipment
if (isset($_GET['lock'])) {
    $ship_id = $_GET['lock'];
    $stmt = $conn->prepare("UPDATE shipments SET locked_by = ? WHERE id = ? AND locked_by IS NULL");
    $stmt->bind_param("is", $agent_id, $ship_id);
    $stmt->execute();

    $log = $conn->prepare("INSERT INTO agent_audit_log (agent_id, shipment_id, action) VALUES (?, ?, 'Locked shipment')");
    $log->bind_param("is", $agent_id, $ship_id);
    $log->execute();

    header("Location: shipments.php");
    exit;
}

// Release lock
if (isset($_GET['release'])) {
    $ship_id = $_GET['release'];
    $stmt = $conn->prepare("UPDATE shipments SET locked_by = NULL WHERE id = ? AND locked_by = ?");
    $stmt->bind_param("si", $ship_id, $agent_id);
    $stmt->execute();

    header("Location: shipments.php");
    exit;
}

// Fetch assigned shipments
$stmt = $conn->prepare("SELECT s.*, u.name as client_name 
                        FROM shipments s 
                        LEFT JOIN users u ON s.user_id = u.id 
                        WHERE s.assigned_agent_id = ? 
                        ORDER BY s.id DESC");
$stmt->bind_param("i", $agent_id);
$stmt->execute();
$shipments = $stmt->get_result();

require_once 'includes/header.php';
?>

<div class="mb-6"><h1 class="text-3xl font-bold">📦 Assigned Shipments</h1><p class="text-gray-400">Your workload</p></div>

<div class="glass-card p-6 overflow-x-auto">
    <table class="data-table">
        <thead>
            <tr><th>Tracking ID</th><th>Client</th><th>Route</th><th>Status</th><th>Workflow Step</th><th>Locked</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php while($s = $shipments->fetch_assoc()): ?>
            <?php $locked = $s['locked_by'] == $agent_id ? '🔒 You' : ($s['locked_by'] ? '🔒 Other' : '🔓 Free'); ?>
            <tr>
                <td><?php echo htmlspecialchars($s['tracking_id']); ?></td>
                <td><?php echo htmlspecialchars($s['client_name'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($s['origin'] . ' → ' . $s['destination']); ?></td>
                <td><span class="status-badge"><?php echo $s['status']; ?></span></td>
                <td>Step <?php echo $s['workflow_step']; ?>/6</td>
                <td><?php echo $locked; ?></td>
                <td class="actions">
                    <?php if($s['locked_by'] == $agent_id): ?>
                        <a href="?release=<?php echo urlencode($s['id']); ?>" class="btn-primary text-sm px-3 py-1">Release</a>
                        <a href="gd_workspace.php?shipment_id=<?php echo urlencode($s['id']); ?>" class="btn-primary text-sm px-3 py-1">📄 Process GD</a>
                    <?php elseif($s['locked_by'] == NULL): ?>
                        <a href="?lock=<?php echo urlencode($s['id']); ?>" class="btn-primary text-sm px-3 py-1">Lock & Process</a>
                    <?php else: ?>
                        <span class="text-gray-500">Locked by another agent</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if($shipments->num_rows == 0): ?>
            <tr><td colspan="7" class="text-center">No assigned shipments.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>