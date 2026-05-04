<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');

// Add new agent
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_agent'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash('agent123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'agent')");
    $stmt->bind_param("sss", $name, $email, $password);
    $stmt->execute();
    header("Location: agents.php");
    exit;
}

// Assign shipment to agent
if (isset($_GET['assign'])) {
    $shipment_id = $_GET['assign'];
    $agent_id = $_GET['agent_id'];
    $conn->prepare("UPDATE shipments SET assigned_agent_id = ? WHERE id = ?")->bind_param("ii", $agent_id, $shipment_id)->execute();
    header("Location: agents.php");
    exit;
}

$agents = $conn->query("SELECT id, name, email FROM users WHERE role = 'agent'");
$shipments = $conn->query("SELECT id, tracking_id, status FROM shipments WHERE assigned_agent_id IS NULL LIMIT 20");
?>

<div class="mb-6"><h1 class="text-3xl font-bold">🧑 Agent Management</h1><p class="text-gray-400">Manage agents and assign shipments</p></div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">➕ Add New Agent</h2>
        <form method="POST" class="space-y-4">
            <input type="text" name="name" placeholder="Full Name" class="w-full bg-white/10 border border-white/20 rounded-lg p-3" required>
            <input type="email" name="email" placeholder="Email" class="w-full bg-white/10 border border-white/20 rounded-lg p-3" required>
            <button type="submit" name="add_agent" class="btn-primary w-full">Create Agent</button>
        </form>
    </div>

    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">📦 Unassigned Shipments</h2>
        <?php if($shipments->num_rows > 0): ?>
            <?php while($s = $shipments->fetch_assoc()): ?>
            <div class="flex justify-between items-center py-2 border-b border-white/10">
                <span><?php echo $s['tracking_id']; ?> (<?php echo $s['status']; ?>)</span>
                <form method="GET" class="inline">
                    <select name="agent_id" class="bg-white/10 border border-white/20 rounded-lg px-2 py-1 text-sm">
                        <?php $agents = $conn->query("SELECT id, name FROM users WHERE role = 'agent'"); ?>
                        <?php while($a = $agents->fetch_assoc()): ?>
                        <option value="<?php echo $a['id']; ?>"><?php echo $a['name']; ?></option>
                        <?php endwhile; ?>
                    </select>
                    <button type="submit" name="assign" value="<?php echo $s['id']; ?>" class="btn-primary text-sm px-3 py-1">Assign</button>
                </form>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">All shipments assigned</div>
        <?php endif; ?>
    </div>
</div>

<div class="glass-card mt-6">
    <h2 class="text-xl font-semibold mb-4">📋 Agent List</h2>
    <table class="data-table">
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Assigned Shipments</th></tr></thead>
        <tbody>
            <?php
            $agents_list = $conn->query("SELECT u.id, u.name, u.email, COUNT(s.id) as assigned_count FROM users u LEFT JOIN shipments s ON u.id = s.assigned_agent_id WHERE u.role = 'agent' GROUP BY u.id");
            while($a = $agents_list->fetch_assoc()):
            ?>
            <tr>
                <td><?php echo $a['id']; ?></td>
                <td><?php echo htmlspecialchars($a['name']); ?></td>
                <td><?php echo htmlspecialchars($a['email']); ?></td>
                <td><?php echo $a['assigned_count']; ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>