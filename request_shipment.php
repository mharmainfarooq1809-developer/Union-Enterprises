<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = new mysqli('localhost', 'root', '', 'ue');
    $sender = $_POST['sender_name'];
    $sender_addr = $_POST['sender_address'];
    $receiver = $_POST['receiver_name'];
    $receiver_addr = $_POST['receiver_address'];
    $goods = $_POST['goods_description'];
    $qty = $_POST['quantity'];
    $value = $_POST['value'];
    $country = $_POST['destination_country'];
    $city = $_POST['destination_city'];

    $stmt = $conn->prepare("INSERT INTO shipment_requests (user_id, sender_name, sender_address, receiver_name, receiver_address, goods_description, quantity, value, destination_country, destination_city) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("isssssidss", $user_id, $sender, $sender_addr, $receiver, $receiver_addr, $goods, $qty, $value, $country, $city);
    if ($stmt->execute()) {
        echo '<div class="bg-green-600/20 text-green-400 p-4 rounded-lg mb-6">✅ Shipment request submitted successfully. Our team will contact you.</div>';
    } else {
        echo '<div class="bg-red-600/20 text-red-400 p-4 rounded-lg mb-6">❌ Submission failed. Try again.</div>';
    }
}
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">➕ Request New Shipment</h1>
    <p class="text-gray-400">Fill in the details below to request a shipment.</p>
</div>

<div class="glass-card p-6">
    <form method="POST" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label class="block text-sm mb-1">Sender Name *</label><input type="text" name="sender_name" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
            <div><label class="block text-sm mb-1">Sender Address *</label><textarea name="sender_address" rows="2" class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></textarea></div>
            <div><label class="block text-sm mb-1">Receiver Name *</label><input type="text" name="receiver_name" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
            <div><label class="block text-sm mb-1">Receiver Address *</label><textarea name="receiver_address" rows="2" class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></textarea></div>
            <div><label class="block text-sm mb-1">Goods Description *</label><textarea name="goods_description" rows="2" class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></textarea></div>
            <div><label class="block text-sm mb-1">Quantity *</label><input type="number" name="quantity" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
            <div><label class="block text-sm mb-1">Value (USD)</label><input type="number" step="0.01" name="value" class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
            <div><label class="block text-sm mb-1">Destination Country *</label><input type="text" name="destination_country" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
            <div><label class="block text-sm mb-1">Destination City *</label><input type="text" name="destination_city" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3"></div>
        </div>
        <button type="submit" class="btn-primary w-full md:w-auto px-8 py-3">Submit Request</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>