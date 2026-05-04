<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $theme = $_POST['theme'];
    $maintenance = isset($_POST['maintenance_mode']) ? 1 : 0;
    $invoice_format = $_POST['invoice_format'];
    $stmt = $conn->prepare("UPDATE system_settings SET theme = ?, maintenance_mode = ?, invoice_format = ? WHERE id = 1");
    $stmt->bind_param("sis", $theme, $maintenance, $invoice_format);
    $stmt->execute();
    $msg = "Settings saved!";
}
$settings = $conn->query("SELECT * FROM system_settings WHERE id = 1")->fetch_assoc();
?>

<div class="mb-6"><h1 class="text-3xl font-bold">⚙️ System Settings</h1><p class="text-gray-400">Control platform rules and appearance</p></div>

<?php if(isset($msg)): ?>
<div class="bg-green-600/20 text-green-400 p-4 rounded-lg mb-6"><?php echo $msg; ?></div>
<?php endif; ?>

<div class="glass-card p-6 max-w-2xl">
    <form method="POST" class="space-y-6">
        <div>
            <label class="block text-sm mb-2">Theme</label>
            <select name="theme" class="w-full bg-white/10 border border-white/20 rounded-lg p-3">
                <option value="dark" <?php echo $settings['theme']=='dark'?'selected':''; ?>>Dark (Default)</option>
                <option value="light" <?php echo $settings['theme']=='light'?'selected':''; ?>>Light</option>
            </select>
        </div>
        <div>
            <label class="flex items-center gap-3">
                <input type="checkbox" name="maintenance_mode" <?php echo $settings['maintenance_mode'] ? 'checked' : ''; ?> class="w-4 h-4">
                <span>Enable Maintenance Mode (only admins can log in)</span>
            </label>
        </div>
        <div>
            <label class="block text-sm mb-2">Invoice Number Format</label>
            <input type="text" name="invoice_format" value="<?php echo htmlspecialchars($settings['invoice_format']); ?>" class="w-full bg-white/10 border border-white/20 rounded-lg p-3">
            <p class="text-xs text-gray-400 mt-1">Use {year} and {num} as placeholders</p>
        </div>
        <button type="submit" class="btn-primary px-6 py-2">Save Settings</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>