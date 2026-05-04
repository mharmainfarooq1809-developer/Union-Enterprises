<?php
require_once 'includes/auth_check.php';
require_once 'includes/db.php';

// Process form submissions FIRST (before any output)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_shipment'])) {
    $tracking_id = 'TRK-' . time() . rand(100, 999);
    $origin = $_POST['origin'];
    $destination = $_POST['destination'];
    $client_id = $_POST['client_id'];
    $agent_id = !empty($_POST['agent_id']) ? $_POST['agent_id'] : NULL;

    $stmt = $conn->prepare("INSERT INTO shipments (tracking_id, origin, destination, user_id, assigned_agent_id, status, workflow_step) VALUES (?, ?, ?, ?, ?, 'Pending', 1)");
    $stmt->bind_param("sssii", $tracking_id, $origin, $destination, $client_id, $agent_id);
    $stmt->execute();
    header("Location: shipments.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_shipment'])) {
    $id = $_POST['shipment_id'];
    $status = $_POST['status'];
    $agent_id = !empty($_POST['agent_id']) ? $_POST['agent_id'] : NULL;
    
    $stmt = $conn->prepare("UPDATE shipments SET status = ?, assigned_agent_id = ? WHERE id = ?");
    $stmt->bind_param("sii", $status, $agent_id, $id);
    $stmt->execute();
    header("Location: shipments.php");
    exit;
}

// NOW include header (which outputs HTML)
require_once 'includes/header.php';

// Fetch data for display
$shipments = $conn->query("SELECT s.*, u.name as client_name, a.name as agent_name 
                           FROM shipments s 
                           LEFT JOIN users u ON s.user_id = u.id 
                           LEFT JOIN users a ON s.assigned_agent_id = a.id 
                           ORDER BY s.id DESC");
$clients = $conn->query("SELECT id, name FROM users WHERE role = 'client'");
$agents = $conn->query("SELECT id, name FROM users WHERE role = 'agent'");
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">📦 Shipment Management</h1>
    <p class="text-gray-400">Create and assign shipments to agents</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Create New Shipment Form -->
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">➕ New Shipment</h2>
        <form method="POST" class="space-y-4">
            <input type="text" name="origin" placeholder="Origin (e.g., Shanghai)" class="w-full bg-white/10 border border-white/20 rounded-lg p-3" required>
            <input type="text" name="destination" placeholder="Destination (e.g., Karachi)" class="w-full bg-white/10 border border-white/20 rounded-lg p-3" required>
            <select name="client_id" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3">
                <option value="">-- Select Client --</option>
                <?php while($c = $clients->fetch_assoc()): ?>
                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                <?php endwhile; ?>
            </select>
            <select name="agent_id" class="w-full bg-white/10 border border-white/20 rounded-lg p-3">
                <option value="">-- Assign to Agent (optional) --</option>
                <?php $agents->data_seek(0); while($a = $agents->fetch_assoc()): ?>
                    <option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['name']); ?></option>
                <?php endwhile; ?>
            </select>
            <button type="submit" name="create_shipment" class="btn-primary w-full">Create Shipment</button>
        </form>
    </div>

    <!-- Existing Shipments List with Agent Assignment -->
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">📋 Existing Shipments</h2>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Tracking</th><th>Client</th><th>Route</th><th>Status</th><th>Agent</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php while($s = $shipments->fetch_assoc()): ?>
                    <form method="POST" class="inline">
                        <input type="hidden" name="shipment_id" value="<?php echo $s['id']; ?>">
                        <tr>
                            <td><?php echo $s['id']; ?></td>
                            <td><?php echo $s['tracking_id']; ?></td>
                            <td><?php echo htmlspecialchars($s['client_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($s['origin'] . ' → ' . $s['destination']); ?></td>
                            <td>
                                <select name="status" class="bg-white/10 border border-white/20 rounded-lg px-2 py-1 text-sm">
                                    <option <?php echo $s['status']=='Pending'?'selected':''; ?>>Pending</option>
                                    <option <?php echo $s['status']=='Processing'?'selected':''; ?>>Processing</option>
                                    <option <?php echo $s['status']=='In WeBOC'?'selected':''; ?>>In WeBOC</option>
                                    <option <?php echo $s['status']=='Cleared'?'selected':''; ?>>Cleared</option>
                                    <option <?php echo $s['status']=='Delivered'?'selected':''; ?>>Delivered</option>
                                </select>
                            </td>
                            <td>
                                <select name="agent_id" class="bg-white/10 border border-white/20 rounded-lg px-2 py-1 text-sm">
                                    <option value="">-- None --</option>
                                    <?php
                                    $all_agents = $conn->query("SELECT id, name FROM users WHERE role = 'agent'");
                                    while($a = $all_agents->fetch_assoc()):
                                    ?>
                                    <option value="<?php echo $a['id']; ?>" <?php echo $s['assigned_agent_id'] == $a['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($a['name']); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </td>
                            <td>
                                <button type="submit" name="update_shipment" class="btn-primary text-sm px-3 py-1">Save</button>
                            </td>
                        </tr>
                    </form>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>