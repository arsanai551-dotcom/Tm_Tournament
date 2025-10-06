<?php
require_once '../config.php';
require_once 'auth_check.php';

// Fetch all users
$users = $pdo->query("SELECT id, username, email, wallet_balance, created_at FROM users ORDER BY created_at DESC")->fetchAll();
?>

<?php require_once 'common/header.php'; ?>

<h1 class="text-3xl font-bold mb-6">Registered Users</h1>

<div class="bg-gray-800 rounded-lg shadow-lg overflow-x-auto">
    <table class="w-full text-left">
        <thead class="bg-gray-700">
            <tr>
                <th class="p-4">Username</th>
                <th class="p-4">Email</th>
                <th class="p-4">Wallet Balance</th>
                <th class="p-4">Joined On</th>
                <th class="p-4">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr class="border-b border-gray-700">
                    <td class="p-4 font-semibold"><?php echo htmlspecialchars($user['username']); ?></td>
                    <td class="p-4"><?php echo htmlspecialchars($user['email']); ?></td>
                    <td class="p-4 font-bold">₹<?php echo number_format($user['wallet_balance'], 2); ?></td>
                    <td class="p-4"><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                    <td class="p-4">
                        <button class="bg-gray-600 text-white px-3 py-1 rounded text-sm" disabled>Block</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'common/footer.php'; ?>