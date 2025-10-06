<?php
// This file assumes config.php is included before it.
$user_id = $_SESSION['user_id'] ?? null;
$wallet_balance = 0;
if ($user_id) {
    $stmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    $wallet_balance = $user['wallet_balance'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Adept Play</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            -webkit-user-select: none; /* Safari */
            -ms-user-select: none; /* IE 10+ */
            user-select: none; /* Standard syntax */
            background-color: #111827;
            color: #f3f4f6;
        }
        .no-zoom { touch-action: manipulation; }
    </style>
</head>
<body class="bg-gray-900 text-gray-100 no-zoom">
    <!-- Top Navigation -->
    <header class="bg-gray-800 p-4 flex justify-between items-center fixed top-0 left-0 right-0 z-10">
        <h1 class="text-xl font-bold text-white">Adept Play</h1>
        <a href="wallet.php" class="text-white bg-green-600 px-3 py-1 rounded-full">
            <i class="fas fa-wallet"></i> ₹<?php echo number_format($wallet_balance, 2); ?>
        </a>
    </header>
    <main class="pt-20 pb-20">
        <!-- Main content goes here -->