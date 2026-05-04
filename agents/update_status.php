<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');
$ship_id = $_GET['shipment_id'] ?? 0;
$error = null;

// Verify shipment belongs to agent
$stmt = $conn->prepare("SELECT * FROM shipments WHERE id = ? AND assigned_agent_id = ?");
$stmt->bind_param("si", $ship_id, $agent_id);
$stmt->execute();
$shipment = $stmt->get_result()->fetch_assoc();

if (!$shipment) {
    $error = "Shipment not found or not assigned to you.";
} else {
    // Check GD status
    $gd_check = $conn->prepare("SELECT status FROM goods_declarations WHERE shipment_id = ?");
    $gd_check->bind_param("s", $ship_id);
    $gd_check->execute();
    $gd = $gd_check->get_result()->fetch_assoc();

    if (!$gd || $gd['status'] !== 'Approved') {
        $error = "❌ You cannot update status until the Goods Declaration is approved by customs.";
    }
}

// Process status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update']) && !$error) {
    $new_status = $_POST['status'];
    $conn->prepare("UPDATE shipments SET status = ? WHERE id = ?")->bind_param("si", $new_status, $ship_id)->execute();
    $conn->prepare("INSERT INTO agent_audit_log (agent_id, shipment_id, action, details) VALUES (?, ?, 'Updated status', ?)")->bind_param("iis", $agent_id, $ship_id, $new_status)->execute();

    // If status is Delivered, also update workflow step
    if ($new_status == 'Delivered') {
        $conn->prepare("UPDATE shipments SET workflow_step = 6 WHERE id = ?")->bind_param("i", $ship_id)->execute();
    }
    header("Location: update_status.php?shipment_id=$ship_id");
    exit;
}
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">🔄 Status Update</h1>
    <p class="text-gray-400">Change shipment progress (only after GD approval)</p>
</div>

<form method="GET" class="glass-card p-6 mb-6">
    <label class="block text-sm mb-2">Select Shipment</label>
    <select name="shipment_id" class="bg-white/10 border border-white/20 rounded-lg p-3 w-full md:w-auto" onchange="this.form.submit()">
        <option value="">-- Choose --</option>
        <?php
        $agent_shipments = $conn->query("SELECT id, tracking_id FROM shipments WHERE assigned_agent_id = $agent_id");
        while($s = $agent_shipments->fetch_assoc()):
        ?>
        <option value="<?php echo $s['id']; ?>" <?php echo $ship_id == $s['id'] ? 'selected' : ''; ?>><?php echo $s['tracking_id']; ?></option>
        <?php endwhile; ?>
    </select>
</form>

<?php if ($ship_id && $shipment): ?>
<div class="glass-card p-6">
    <h2 class="text-xl font-semibold mb-4">Shipment <?php echo htmlspecialchars($shipment['tracking_id']); ?></h2>
    <div class="mb-4"><span class="text-gray-400">Current Status:</span> <span class="status-badge"><?php echo $shipment['status']; ?></span></div>

    <?php if ($error): ?>
        <div class="bg-red-600/20 text-red-400 p-3 rounded-lg mb-4"><?php echo $error; ?></div>
    <?php else: ?>
        <form method="POST" class="space-y-4">
            <select name="status" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3">
                <option <?php echo $shipment['status']=='Processing'?'selected':''; ?>>Processing</option>
                <option <?php echo $shipment['status']=='In WeBOC'?'selected':''; ?>>In WeBOC</option>
                <option <?php echo $shipment['status']=='Cleared'?'selected':''; ?>>Cleared</option>
                <option <?php echo $shipment['status']=='Dispatched'?'selected':''; ?>>Dispatched</option>
                <option <?php echo $shipment['status']=='Delivered'?'selected':''; ?>>Delivered</option>
            </select>
            <button type="submit" name="update" class="btn-primary">Update Status</button>
        </form>
    <?php endif; ?>
</div>
<?php elseif ($ship_id): ?>
<div class="glass-card p-6">Shipment not found or not assigned to you.</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>