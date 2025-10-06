<?php
require_once '../config.php';
// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

// Handle Signup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Check if username or email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->rowCount() > 0) {
            $error = "Username or email already taken.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            if ($stmt->execute([$username, $email, $hashed_password])) {
                $success = "Registration successful! Please login.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = "Username and password are required.";
    } else {
        $stmt = $pdo->prepare("SELECT id, password FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Login / Sign Up - Adept Play</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background-color: #111827; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
</head>
<body class="bg-gray-900 text-gray-100 flex items-center justify-center h-screen">
    <div class="w-full max-w-md p-8 space-y-8 bg-gray-800 rounded-lg shadow-lg">
        <div>
            <h2 class="text-3xl font-extrabold text-center text-white">Adept Play</h2>
        </div>
        
        <!-- Tabs -->
        <div class="flex border-b border-gray-700">
            <button id="login-tab-btn" class="flex-1 py-2 text-center font-semibold text-white border-b-2 border-indigo-500">Login</button>
            <button id="signup-tab-btn" class="flex-1 py-2 text-center font-semibold text-gray-400">Sign Up</button>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-500 text-white p-3 rounded text-center"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="bg-green-500 text-white p-3 rounded text-center"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Login Form -->
        <div id="login-tab-content" class="tab-content active">
            <form class="space-y-6" method="POST" action="login.php">
                <input type="hidden" name="login">
                <div>
                    <label for="login-username" class="sr-only">Username</label>
                    <input id="login-username" name="username" type="text" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 border border-gray-600 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" placeholder="Username">
                </div>
                <div>
                    <label for="login-password" class="sr-only">Password</label>
                    <input id="login-password" name="password" type="password" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 border border-gray-600 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" placeholder="Password">
                </div>
                <button type="submit" class="w-full px-4 py-2 font-semibold text-white bg-indigo-600 rounded-md hover:bg-indigo-700">Login</button>
            </form>
        </div>

        <!-- Signup Form -->
        <div id="signup-tab-content" class="tab-content">
            <form class="space-y-6" method="POST" action="login.php">
                <input type="hidden" name="signup">
                <div>
                    <label for="signup-username" class="sr-only">Username</label>
                    <input id="signup-username" name="username" type="text" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 border border-gray-600 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" placeholder="Username">
                </div>
                <div>
                    <label for="signup-email" class="sr-only">Email</label>
                    <input id="signup-email" name="email" type="email" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 border border-gray-600 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" placeholder="Email">
                </div>
                <div>
                    <label for="signup-password" class="sr-only">Password</label>
                    <input id="signup-password" name="password" type="password" required class="w-full px-3 py-2 text-gray-900 bg-gray-200 border border-gray-600 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" placeholder="Password">
                </div>
                <button type="submit" class="w-full px-4 py-2 font-semibold text-white bg-indigo-600 rounded-md hover:bg-indigo-700">Sign Up</button>
            </form>
        </div>
    </div>

    <script>
        const loginTabBtn = document.getElementById('login-tab-btn');
        const signupTabBtn = document.getElementById('signup-tab-btn');
        const loginTabContent = document.getElementById('login-tab-content');
        const signupTabContent = document.getElementById('signup-tab-content');

        loginTabBtn.addEventListener('click', () => {
            loginTabBtn.classList.add('border-indigo-500', 'text-white');
            loginTabBtn.classList.remove('text-gray-400');
            signupTabBtn.classList.remove('border-indigo-500', 'text-white');
            signupTabBtn.classList.add('text-gray-400');
            loginTabContent.classList.add('active');
            signupTabContent.classList.remove('active');
        });

        signupTabBtn.addEventListener('click', () => {
            signupTabBtn.classList.add('border-indigo-500', 'text-white');
            signupTabBtn.classList.remove('text-gray-400');
            loginTabBtn.classList.remove('border-indigo-500', 'text-white');
            loginTabBtn.classList.add('text-gray-400');
            signupTabContent.classList.add('active');
            loginTabContent.classList.remove('active');
        });
    </script>
</body>
</html>