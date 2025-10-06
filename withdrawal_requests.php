<?php
require_once '../config.php';
require_once 'auth_check.php';

// Handle Actions (Approve/Reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $request_id = $_POST['request_id'];
    $action = $_POST['action'];

    $pdo->beginTransaction();
    try {
        $stmt_req = $pdo->prepare("SELECT user_id, amount, status FROM withdrawals WHERE id = ?");
        $stmt_req->execute([$request_id]);
        $request = $stmt_req->fetch();

        if ($request && $request['status'] === 'Pending') {
            if ($action === 'approve') {
                // Balance was already debited. Just add transaction log.
                $stmt_add_tx = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'debit', ?)");
                $stmt_add_tx->execute([$request['user_id'], $request['amount'], 'Withdrawal approved']);

                $stmt_update_req = $pdo->prepare("UPDATE withdrawals SET status = 'Completed' WHERE id = ?");
                $stmt_update_req->execute([$request_id]);

            } elseif ($action === 'reject') {
                // IMPORTANT: Refund the amount to the user's wallet
                $stmt_refund = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");
                $stmt_refund->execute([$request['amount'], $request['user_id']]);

                $stmt_update_req = $pdo->prepare("UPDATE withdrawals SET status = 'Rejected' WHERE id = ?");
                $stmt_update_req->execute([$request_id]);
            }
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
    }
    header("Location: withdrawal_requests.php");
    exit();
}


// Fetch Pending Withdrawal Requests
$stmt = $pdo->query("
    SELECT w.id, u.username, u.upi_id, w.amount, w.created_at 
    FROM withdrawals w
    JOIN users u ON w.user_id = u.id
    WHERE w.status = 'Pending'
    ORDER BY w.created_at ASC
");
$requests = $stmt->fetchAll();
?>

<?php require_once 'common/header.php'; ?>

<h1 class="text-3xl font-bold mb-6">Pending Withdrawal Requests</h1>

<div class="bg-gray-800 rounded-lg shadow-lg overflow-x-auto">
    <table class="w-full text-left">
        <thead class="bg-gray-700">
            <tr>
                <th class="p-4">User</th>
                <th class="p-4">Amount</th>
                <th class="p-4">User UPI ID</th>
                <th class="p-4">Date</th>
                <th class="p-4">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($requests) > 0): ?>
                <?php foreach ($requests as $req): ?>
                    <tr class="border-b border-gray-700">
                        <td class="p-4"><?php echo htmlspecialchars($req['username']); ?></td>
                        <td class="p-4">₹<?php echo number_format($req['amount'], 2); ?></td>
                        <td class="p-4 font-mono"><?php echo htmlspecialchars($req['upi_id']); ?></td>
                        <td class="p-4"><?php echo date('d M Y, h:i A', strtotime($req['created_at'])); ?></td>
                        <td class="p-4 flex gap-2">
                            <form method="POST" action="withdrawal_requests.php">
                                <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                <button type="submit" name="action" value="approve" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded">Approve</button>
                                <button type="submit" name="action" value="reject" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="p-4 text-center text-gray-400">No pending withdrawal requests.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'common/footer.php'; ?>