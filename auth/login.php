<?php
// auth/login.php - Handles user authentication and session creation.

// Start session and include core functions
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../functions.php';

// Check if user is already logged in, redirect them away if so
if (current_user()) {
    redirect('../index.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    // 1. Fetch user by email
    $user = get_user_by_email($email);

    if ($user && password_verify($password, $user['password'])) {
        // 2. Success: Log in the user and redirect
        
        // Remove the sensitive password hash before storing in session
        unset($user['password']); 
        
        login_user($user);
        
        // Success message for user flow clarity
        $_SESSION['message'] = "Welcome back, " . esc($user['fullname']) . "!";
        
        // Redirect to the appropriate dashboard
        redirect('../index.php');
        
    } else {
        // 3. Failure: Invalid credentials
        $errors[] = 'Invalid email or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Project Vault</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap');
        
        :root {
            /* Color Palette: Deep Teal and Aqua Accent */
            --primary-color: #1A535C; /* Deep Teal/Navy */
            --primary-hover: #0D3E45;
            --accent-color: #4ECDC4; /* Bright Aqua */
            --bg-main: #F5F7F9;
            --text-dark: #1f2937;
            --text-medium: #4b5563;
            --card-bg: #FFFFFF;
        }

        body { 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-main); 
            min-height: 100vh;
            line-height: 1.6;
        }

        .form-input {
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            width: 100%;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-input:focus {
            /* Use the primary color for focus state */
            border-color: var(--primary-color);
            ring: 2px;
            ring-color: #A9D1D5; /* Lighter shade of primary for ring */
            outline: none;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            transition: background-color 0.2s, transform 0.1s;
        }
        .btn-primary:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <!-- Login Card -->
    <div class="w-full max-w-md bg-card-bg shadow-2xl rounded-xl p-8 sm:p-10 border border-gray-200">
        <h1 class="text-4xl font-extrabold text-primary-color mb-2 text-center">
            Welcome Back
        </h1>
        <p class="text-center text-text-medium mb-8">Sign in to access your Project Vault dashboard.</p>

        <?php 
        // Display success message from registration (using green-themed colors)
        if (isset($_SESSION['message'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4" role="alert">
                <p class="text-sm"><?php echo esc($_SESSION['message']); unset($_SESSION['message']); ?></p>
            </div>
        <?php endif; 
        
        // Display access denied or other errors (using red-themed colors)
        if (!empty($errors) || isset($_SESSION['error'])):
            $display_errors = array_merge($errors, [$_SESSION['error'] ?? null]);
            unset($_SESSION['error']);
        ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4" role="alert">
                <p class="font-bold mb-1">Login Failed:</p>
                <ul>
                    <?php foreach ($display_errors as $error): 
                        if ($error): ?>
                            <li class="text-sm">- <?php echo esc($error); ?></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="space-y-6">
            
            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-semibold text-text-dark mb-1">Email Address</label>
                <input id="email" name="email" type="email" value="<?php echo esc($email); ?>" required autofocus
                        class="form-input" placeholder="your.name@university.edu">
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-sm font-semibold text-text-dark mb-1">Password</label>
                <input id="password" name="password" type="password" required
                        class="form-input" placeholder="••••••••">
            </div>

            <!-- Submit Button (Using btn-primary class for teal color) -->
            <button type="submit" class="w-full flex justify-center py-3.5 px-4 border border-transparent rounded-xl shadow-lg 
                                         text-xl font-semibold btn-primary focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-color transition duration-200">
                Log In
            </button>
        </form>

        <p class="mt-8 text-center text-sm text-text-medium">
            Don't have an account? 
            <a href="register.php" class="font-bold text-primary-color hover:text-primary-hover transition duration-200">
                Register here
            </a>
        </p>
    </div>
</body>
</html>