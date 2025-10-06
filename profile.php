<?php
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $upi_id = trim($_POST['upi_id']);

    // Basic validation
    if (empty($username) || empty($email)) {
        $error = "Username and Email cannot be empty.";
    } else {
        try {
            // Check for uniqueness if username/email changed
            $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$username, $email, $user_id]);
            if ($stmt->rowCount() > 0) {
                $error = "Username or email is already taken by another user.";
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, upi_id = ? WHERE id = ?");
                $stmt->execute([$username, $email, $upi_id, $user_id]);
                $success = "Profile updated successfully!";
            }
        } catch (Exception $e) {
            $error = "An error occurred. Please try again.";
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!password_verify($current_password, $user['password'])) {
        $error = "Current password is incorrect.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match.";
    } elseif (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $user_id]);
        $success = "Password changed successfully!";
    }
}

// Fetch current user data
$stmt = $pdo->prepare("SELECT username, email, upi_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
?>

<?php require_once 'common/header.php'; ?>

<div class="container mx-auto p-4 space-y-8">
    
    <?php if ($error): ?><div class="bg-red-500 text-white p-3 rounded text-center"><?php echo $error; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="bg-green-500 text-white p-3 rounded text-center"><?php echo $success; ?></div><?php endif; ?>

    <!-- Edit Profile Form -->
    <div class="bg-gray-800 p-6 rounded-lg">
        <h2 class="text-2xl font-bold mb-4">Edit Profile</h2>
        <form method="POST" action="profile.php" class="space-y-4">
            <input type="hidden" name="update_profile">
            <div>
                <label for="username" class="block mb-1 font-semibold">Username</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
            </div>
            <div>
                <label for="email" class="block mb-1 font-semibold">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
            </div>
            <div>
                <label for="upi_id" class="block mb-1 font-semibold">Your UPI ID (for withdrawals)</label>
                <input type="text" id="upi_id" name="upi_id" value="<?php echo htmlspecialchars($user['upi_id'] ?? ''); ?>" placeholder="e.g., yourname@upi" class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
            </div>
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">Update Profile</button>
        </form>
    </div>

    <!-- Change Password Form -->
    <div class="bg-gray-800 p-6 rounded-lg">
        <h2 class="text-2xl font-bold mb-4">Change Password</h2>
        <form method="POST" action="profile.php" class="space-y-4">
            <input type="hidden" name="change_password">
            <input type="password" name="current_password" placeholder="Current Password" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
            <input type="password" name="new_password" placeholder="New Password" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
            <input type="password" name="confirm_password" placeholder="Confirm New Password" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">Change Password</button>
        </form>
    </div>
    
    <!-- Logout Button -->
    <div class="text-center">
        <a href="logout.php" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-6 rounded">Logout</a>
    </div>
</div>

<?php require_once 'common/bottom.php'; ?>