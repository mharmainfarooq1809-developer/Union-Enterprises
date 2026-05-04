<?php require_once 'includes/auth_check.php'; require_once 'includes/header.php'; ?>
<?php
$conn = new mysqli('localhost', 'root', '', 'ue');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $gd_id = $_POST['gd_id'];
    $action = $_POST['action'];
    $status = ($action === 'approve') ? 'Approved' : 'Rejected';
    $stmt = $conn->prepare("UPDATE goods_declarations SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $gd_id);
    $stmt->execute();

    // Also log to agent audit for that shipment
    $gd_info = $conn->query("SELECT shipment_id FROM goods_declarations WHERE id = $gd_id")->fetch_assoc();
    if ($gd_info) {
        $log = $conn->prepare("INSERT INTO agent_audit_log (agent_id, shipment_id, action, details) VALUES (0, ?, 'GD Review', ?)");
        $log->bind_param("is", $gd_info['shipment_id'], $action);
        $log->execute();
    }
    $msg = "GD #$gd_id $status.";
}

$gds = $conn->query("SELECT gd.*, s.tracking_id, u.name as agent_name 
                     FROM goods_declarations gd
                     JOIN shipments s ON gd.shipment_id = s.id
                     JOIN users u ON s.assigned_agent_id = u.id
                     WHERE gd.status IN ('Submitted', 'Under Review')
                     ORDER BY gd.submitted_at DESC");
?>
<div class="mb-6"><h1 class="text-3xl font-bold">📋 GD Management</h1><p class="text-gray-400">Approve or reject Goods Declarations</p></div>
<?php if(isset($msg)): ?><div class="bg-green-600/20 text-green-400 p-3 rounded-lg mb-4"><?php echo $msg; ?></div><?php endif; ?>
<div class="glass-card p-6 overflow-x-auto">
    <table class="data-table">
        <thead><tr><th>GD #</th><th>Shipment</th><th>Agent</th><th>Goods</th><th>Value</th><th>Submitted</th><th>Actions</th></tr></thead>
        <tbody>
            <?php while($gd = $gds->fetch_assoc()): ?>
            <tr>
                <td><?php echo $gd['declaration_number']; ?></td>
                <td><?php echo $gd['tracking_id']; ?></td>
                <td><?php echo $gd['agent_name']; ?></td>
                <td><?php echo htmlspecialchars(substr($gd['goods_description'],0,30)); ?>…</td>
                <td><?php echo $gd['currency'] . ' ' . number_format($gd['value'],2); ?></td>
                <td><?php echo $gd['submitted_at']; ?></td>
                <td>
                    <form method="POST" style="display:inline-block">
                        <input type="hidden" name="gd_id" value="<?php echo $gd['id']; ?>">
                        <button type="submit" name="action" value="approve" class="btn-primary text-sm px-3 py-1">Approve</button>
                        <button type="submit" name="action" value="reject" class="btn-danger text-sm px-3 py-1">Reject</button>
                    </form>
                 </td>
             </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php require_once 'includes/footer.php'; ?>