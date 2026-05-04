<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');
$ship_id = $_GET['shipment_id'] ?? 0;
$shipment = $conn->query("SELECT * FROM shipments WHERE id = $ship_id AND assigned_agent_id = $agent_id")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['doc_file'])) {
    $doc_type = $_POST['doc_type'];
    $filename = $_FILES['doc_file']['name'];
    $conn->prepare("INSERT INTO agent_audit_log (agent_id, shipment_id, action, details) VALUES (?, ?, 'Uploaded document', ?)")->bind_param("iis", $agent_id, $ship_id, $doc_type . ': ' . $filename)->execute();
    $msg = "Document '$filename' uploaded (simulated).";
}
$docs = $conn->query("SELECT details, created_at FROM agent_audit_log WHERE agent_id = $agent_id AND shipment_id = $ship_id AND action = 'Uploaded document' ORDER BY created_at DESC");
?>

<div class="mb-6"><h1 class="text-3xl font-bold">📄 Document Handling</h1><p class="text-gray-400">Attach documents to shipments</p></div>

<form method="GET" class="glass-card p-6 mb-6">
    <label class="block text-sm mb-2">Select Shipment</label>
    <select name="shipment_id" class="bg-white/10 border border-white/20 rounded-lg p-3 w-full md:w-auto" onchange="this.form.submit()">
        <option value="">-- Choose --</option>
        <?php $agent_shipments = $conn->query("SELECT id, tracking_id FROM shipments WHERE assigned_agent_id = $agent_id");
        while($s = $agent_shipments->fetch_assoc()): ?>
        <option value="<?php echo $s['id']; ?>" <?php echo $ship_id == $s['id'] ? 'selected' : ''; ?>><?php echo $s['tracking_id']; ?></option>
        <?php endwhile; ?>
    </select>
</form>

<?php if($shipment): ?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="glass-card"><h2 class="text-xl font-semibold mb-4">📎 Upload Document</h2>
        <?php if(isset($msg)): ?><div class="bg-green-600/20 text-green-400 p-3 rounded-lg mb-4"><?php echo $msg; ?></div><?php endif; ?>
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <select name="doc_type" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3"><option>Invoice</option><option>Bill of Lading</option><option>Packing List</option><option>Customs Declaration</option></select>
            <input type="file" name="doc_file" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3">
            <button type="submit" class="btn-primary">Upload</button>
        </form>
    </div>
    <div class="glass-card"><h2 class="text-xl font-semibold mb-4">📂 Uploaded Documents</h2>
        <?php if($docs->num_rows > 0): ?>
            <?php while($d = $docs->fetch_assoc()): ?>
            <div class="flex justify-between py-2 border-b border-white/10 text-sm"><span><?php echo htmlspecialchars($d['details']); ?></span><span class="text-gray-400"><?php echo $d['created_at']; ?></span></div>
            <?php endwhile; ?>
        <?php else: ?><div class="empty-state">No documents uploaded yet.</div><?php endif; ?>
    </div>
</div>
<?php else: ?><div class="glass-card p-6">Please select a shipment to manage documents.</div><?php endif; ?>

<?php require_once 'includes/footer.php'; ?>