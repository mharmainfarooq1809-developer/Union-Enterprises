<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$host = 'localhost'; $user = 'root'; $pass = ''; $db = 'ue';
$conn = new mysqli($host, $user, $pass, $db);
$tracking_id = $_GET['tracking_id'] ?? '';
$shipment = null;
if ($tracking_id) {
    $stmt = $conn->prepare("SELECT * FROM user_shipments WHERE user_id = ? AND tracking_id = ?");
    $stmt->bind_param("is", $user_id, $tracking_id);
    $stmt->execute();
    $shipment = $stmt->get_result()->fetch_assoc();
}
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">📍 Track Shipment</h1>
    <p class="text-gray-400">Enter your tracking ID to see real-time progress.</p>
</div>

<div class="glass-card p-6 mb-8">
    <form method="GET" class="flex flex-col md:flex-row gap-4">
        <input type="text" name="tracking_id" value="<?php echo htmlspecialchars($tracking_id); ?>" placeholder="e.g., TRK-1001" class="flex-1 bg-white/10 border border-white/20 rounded-lg px-4 py-3 focus:outline-none focus:border-union-gold">
        <button type="submit" class="btn-primary px-6 py-3">Track</button>
    </form>
</div>

<?php if ($shipment): ?>
<div class="glass-card p-6">
    <h2 class="text-xl font-semibold mb-4">Shipment <?php echo $shipment['tracking_id']; ?></h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div><strong>Origin:</strong> <?php echo $shipment['origin']; ?></div>
        <div><strong>Destination:</strong> <?php echo $shipment['destination']; ?></div>
        <div><strong>Current Status:</strong> <span class="status-badge <?php echo $shipment['status']; ?>"><?php echo $shipment['status']; ?></span></div>
        <div><strong>Last Update:</strong> <?php echo $shipment['updated_at']; ?></div>
    </div>
    <div class="timeline-steps flex justify-between items-center flex-wrap gap-2 mt-4">
        <?php
        $steps = ['Created', 'Processing', 'In WeBOC', 'Cleared', 'Delivered'];
        $currentStep = array_search($shipment['status'], $steps);
        foreach ($steps as $idx => $step): ?>
            <div class="flex-1 text-center">
                <div class="w-8 h-8 rounded-full mx-auto <?php echo $idx <= $currentStep ? 'bg-union-gold text-black' : 'bg-white/20'; ?> flex items-center justify-center"><?php echo $idx+1; ?></div>
                <div class="text-xs mt-2"><?php echo $step; ?></div>
            </div>
            <?php if ($idx < count($steps)-1): ?><div class="flex-1 h-0.5 <?php echo $idx < $currentStep ? 'bg-union-gold' : 'bg-white/20'; ?>"></div><?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>
<?php elseif ($tracking_id): ?>
<div class="glass-card p-6 text-center text-red-400">No shipment found with that tracking ID.</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>