<?php
require_once '../config.php';
require_once 'auth_check.php';

$error = '';
$success = '';
$upload_dir = '../uploads/';

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $upi_id = trim($_POST['upi_id']);
    $qr_image_filename = $_POST['current_qr_image']; // Keep old image by default

    // Handle File Upload
    if (isset($_FILES['qr_image']) && $_FILES['qr_image']['error'] == UPLOAD_ERR_OK) {
        $file = $_FILES['qr_image'];
        // Basic validation
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($file['type'], $allowed_types) && $file['size'] < 2000000) { // < 2MB
            // Create a unique name and move the file
            $qr_image_filename = uniqid('qr_', true) . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
            if (move_uploaded_file($file['tmp_name'], $upload_dir . $qr_image_filename)) {
                // Delete old QR code if it exists and is different
                $old_image = $_POST['current_qr_image'];
                if ($old_image && $old_image !== $qr_image_filename && file_exists($upload_dir . $old_image)) {
                    unlink($upload_dir . $old_image);
                }
                $success = 'QR Code uploaded successfully. ';
            } else {
                $error = 'Failed to upload QR code image.';
            }
        } else {
            $error = 'Invalid file type or size (Max 2MB).';
        }
    }

    if (empty($error)) {
        $stmt = $pdo->prepare("UPDATE settings SET upi_id = ?, qr_code_image = ? WHERE id = 1");
        if ($stmt->execute([$upi_id, $qr_image_filename])) {
            $success .= 'Settings updated successfully!';
        } else {
            $error = 'Failed to update settings in database.';
        }
    }
}


// Fetch current settings
$stmt = $pdo->query("SELECT upi_id, qr_code_image FROM settings WHERE id = 1");
$settings = $stmt->fetch();
?>

<?php require_once 'common/header.php'; ?>

<h1 class="text-3xl font-bold mb-6">UPI & Payment Settings</h1>

<?php if ($error): ?><div class="bg-red-500 text-white p-3 rounded mb-4"><?php echo $error; ?></div><?php endif; ?>
<?php if ($success): ?><div class="bg-green-500 text-white p-3 rounded mb-4"><?php echo $success; ?></div><?php endif; ?>

<div class="bg-gray-800 p-6 rounded-lg">
    <form method="POST" action="settings.php" enctype="multipart/form-data" class="space-y-4">
        <input type="hidden" name="current_qr_image" value="<?php echo htmlspecialchars($settings['qr_code_image'] ?? ''); ?>">
        <div>
            <label for="upi_id" class="block mb-1 font-semibold">Your UPI ID</label>
            <input type="text" id="upi_id" name="upi_id" value="<?php echo htmlspecialchars($settings['upi_id'] ?? ''); ?>" placeholder="yourname@upi" class="w-full px-3 py-2 text-gray-900 bg-gray-200 rounded-md">
        </div>
        <div>
            <label for="qr_image" class="block mb-1 font-semibold">Upload UPI QR Code Image</label>
            <input type="file" id="qr_image" name="qr_image" class="w-full text-gray-300 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100">
            <?php if (!empty($settings['qr_code_image'])): ?>
                <div class="mt-4">
                    <p>Current QR Code:</p>
                    <img src="../uploads/<?php echo htmlspecialchars($settings['qr_code_image']); ?>" alt="Current QR Code" class="w-32 h-32 mt-2 border-2 border-gray-600">
                </div>
            <?php endif; ?>
        </div>
        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">Save Settings</button>
    </form>
</div>


<?php require_once 'common/footer.php'; ?>