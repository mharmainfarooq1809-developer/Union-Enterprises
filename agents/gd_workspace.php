<?php
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$conn = new mysqli('localhost', 'root', '', 'ue');
$shipment_id = $_GET['shipment_id'] ?? 0;

// Verify shipment belongs to agent
$stmt = $conn->prepare("SELECT s.*, u.name as client_name FROM shipments s LEFT JOIN users u ON s.user_id = u.id WHERE s.id = ? AND s.assigned_agent_id = ?");
$stmt->bind_param("si", $shipment_id, $agent_id);
$stmt->execute();
$shipment = $stmt->get_result()->fetch_assoc();

if (!$shipment) {
    echo '<div class="glass-card p-6 text-center">❌ Shipment not found or not assigned to you.</div>';
    require_once 'includes/footer.php';
    exit;
}

// Check for existing GD
$gd_check = $conn->prepare("SELECT * FROM goods_declarations WHERE shipment_id = ?");
$gd_check->bind_param("s", $shipment_id);
$gd_check->execute();
$gd = $gd_check->get_result()->fetch_assoc();

// Save draft
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_gd'])) {
    $decl_type = $_POST['declaration_type'];
    $goods_desc = $_POST['goods_description'];
    $hs_code = $_POST['hs_code'];
    $quantity = (int)$_POST['quantity'];
    $weight = (float)$_POST['weight'];
    $value = (float)$_POST['value'];
    $currency = $_POST['currency'];

    if ($gd) {
        $stmt = $conn->prepare("UPDATE goods_declarations SET declaration_type=?, goods_description=?, hs_code=?, quantity=?, weight=?, value=?, currency=? WHERE shipment_id=?");
        $stmt->bind_param("sssiddss", $decl_type, $goods_desc, $hs_code, $quantity, $weight, $value, $currency, $shipment_id);
        $stmt->execute();
        $msg = "Goods Declaration updated.";
    } else {
        $decl_number = 'GD-' . date('Ymd') . '-' . rand(100, 999);
        $stmt = $conn->prepare("INSERT INTO goods_declarations (shipment_id, declaration_number, declaration_type, goods_description, hs_code, quantity, weight, value, currency, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Draft')");
        $stmt->bind_param("sssssidds", $shipment_id, $decl_number, $decl_type, $goods_desc, $hs_code, $quantity, $weight, $value, $currency);
        $stmt->execute();
        $msg = "Goods Declaration created: $decl_number";
    }

    $log = $conn->prepare("INSERT INTO agent_audit_log (agent_id, shipment_id, action, details) VALUES (?, ?, 'GD Workspace', ?)");
    $log->bind_param("iis", $agent_id, $shipment_id, $msg);
    $log->execute();

    // Refresh GD
    $gd_check->execute();
    $gd = $gd_check->get_result()->fetch_assoc();
}

// Submit to customs (agent)
if (isset($_GET['submit_gd']) && $gd && $gd['status'] == 'Draft') {
    $sub = $conn->prepare("UPDATE goods_declarations SET status = 'Submitted', submitted_at = NOW() WHERE shipment_id = ?");
    $sub->bind_param("s", $shipment_id);
    $sub->execute();
    $log = $conn->prepare("INSERT INTO agent_audit_log (agent_id, shipment_id, action, details) VALUES (?, ?, 'GD Submitted', 'Submitted to customs')");
    $log->bind_param("ii", $agent_id, $shipment_id);
    $log->execute();
    $gd_check->execute();
    $gd = $gd_check->get_result()->fetch_assoc();
    $msg = "Goods Declaration submitted for review.";
}

// Use values
$decl_type = $gd['declaration_type'] ?? 'Import';
$goods_desc = $gd['goods_description'] ?? '';
$hs_code = $gd['hs_code'] ?? '';
$quantity = $gd['quantity'] ?? '';
$weight = $gd['weight'] ?? '';
$value = $gd['value'] ?? '';
$currency = $gd['currency'] ?? 'USD';
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">📄 Goods Declaration Workspace</h1>
    <p class="text-gray-400">Shipment: <?php echo htmlspecialchars($shipment['tracking_id']); ?> | Client: <?php echo htmlspecialchars($shipment['client_name']); ?></p>
</div>

<?php if (isset($msg)): ?>
<div class="bg-green-600/20 text-green-400 p-4 rounded-lg mb-6"><?php echo $msg; ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">📝 Declaration Details</h2>
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm mb-1">Declaration Type</label>
                <select name="declaration_type" class="w-full bg-white/10 border border-white/20 rounded-lg p-3">
                    <option value="Import" <?php echo $decl_type == 'Import' ? 'selected' : ''; ?>>Import</option>
                    <option value="Export" <?php echo $decl_type == 'Export' ? 'selected' : ''; ?>>Export</option>
                    <option value="Transit" <?php echo $decl_type == 'Transit' ? 'selected' : ''; ?>>Transit</option>
                </select>
            </div>
            <div>
                <label class="block text-sm mb-1">Goods Description</label>
                <textarea name="goods_description" rows="3" class="w-full bg-white/10 border border-white/20 rounded-lg p-3"><?php echo htmlspecialchars($goods_desc); ?></textarea>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm mb-1">HS Code</label><input type="text" name="hs_code" value="<?php echo htmlspecialchars($hs_code); ?>" class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
                <div><label class="block text-sm mb-1">Quantity</label><input type="number" name="quantity" value="<?php echo $quantity; ?>" class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm mb-1">Weight (kg)</label><input type="number" step="0.01" name="weight" value="<?php echo $weight; ?>" class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
                <div><label class="block text-sm mb-1">Value</label><div class="flex gap-2"><input type="number" step="0.01" name="value" value="<?php echo $value; ?>" class="flex-1 bg-white/10 border border-white/20 rounded-lg p-3"><select name="currency" class="w-24 bg-white/10 border border-white/20 rounded-lg p-3"><option value="USD" <?php echo $currency=='USD'?'selected':''; ?>>USD</option><option value="EUR" <?php echo $currency=='EUR'?'selected':''; ?>>EUR</option><option value="GBP" <?php echo $currency=='GBP'?'selected':''; ?>>GBP</option></select></div></div>
            </div>
            <div class="flex gap-4 pt-2">
                <button type="submit" name="save_gd" class="btn-primary">💾 Save Draft</button>
                <?php if ($gd && $gd['status'] == 'Draft'): ?>
                <a href="?shipment_id=<?php echo $shipment_id; ?>&submit_gd=1" class="btn-primary bg-blue-600 hover:bg-blue-700" onclick="return confirm('Submit this declaration to customs?')">📤 Submit to Customs</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">📋 Declaration Status</h2>
        <?php if ($gd): ?>
            <div class="space-y-4">
                <div class="flex justify-between py-2 border-b border-white/10"><span class="text-gray-400">Declaration Number</span><span class="font-semibold"><?php echo $gd['declaration_number']; ?></span></div>
                <div class="flex justify-between py-2 border-b border-white/10"><span class="text-gray-400">Status</span><span class="status-badge <?php echo strtolower($gd['status']); ?>"><?php echo $gd['status']; ?></span></div>
                <div class="flex justify-between py-2 border-b border-white/10"><span class="text-gray-400">Submitted On</span><span><?php echo $gd['submitted_at'] ?? 'Not yet'; ?></span></div>
                <?php if ($gd['status'] == 'Submitted'): ?>
                    <div class="bg-yellow-600/20 text-yellow-400 p-3 rounded-lg mt-4">⏳ Under review by customs.</div>
                <?php elseif ($gd['status'] == 'Approved'): ?>
                    <div class="bg-green-600/20 text-green-400 p-3 rounded-lg mt-4">
                        ✅ Declaration approved! 
                        <a href="update_status.php?shipment_id=<?php echo $shipment_id; ?>" class="text-union-gold underline ml-2">Update shipment status →</a>
                    </div>
                <?php elseif ($gd['status'] == 'Rejected'): ?>
                    <div class="bg-red-600/20 text-red-400 p-3 rounded-lg mt-4">❌ Rejected. Please correct and resubmit.</div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">No declaration yet. Fill the form to start.</div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>