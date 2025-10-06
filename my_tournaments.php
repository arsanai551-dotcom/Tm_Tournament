<?php
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

// Fetch Upcoming & Live Tournaments for the user
$stmt_upcoming = $pdo->prepare("
    SELECT t.* FROM tournaments t
    JOIN participants p ON t.id = p.tournament_id
    WHERE p.user_id = ? AND (t.status = 'Upcoming' OR t.status = 'Live')
    ORDER BY t.match_time ASC
");
$stmt_upcoming->execute([$user_id]);
$upcoming_tournaments = $stmt_upcoming->fetchAll();

// Fetch Completed Tournaments for the user
$stmt_completed = $pdo->prepare("
    SELECT t.*, 
           (CASE WHEN t.winner_id = ? THEN 'Winner' ELSE 'Participated' END) as result
    FROM tournaments t
    JOIN participants p ON t.id = p.tournament_id
    WHERE p.user_id = ? AND t.status = 'Completed'
    ORDER BY t.match_time DESC
");
$stmt_completed->execute([$user_id, $user_id]);
$completed_tournaments = $stmt_completed->fetchAll();
?>

<?php require_once 'common/header.php'; ?>

<div class="container mx-auto p-4">
    <div class="w-full">
        <!-- Tabs -->
        <div class="flex border-b border-gray-700">
            <button id="upcoming-tab-btn" class="flex-1 py-2 text-center font-semibold text-white border-b-2 border-indigo-500">Upcoming/Live</button>
            <button id="completed-tab-btn" class="flex-1 py-2 text-center font-semibold text-gray-400">Completed</button>
        </div>

        <!-- Upcoming/Live Content -->
        <div id="upcoming-tab-content" class="tab-content active mt-4 space-y-4">
            <?php if (count($upcoming_tournaments) > 0): ?>
                <?php foreach ($upcoming_tournaments as $t): ?>
                    <div class="bg-gray-800 rounded-lg p-4">
                        <h3 class="text-lg font-bold"><?php echo htmlspecialchars($t['title']); ?></h3>
                        <p class="text-sm text-gray-400"><?php echo htmlspecialchars($t['game_name']); ?></p>
                        <p class="text-sm text-gray-300">Match Time: <?php echo date('d M Y, h:i A', strtotime($t['match_time'])); ?></p>
                        <?php if ($t['status'] == 'Live' && !empty($t['room_id'])): ?>
                            <div class="mt-2 bg-blue-900 p-3 rounded">
                                <p class="font-bold">Room ID: <span class="text-yellow-300"><?php echo htmlspecialchars($t['room_id']); ?></span></p>
                                <p class="font-bold">Password: <span class="text-yellow-300"><?php echo htmlspecialchars($t['room_password']); ?></span></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center text-gray-400">You haven't joined any upcoming tournaments.</p>
            <?php endif; ?>
        </div>

        <!-- Completed Content -->
        <div id="completed-tab-content" class="tab-content hidden mt-4 space-y-4">
            <?php if (count($completed_tournaments) > 0): ?>
                <?php foreach ($completed_tournaments as $t): ?>
                    <div class="bg-gray-800 rounded-lg p-4 flex justify-between items-center">
                        <div>
                            <h3 class="text-lg font-bold"><?php echo htmlspecialchars($t['title']); ?></h3>
                            <p class="text-sm text-gray-400">Played on: <?php echo date('d M Y', strtotime($t['match_time'])); ?></p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-sm font-bold <?php echo ($t['result'] == 'Winner') ? 'bg-green-500 text-white' : 'bg-gray-600 text-gray-200'; ?>">
                            <?php echo $t['result']; ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center text-gray-400">No completed tournaments to show.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>.tab-content.hidden { display: none; }</style>
<script>
    const upcomingBtn = document.getElementById('upcoming-tab-btn');
    const completedBtn = document.getElementById('completed-tab-btn');
    const upcomingContent = document.getElementById('upcoming-tab-content');
    const completedContent = document.getElementById('completed-tab-content');

    upcomingBtn.addEventListener('click', () => {
        upcomingBtn.classList.add('border-indigo-500', 'text-white');
        upcomingBtn.classList.remove('text-gray-400');
        completedBtn.classList.remove('border-indigo-500', 'text-white');
        completedBtn.classList.add('text-gray-400');
        upcomingContent.classList.remove('hidden');
        completedContent.classList.add('hidden');
    });

    completedBtn.addEventListener('click', () => {
        completedBtn.classList.add('border-indigo-500', 'text-white');
        completedBtn.classList.remove('text-gray-400');
        upcomingBtn.classList.remove('border-indigo-500', 'text-white');
        upcomingBtn.classList.add('text-gray-400');
        completedContent.classList.remove('hidden');
        upcomingContent.classList.add('hidden');
    });
</script>

<?php require_once 'common/bottom.php'; ?>