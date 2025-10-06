<?php
require_once '../config.php';
require_once 'auth_check.php';

$error = '';
$success = '';

// Handle Create Tournament
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_tournament'])) {
    $title = trim($_POST['title']);
    $game_name = trim($_POST['game_name']);
    $entry_fee = filter_input(INPUT_POST, 'entry_fee', FILTER_VALIDATE_FLOAT);
    $prize_pool = filter_input(INPUT_POST, 'prize_pool', FILTER_VALIDATE_FLOAT);
    $match_time = $_POST['match_time'];
    $commission = filter_input(INPUT_POST, 'commission_percentage', FILTER_VALIDATE_INT);

    if (empty($title) || empty($game_name) || $entry_fee === false || $prize_pool === false || empty($match_time) || $commission === false) {
        $error = "All fields are required and must be valid.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO tournaments (title, game_name, entry_fee, prize_pool, match_time, commission_percentage) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$title, $game_name, $entry_fee, $prize_pool, $match_time, $commission]);
            $success = "Tournament created successfully!";
        } catch (Exception $e) {
            $error = "Failed to create tournament. Please try again. Error: " . $e->getMessage();
        }
    }
}

// Handle Delete Tournament (using GET for simplicity as per prompt)
if (isset($_GET['delete'])) {
    $tournament_id_to_delete = $_GET['delete'];
    try {
        // You should also delete related participants, etc. This is a simplified version.
        $stmt = $pdo->prepare("DELETE FROM tournaments WHERE id = ?");
        $stmt->execute([$tournament_id_to_delete]);
        header("Location: tournament.php?success=deleted");
        exit();
    } catch (Exception $e) {
        header("Location: tournament.php?error=delete_failed");
        exit();
    }
}


// Fetch all tournaments
$tournaments = $pdo->query("SELECT * FROM tournaments ORDER BY created_at DESC")->fetchAll();
?>

<?php require_once 'common/header.php'; ?>

<h1 class="text-3xl font-bold mb-6">Manage Tournaments</h1>

<?php if ($error): ?><div class="bg-red-500 text-white p-3 rounded mb-4"><?php echo $error; ?></div><?php endif; ?>
<?php if ($success): ?><div class="bg-green-500 text-white p-3 rounded mb-4"><?php echo $success; ?></div><?php endif; ?>

<!-- Create Tournament Form -->
<div class="bg-gray-800 p-6 rounded-lg mb-8">
    <h2 class="text-2xl font-bold mb-4">Create New Tournament</h2>
    <form method="POST" action="tournament.php" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <input type="hidden" name="create_tournament">
        <input type="text" name="title" placeholder="Tournament Title" required class="px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
        <input type="text" name="game_name" placeholder="Game Name" required class="px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
        <input type="number" step="0.01" name="entry_fee" placeholder="Entry Fee (₹)" required class="px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
        <input type="number" step="0.01" name="prize_pool" placeholder="Prize Pool (₹)" required class="px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
        <input type="datetime-local" name="match_time" required class="px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
        <input type="number" name="commission_percentage" placeholder="Commission % (e.g., 20)" required class="px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
        <button type="submit" class="md:col-span-2 w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">Create Tournament</button>
    </form>
</div>

<!-- List of Tournaments -->
<div class="bg-gray-800 rounded-lg shadow-lg overflow-x-auto">
    <table class="w-full text-left">
        <thead class="bg-gray-700">
            <tr>
                <th class="p-4">Title</th>
                <th class="p-4">Entry Fee</th>
                <th class="p-4">Prize Pool</th>
                <th class="p-4">Status</th>
                <th class="p-4">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tournaments as $t): ?>
                <tr class="border-b border-gray-700">
                    <td class="p-4"><?php echo htmlspecialchars($t['title']); ?></td>
                    <td class="p-4">₹<?php echo htmlspecialchars($t['entry_fee']); ?></td>
                    <td class="p-4">₹<?php echo htmlspecialchars($t['prize_pool']); ?></td>
                    <td class="p-4"><span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-500 text-white"><?php echo htmlspecialchars($t['status']); ?></span></td>
                    <td class="p-4">
                        <a href="manage_tournament.php?id=<?php echo $t['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm">Manage</a>
                        <a href="tournament.php?delete=<?php echo $t['id']; ?>" onclick="return confirm('Are you sure? This is irreversible.')" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'common/footer.php'; ?>```

#### **`admin/manage_tournament.php`**
This is the core management page for a single tournament, where the admin declares the winner.

```php
<?php
require_once '../config.php';
require_once 'auth_check.php';

if (!isset($_GET['id'])) {
    header("Location: tournament.php");
    exit();
}
$tournament_id = $_GET['id'];
$error = '';
$success = '';

// Handle Update Room Details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_room'])) {
    $room_id = trim($_POST['room_id']);
    $room_password = trim($_POST['room_password']);

    $stmt = $pdo->prepare("UPDATE tournaments SET room_id = ?, room_password = ?, status = 'Live' WHERE id = ?");
    $stmt->execute([$room_id, $room_password, $tournament_id]);
    $success = "Room details updated and tournament is now Live!";
}

// Handle Declare Winner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['declare_winner'])) {
    $winner_id = $_POST['winner_id'];

    $pdo->beginTransaction();
    try {
        // Get tournament details
        $stmt_t = $pdo->prepare("SELECT prize_pool, status FROM tournaments WHERE id = ?");
        $stmt_t->execute([$tournament_id]);
        $tournament = $stmt_t->fetch();

        if ($tournament && $tournament['status'] !== 'Completed') {
            // 1. Add prize to winner's wallet
            $stmt_win = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");
            $stmt_win->execute([$tournament['prize_pool'], $winner_id]);

            // 2. Add transaction record
            $stmt_tx = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'credit', ?)");
            $stmt_tx->execute([$winner_id, $tournament['prize_pool'], "Won tournament ID: $tournament_id"]);
            
            // 3. Update tournament status and winner
            $stmt_update_t = $pdo->prepare("UPDATE tournaments SET status = 'Completed', winner_id = ? WHERE id = ?");
            $stmt_update_t->execute([$winner_id, $tournament_id]);

            $pdo->commit();
            $success = "Winner declared and prize distributed successfully!";
        } else {
            throw new Exception("This tournament has already been completed.");
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Fetch tournament details and participants
$stmt_t = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
$stmt_t->execute([$tournament_id]);
$tournament = $stmt_t->fetch();

$stmt_p = $pdo->prepare("SELECT u.id, u.username FROM users u JOIN participants p ON u.id = p.user_id WHERE p.tournament_id = ?");
$stmt_p->execute([$tournament_id]);
$participants = $stmt_p->fetchAll();
?>

<?php require_once 'common/header.php'; ?>

<h1 class="text-3xl font-bold mb-2">Manage: <?php echo htmlspecialchars($tournament['title']); ?></h1>
<p class="mb-6 text-gray-400">Status: <span class="font-bold"><?php echo $tournament['status']; ?></span></p>

<?php if ($error): ?><div class="bg-red-500 text-white p-3 rounded mb-4"><?php echo $error; ?></div><?php endif; ?>
<?php if ($success): ?><div class="bg-green-500 text-white p-3 rounded mb-4"><?php echo $success; ?></div><?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <!-- Room Details & Winner Declaration -->
        <?php if ($tournament['status'] !== 'Completed'): ?>
        <div class="bg-gray-800 p-6 rounded-lg">
            <h2 class="text-xl font-bold mb-4">Set Room Details</h2>
            <form method="POST" action="manage_tournament.php?id=<?php echo $tournament_id; ?>" class="space-y-4">
                <input type="hidden" name="update_room">
                <input type="text" name="room_id" placeholder="Room ID" value="<?php echo htmlspecialchars($tournament['room_id'] ?? '');?>" class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
                <input type="text" name="room_password" placeholder="Room Password" value="<?php echo htmlspecialchars($tournament['room_password'] ?? '');?>" class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 rounded">Update Room & Set Live</button>
            </form>
        </div>
        <div class="bg-gray-800 p-6 rounded-lg">
            <h2 class="text-xl font-bold mb-4">Declare Winner</h2>
            <form method="POST" action="manage_tournament.php?id=<?php echo $tournament_id; ?>">
                 <input type="hidden" name="declare_winner">
                 <select name="winner_id" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md mb-4">
                    <option value="">-- Select a Winner --</option>
                    <?php foreach ($participants as $p): ?>
                        <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['username']); ?></option>
                    <?php endforeach; ?>
                 </select>
                 <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 rounded">Declare Winner & Distribute Prize</button>
            </form>
        </div>
        <?php else: ?>
            <div class="bg-green-800 p-6 rounded-lg text-center">
                <h2 class="text-2xl font-bold">Tournament Completed</h2>
                <?php 
                    $stmt_winner = $pdo->prepare("SELECT username FROM users WHERE id = ?");
                    $stmt_winner->execute([$tournament['winner_id']]);
                    $winner = $stmt_winner->fetch();
                ?>
                <p class="mt-2">Winner: <span class="font-bold text-yellow-300"><?php echo htmlspecialchars($winner['username']); ?></span></p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Participants List -->
    <div class="bg-gray-800 p-6 rounded-lg">
        <h2 class="text-xl font-bold mb-4">Participants (<?php echo count($participants); ?>)</h2>
        <ul class="space-y-2">
            <?php foreach ($participants as $p): ?>
                <li class="bg-gray-700 p-2 rounded"><?php echo htmlspecialchars($p['username']); ?></li>
            <?php endforeach; ?>
            <?php if(count($participants) == 0): ?>
                <p class="text-gray-400">No participants have joined yet.</p>
            <?php endif; ?>
        </ul>
    </div>
</div>

<?php require_once 'common/footer.php'; ?>