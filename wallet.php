<?php
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch Admin UPI settings for deposit modal
try {
    $stmt_settings = $pdo->query("SELECT upi_id, qr_code_image FROM settings LIMIT 1");
    $admin_settings = $stmt_settings->fetch();
} catch (Exception $e) {
    // If settings table doesn't exist yet, use placeholders
    $admin_settings = ['upi_id' => 'Not Set', 'qr_code_image' => null];
    $error = "Admin UPI details are not configured. Deposits are currently unavailable.";
}


// Handle Deposit Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_deposit'])) {
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $transaction_id = trim($_POST['transaction_id']);

    if (!$amount || $amount <= 0 || empty($transaction_id)) {
        $error = "Please provide a valid amount and transaction ID.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO deposits (user_id, amount, transaction_id, status) VALUES (?, ?, ?, 'Pending')");
            $stmt->execute([$user_id, $amount, $transaction_id]);
            $success = "Deposit request submitted. It will be reviewed by the admin shortly.";
        } catch (Exception $e) {
            $error = "Failed to submit request. Please try again.";
        }
    }
}

// Handle Withdrawal Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_withdrawal'])) {
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);

    // Fetch user balance and UPI ID
    $stmt_user = $pdo->prepare("SELECT wallet_balance, upi_id FROM users WHERE id = ?");
    $stmt_user->execute([$user_id]);
    $user = $stmt_user->fetch();

    if (!$amount || $amount <= 0) {
        $error = "Please enter a valid amount to withdraw.";
    } elseif (empty($user['upi_id'])) {
        $error = "Please add your UPI ID in your profile before requesting a withdrawal.";
    } elseif ($amount > $user['wallet_balance']) {
        $error = "Withdrawal amount cannot exceed your wallet balance.";
    } else {
        try {
            // Important: Deduct balance immediately to prevent double-spending
            $pdo->beginTransaction();
            
            $new_balance = $user['wallet_balance'] - $amount;
            $stmt_update_balance = $pdo->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
            $stmt_update_balance->execute([$new_balance, $user_id]);

            $stmt = $pdo->prepare("INSERT INTO withdrawals (user_id, amount, status) VALUES (?, ?, 'Pending')");
            $stmt->execute([$user_id, $amount]);
            
            $pdo->commit();
            $success = "Withdrawal request submitted. It will be processed by the admin.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to submit withdrawal request. Please try again.";
        }
    }
}

// Fetch user's current balance and transaction history
$stmt_user = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
$stmt_user->execute([$user_id]);
$user = $stmt_user->fetch();

$stmt_transactions = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC");
$stmt_transactions->execute([$user_id]);
$transactions = $stmt_transactions->fetchAll();
?>

<?php require_once 'common/header.php'; ?>

<div class="container mx-auto p-4 space-y-6">
    <!-- Wallet Balance Card -->
    <div class="bg-gray-800 rounded-lg shadow-lg p-6 text-center">
        <h2 class="text-sm font-semibold text-gray-400">CURRENT BALANCE</h2>
        <p class="text-4xl font-bold text-white mt-2">₹<?php echo number_format($user['wallet_balance'], 2); ?></p>
    </div>

    <?php if ($error): ?><div class="bg-red-500 text-white p-3 rounded text-center"><?php echo $error; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="bg-green-500 text-white p-3 rounded text-center"><?php echo $success; ?></div><?php endif; ?>

    <!-- Action Buttons -->
    <div class="grid grid-cols-2 gap-4">
        <button onclick="toggleModal('add-money-modal')" class="bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg w-full">
            <i class="fas fa-plus-circle mr-2"></i>Add Money
        </button>
        <button onclick="toggleModal('withdraw-modal')" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg w-full">
            <i class="fas fa-arrow-circle-down mr-2"></i>Withdraw
        </button>
    </div>

    <!-- Transaction History -->
    <div>
        <h3 class="text-xl font-bold mb-4">Transaction History</h3>
        <div class="space-y-3">
            <?php if (count($transactions) > 0): ?>
                <?php foreach ($transactions as $tx): ?>
                    <div class="bg-gray-800 rounded-lg p-4 flex justify-between items-center">
                        <div>
                            <p class="font-semibold"><?php echo htmlspecialchars($tx['description']); ?></p>
                            <p class="text-xs text-gray-400"><?php echo date('d M Y, h:i A', strtotime($tx['created_at'])); ?></p>
                        </div>
                        <span class="font-bold text-lg <?php echo ($tx['type'] == 'credit') ? 'text-green-500' : 'text-red-500'; ?>">
                            <?php echo ($tx['type'] == 'credit') ? '+' : '-'; ?> ₹<?php echo number_format($tx['amount'], 2); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center text-gray-400">No transactions yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Money Modal -->
<div id="add-money-modal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 hidden">
    <div class="bg-gray-800 rounded-lg p-6 w-11/12 max-w-sm text-center">
        <h3 class="text-xl font-bold mb-4">Add Money via UPI</h3>
        <?php if ($admin_settings && $admin_settings['qr_code_image']): ?>
            <img src="../uploads/<?php echo htmlspecialchars($admin_settings['qr_code_image']); ?>" alt="UPI QR Code" class="mx-auto w-48 h-48 mb-4 border-4 border-gray-600 rounded">
            <p class="font-mono bg-gray-900 p-2 rounded mb-4"><?php echo htmlspecialchars($admin_settings['upi_id']); ?></p>
        <?php else: ?>
            <p class="text-red-500 mb-4">Admin has not set up UPI details. Cannot proceed.</p>
        <?php endif; ?>
        
        <form method="POST" action="wallet.php" class="space-y-4">
            <input type="hidden" name="request_deposit">
            <input type="number" step="0.01" name="amount" placeholder="Amount Paid (₹)" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
            <input type="text" name="transaction_id" placeholder="UPI Transaction ID" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
            <div class="flex gap-4">
                <button type="button" onclick="toggleModal('add-money-modal')" class="w-full bg-gray-600 hover:bg-gray-700 text-white py-2 rounded">Cancel</button>
                <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white py-2 rounded">Submit</button>
            </div>
        </form>
    </div>
</div>

<!-- Withdraw Modal -->
<div id="withdraw-modal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 hidden">
    <div class="bg-gray-800 rounded-lg p-6 w-11/12 max-w-sm">
        <h3 class="text-xl font-bold mb-4 text-center">Request Withdrawal</h3>
        <form method="POST" action="wallet.php" class="space-y-4">
            <input type="hidden" name="request_withdrawal">
            <input type="number" step="0.01" name="amount" placeholder="Amount to Withdraw (₹)" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
            <div class="flex gap-4 mt-4">
                <button type="button" onclick="toggleModal('withdraw-modal')" class="w-full bg-gray-600 hover:bg-gray-700 text-white py-2 rounded">Cancel</button>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded">Request</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleModal(modalID) {
        const modal = document.getElementById(modalID);
        modal.classList.toggle('hidden');
    }
</script>

<?php require_once 'common/bottom.php'; ?>