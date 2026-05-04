<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');
$invoices = $conn->query("SELECT * FROM user_invoices WHERE user_id = $user_id ORDER BY created_at DESC");
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">🧾 My Invoices</h1>
    <p class="text-gray-400">View and download all your invoices.</p>
</div>

<div class="glass-card p-6">
    <table class="data-table">
        <thead><tr><th>Invoice #</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
            <?php while($inv = $invoices->fetch_assoc()): ?>
            <tr>
                <td><?php echo $inv['invoice_number']; ?></td>
                <td>$<?php echo number_format($inv['amount'], 2); ?></td>
                <td><span class="status-badge <?php echo $inv['status']; ?>"><?php echo $inv['status']; ?></span></td>
                <td><?php echo $inv['created_at']; ?></td>
                <td><a href="#" onclick="alert('Download PDF (simulated) for <?php echo $inv['invoice_number']; ?>')" class="text-union-gold">📄 Download</a></td>
            </tr>
            <?php endwhile; ?>
            <?php if($invoices->num_rows == 0): ?><tr><td colspan="5" class="text-center">No invoices found.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>