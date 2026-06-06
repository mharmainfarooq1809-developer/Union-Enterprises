<?php 
// my_invoices.php - Show all invoices from unified table
require_once 'includes/auth_check.php'; 
require_once 'includes/header.php'; 

$conn = getDB(); // Get the shared connection

// Prepare SQL to get invoices for the logged-in user
// Assumes `client_id` in `invoices` matches `id` in `users`
$stmt = $conn->prepare("
    SELECT 
        id,
        invoice_number,
        order_id,
        subtotal,
        tax,
        discount,
        total_amount AS amount,
        paid_amount,
        remaining_amount,
        status,
        due_date,
        pdf_path,
        created_at
    FROM invoices 
    WHERE client_id = ?
    ORDER BY created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$invoices = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">🧾 My Invoices</h1>
    <p class="text-gray-400">All your invoices in one place.</p>
</div>

<div class="glass-card p-6 overflow-x-auto">
    <?php if (count($invoices) > 0): ?>
        <table class="invoice-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Invoice #</th>
                    <th>Order ID</th>
                    <th>Subtotal</th>
                    <th>Tax</th>
                    <th>Discount</th>
                    <th>Total (USD)</th>
                    <th>Paid</th>
                    <th>Remaining</th>
                    <th>Status</th>
                    <th>Due Date</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $serial = 1; foreach ($invoices as $inv): ?>
                <tr>
                    <td class="text-center"><?= $serial++ ?></td>
                    <td class="font-bold"><?= htmlspecialchars($inv['invoice_number']) ?></td>
                    <td><?= $inv['order_id'] ?: '—' ?></td>
                    <td class="text-right">$<?= number_format($inv['subtotal'], 2) ?></td>
                    <td class="text-right">$<?= number_format($inv['tax'], 2) ?></td>
                    <td class="text-right">$<?= number_format($inv['discount'], 2) ?></td>
                    <td class="text-right font-semibold">$<?= number_format($inv['amount'], 2) ?></td>
                    <td class="text-right">$<?= number_format($inv['paid_amount'], 2) ?></td>
                    <td class="text-right">$<?= number_format($inv['remaining_amount'], 2) ?></td>
                    <td>
                        <span class="status-badge <?= strtolower($inv['status']) ?>">
                            <?= htmlspecialchars($inv['status']) ?>
                        </span>
                    </td>
                    <td><?= date('d-m-Y', strtotime($inv['due_date'])) ?></td>
                    <td><?= date('d-m-Y', strtotime($inv['created_at'])) ?></td>
                    <td>
                        <?php if (!empty($inv['pdf_path']) && file_exists(__DIR__ . '/../' . $inv['pdf_path'])): ?>
                            <a href="<?= htmlspecialchars($inv['pdf_path']) ?>" target="_blank" class="download-link">
                                📄 PDF
                            </a>
                        <?php else: ?>
                            <span class="text-gray-400 text-sm">No PDF</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- Summary -->
        <div class="mt-4 pt-3 border-t border-gray-200 flex justify-between">
            <p class="text-sm text-gray-500">Total Invoices: <strong><?= count($invoices) ?></strong></p>
            <p class="text-sm text-gray-500">
                Total Outstanding: 
                <strong>$<?= number_format(array_sum(array_column($invoices, 'remaining_amount')), 2) ?></strong>
            </p>
        </div>
        
    <?php else: ?>
        <div class="text-center py-12">
            <div class="text-5xl mb-3">📭</div>
            <p class="text-gray-500 text-lg">No invoices found.</p>
            <p class="text-gray-400 text-sm mt-1">When you place orders, invoices will appear here.</p>
        </div>
    <?php endif; ?>
</div>

<style>
/* ===== MODERN TABLE STYLES ===== */
.invoice-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.85rem;
    min-width: 1000px;
}

.invoice-table th {
    text-align: left;
    padding: 12px 10px;
    background: #f8fafc;
    color: #1e293b;
    font-weight: 600;
    border-bottom: 2px solid #e2e8f0;
    white-space: nowrap;
}

.invoice-table td {
    padding: 10px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}

.invoice-table tr:hover {
    background: #faf9f6;
}

/* Status badges */
.status-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    text-transform: capitalize;
}
.status-badge.paid { background: #d1fae5; color: #065f46; }
.status-badge.pending { background: #fef3c7; color: #d97706; }
.status-badge.cancelled { background: #fee2e2; color: #991b1b; }
.status-badge.overdue { background: #ffedd5; color: #ea580c; }
.status-badge.partial { background: #e0e7ff; color: #3730a3; }

/* Download link */
.download-link {
    color: #d4af37;
    text-decoration: none;
    font-weight: 500;
}
.download-link:hover { text-decoration: underline; }

/* Card style */
.glass-card {
    background: white;
    border-radius: 20px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.05);
    transition: box-shadow 0.2s;
}
.glass-card:hover { box-shadow: 0 12px 24px rgba(0,0,0,0.08); }

.text-right { text-align: right; }
.text-center { text-align: center; }
.font-semibold { font-weight: 600; }
</style>

<?php require_once 'includes/footer.php'; ?>