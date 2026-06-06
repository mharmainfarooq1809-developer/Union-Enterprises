<?php
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$conn = new mysqli('localhost', 'root', '', 'ue');

// Fetch all invoices with client name, order ID, etc.
$invoices = $conn->query("
    SELECT i.*, 
           u.name as client_name, 
           u.company, 
           co.order_id as order_ref
    FROM invoices i
    JOIN users u ON i.client_id = u.id
    JOIN client_orders co ON i.order_id = co.id
    ORDER BY i.created_at DESC
");
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">📑 All Invoices</h1>
    <p class="text-gray-400">Manage and track all generated invoices.</p>
</div>

<div class="glass-card p-6 overflow-x-auto">
    <table class="w-full text-left">
        <thead class="border-b border-white/20">
            <tr>
                <th class="pb-2">Invoice #</th>
                <th class="pb-2">Order ID</th>
                <th class="pb-2">Client</th>
                <th class="pb-2">Total</th>
                <th class="pb-2">Status</th>
                <th class="pb-2">Date</th>
                <th class="pb-2">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($inv = $invoices->fetch_assoc()): ?>
            <tr class="border-b border-white/10">
                <td class="py-3"><?php echo htmlspecialchars($inv['invoice_number']); ?></td>
                <td><?php echo htmlspecialchars($inv['order_ref']); ?></td>
                <td><?php echo htmlspecialchars($inv['company'] ?: $inv['client_name']); ?></td>
                <td>$<?php echo number_format($inv['total_amount'], 2); ?></td>
                <td>
                    <span class="px-2 py-1 rounded text-xs font-bold
                        <?php echo match($inv['status']) {
                            'Paid' => 'bg-green-600 text-white',
                            'Pending' => 'bg-yellow-600 text-black',
                            'Overdue' => 'bg-red-600 text-white',
                            default => 'bg-gray-600'
                        }; ?>">
                        <?php echo $inv['status']; ?>
                    </span>
                </td>
                <td><?php echo date('Y-m-d', strtotime($inv['created_at'])); ?></td>
                <td>
                    <a href="view_invoice.php?id=<?php echo $inv['id']; ?>" class="text-blue-400 hover:underline">View</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>