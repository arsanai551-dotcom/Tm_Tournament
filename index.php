<?php
require_once '../config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Join Tournament Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_tournament'])) {
    $tournament_id = $_POST['tournament_id'];

    $pdo->beginTransaction();

    try {
        // 1. Get tournament details and user balance
        $stmt = $pdo->prepare("SELECT entry_fee FROM tournaments WHERE id = ? AND status = 'Upcoming'");
        $stmt->execute([$tournament_id]);
        $tournament = $stmt->fetch();

        $stmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if (!$tournament) {
            throw new Exception("Tournament is no longer available.");
        }

        // 2. Check if already joined
        $stmt = $pdo->prepare("SELECT id FROM participants WHERE user_id = ? AND tournament_id = ?");
        $stmt->execute([$user_id, $tournament_id]);
        if ($stmt->rowCount() > 0) {
            throw new Exception("You have already joined this tournament.");
        }

        // 3. Check balance
        if ($user['wallet_balance'] < $tournament['entry_fee']) {
            throw new Exception("Insufficient wallet balance.");
        }
        
        // 4. Deduct fee and add to participants
        $new_balance = $user['wallet_balance'] - $tournament['entry_fee'];
        $stmt = $pdo->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
        $stmt->execute([$new_balance, $user_id]);

        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'debit', ?)");
        $stmt->execute([$user_id, $tournament['entry_fee'], "Joined tournament ID: $tournament_id"]);

        $stmt = $pdo->prepare("INSERT INTO participants (user_id, tournament_id) VALUES (?, ?)");
        $stmt->execute([$user_id, $tournament_id]);
        
        $pdo->commit();
        $success = "Successfully joined the tournament!";

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Fetch Upcoming Tournaments
$stmt = $pdo->prepare("SELECT * FROM tournaments WHERE status = 'Upcoming' ORDER BY match_time ASC");
$stmt->execute();
$tournaments = $stmt->fetchAll();
?>

<?php require_once 'common/header.php'; ?>

<div class="container mx-auto p-4 space-y-4">
    <h2 class="text-2xl font-bold text-center">Upcoming Tournaments</h2>

    <?php if ($error): ?>
        <div class="bg-red-500 text-white p-3 rounded text-center"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="bg-green-500 text-white p-3 rounded text-center"><?php echo $success; ?></div>
    <?php endif; ?>

    <?php if (count($tournaments) > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($tournaments as $t): ?>
                <div class="bg-gray-800 rounded-lg shadow-lg p-4 flex flex-col space-y-3">
                    <h3 class="text-xl font-bold text-white"><?php echo htmlspecialchars($t['title']); ?></h3>
                    <p class="text-gray-400 font-semibold"><i class="fas fa-gamepad mr-2"></i><?php echo htmlspecialchars($t['game_name']); ?></p>
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-300"><i class="fas fa-calendar-alt mr-1"></i> <?php echo date('d M Y, h:i A', strtotime($t['match_time'])); ?></span>
                        <span class="font-bold text-yellow-400">Prize: ₹<?php echo htmlspecialchars($t['prize_pool']); ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-green-500 font-bold text-lg">Entry: ₹<?php echo htmlspecialchars($t['entry_fee']); ?></span>
                        <form method="POST" action="index.php">
                            <input type="hidden" name="tournament_id" value="<?php echo $t['id']; ?>">
                            <button type="submit" name="join_tournament" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">
                                Join Now
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-center text-gray-400">No upcoming tournaments right now. Check back later!</p>
    <?php endif; ?>
</div>

<?php require_once 'common/bottom.php'; ?>