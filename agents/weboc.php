<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');
$shipment_id = $_GET['shipment_id'] ?? 0;
$shipment = $conn->query("SELECT * FROM shipments WHERE id = $shipment_id AND assigned_agent_id = $agent_id")->fetch_assoc();

if (!$shipment) {
    echo '<div class="glass-card p-6">Invalid shipment or not assigned to you.</div>';
    require_once 'includes/footer.php';
    exit;
}
if ($shipment['locked_by'] != $agent_id) {
    echo '<div class="glass-card p-6">This shipment is locked by another agent or not locked by you.</div>';
    require_once 'includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step'])) {
    $new_step = (int)$_POST['step'];
    if ($new_step == $shipment['workflow_step'] + 1 || $new_step == $shipment['workflow_step']) {
        $conn->prepare("UPDATE shipments SET workflow_step = ?, step_updated_at = NOW() WHERE id = ?")->bind_param("ii", $new_step, $shipment_id)->execute();
        $action = "Workflow step updated to $new_step (WeBOC)";
        $conn->prepare("INSERT INTO agent_audit_log (agent_id, shipment_id, action) VALUES (?, ?, ?)")->bind_param("iis", $agent_id, $shipment_id, $action)->execute();
        $status_map = [1=>'Processing', 2=>'In WeBOC', 3=>'In WeBOC', 4=>'Cleared', 5=>'Dispatched', 6=>'Delivered'];
        if (isset($status_map[$new_step])) {
            $new_status = $status_map[$new_step];
            $conn->prepare("UPDATE shipments SET status = ? WHERE id = ?")->bind_param("si", $new_status, $shipment_id)->execute();
        }
        header("Location: weboc.php?shipment_id=$shipment_id");
        exit;
    }
}

$steps = [1=>'Accept Shipment',2=>'Create Goods Declaration (GD)',3=>'Process Documents',4=>'Clearance Completed',5=>'Dispatched',6=>'Delivered'];
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">⚙️ WeBOC Simulation Panel</h1>
    <p class="text-gray-400">Shipment: <?php echo htmlspecialchars($shipment['tracking_id']); ?></p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">📋 Workflow Steps</h2>
        <?php for($i=1; $i<=6; $i++): 
            $completed = ($i < $shipment['workflow_step']);
            $active = ($i == $shipment['workflow_step']);
        ?>
        <div class="workflow-step <?php echo $completed ? 'completed' : ($active ? 'active' : ''); ?>">
            <div class="w-8 h-8 rounded-full flex items-center justify-center <?php echo $completed ? 'bg-green-500/20 text-green-400' : ($active ? 'bg-union-gold/20 text-union-gold' : 'bg-white/10 text-gray-400'); ?>"><?php echo $i; ?></div>
            <div class="flex-1"><div class="font-medium"><?php echo $steps[$i]; ?></div>
            <?php if($active && $i<6): ?>
            <form method="POST" class="mt-2"><input type="hidden" name="step" value="<?php echo $i+1; ?>"><button type="submit" class="btn-primary text-sm px-4 py-1">Mark as <?php echo $steps[$i+1]; ?></button></form>
            <?php endif; ?></div>
            <?php if($completed): ?><i class="fas fa-check-circle text-green-400"></i><?php endif; ?>
        </div>
        <?php endfor; ?>
    </div>
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">📄 WeBOC Actions</h2>
        <div class="space-y-4">
            <div class="bg-white/5 p-4 rounded-lg">
                <div class="font-semibold">Goods Declaration (GD)</div>
                <div class="text-sm text-gray-400">Simulated customs form</div>
                <?php if($shipment['workflow_step'] >= 2): ?><div class="text-green-400 text-sm mt-2">✓ GD Created (Ref: GD-<?php echo $shipment['id']; ?>)</div>
                <?php else: ?><button onclick="alert('GD creation simulated (admin can implement later)')" class="btn-secondary text-sm mt-2 px-3 py-1">Create GD</button><?php endif; ?>
            </div>
            <div class="bg-white/5 p-4 rounded-lg">
                <div class="font-semibold">Risk Assessment</div>
                <div class="text-sm text-gray-400">Auto-calculated based on docs</div>
                <div class="text-yellow-400 text-sm mt-2">⚠️ Medium risk – document check required</div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>