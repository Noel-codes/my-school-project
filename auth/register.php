<?php
// auth/register.php - Handles user registration (Student, Supervisor, Researcher).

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
$form_data = [
    'fullname' => '',
    'email' => '',
    'role' => 'student', // Default role
    'student_id' => '',
];

// Check if a role was passed via GET parameter (e.g., from the homepage CTA)
if (isset($_GET['role']) && in_array($_GET['role'], ['student', 'supervisor', 'researcher'])) {
    $form_data['role'] = $_GET['role'];
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Sanitize and retrieve POST data
    $fullname = filter_input(INPUT_POST, 'fullname', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $role = filter_input(INPUT_POST, 'role', FILTER_SANITIZE_STRING);
    $password = $_POST['password'] ?? '';
    $student_id = filter_input(INPUT_POST, 'student_id', FILTER_SANITIZE_STRING) ?: null;

    // Preserve data for sticky form fields
    $form_data = [
        'fullname' => $fullname,
        'email' => $email,
        'role' => $role,
        'student_id' => $student_id,
    ];

    // 2. Validation Checks
    if (empty($fullname)) {
        $errors[] = 'Full Name is required.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid Email address is required.';
    }
    if (empty($password) || strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    
    // Validate role is one of the allowed types
    $allowed_roles = ['student', 'supervisor', 'researcher'];
    if (!in_array($role, $allowed_roles)) {
        $errors[] = 'Invalid user role selected.';
        $role = 'student'; // Revert to default
    }

    // Conditional validation for Student ID
    if ($role === 'student' && empty($student_id)) {
        $errors[] = 'Student ID is required for students.';
    }

    // Check if email already exists using the function from functions.php
    if (empty($errors) && get_user_by_email($email)) {
        $errors[] = 'This email address is already registered.';
    }

    // 3. Process Registration
    if (empty($errors)) {
        $user_data = [
            'fullname' => $fullname,
            'email' => $email,
            'password' => $password, // Hashing happens inside create_user()
            'role' => $role,
            'student_id' => $student_id, // Null if not a student
        ];

        if (create_user($user_data)) {
            $_SESSION['message'] = "Registration successful! You can now log in.";
            redirect('login.php');
        } else {
            $errors[] = "A database error occurred during registration. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Project Vault</title>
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

    <!-- Registration Card -->
    <div class="w-full max-w-lg bg-card-bg shadow-2xl rounded-xl p-8 sm:p-10 border border-gray-200">
        <h1 class="text-4xl font-extrabold text-primary-color mb-2 text-center">
            Create Your Account
        </h1>
        <p class="text-center text-text-medium mb-8">Join our Academic Project Repository in minutes.</p>

        <?php if (!empty($errors)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4" role="alert">
                <p class="font-bold mb-1">Registration Failed:</p>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li class="text-sm">- <?php echo esc($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="space-y-5">
            
            <!-- Full Name -->
            <div>
                <label for="fullname" class="block text-sm font-semibold text-text-dark mb-1">Full Name</label>
                <input id="fullname" name="fullname" type="text" value="<?php echo esc($form_data['fullname']); ?>" required autofocus
                        class="form-input" placeholder="John Doe">
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-semibold text-text-dark mb-1">Email Address</label>
                <input id="email" name="email" type="email" value="<?php echo esc($form_data['email']); ?>" required
                        class="form-input" placeholder="your.name@university.edu">
            </div>

            <!-- Role Selection -->
            <div>
                <label for="role" class="block text-sm font-semibold text-text-dark mb-1">Account Type</label>
                <select id="role" name="role" required onchange="toggleStudentId(this.value)"
                        class="form-input appearance-none">
                    <option value="student" <?php echo $form_data['role'] === 'student' ? 'selected' : ''; ?>>Student</option>
                    <option value="supervisor" <?php echo $form_data['role'] === 'supervisor' ? 'selected' : ''; ?>>Supervisor</option>
                    <option value="researcher" <?php echo $form_data['role'] === 'researcher' ? 'selected' : ''; ?>>Researcher</option>
                </select>
            </div>
            
            <!-- Student ID (Conditional) -->
            <div id="student_id_container" class="transition-all duration-300 ease-in-out 
                <?php echo $form_data['role'] === 'student' ? 'block' : 'hidden'; ?>">
                <label for="student_id" class="block text-sm font-semibold text-text-dark mb-1">Student ID / Matric Number</label>
                <input id="student_id" name="student_id" type="text" value="<?php echo esc($form_data['student_id'] ?? ''); ?>"
                        class="form-input" placeholder="e.g., U1234567">
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-sm font-semibold text-text-dark mb-1">Password</label>
                <input id="password" name="password" type="password" required
                        class="form-input" placeholder="••••••••">
            </div>

            <!-- Submit Button -->
            <button type="submit" class="w-full flex justify-center py-3.5 px-4 border border-transparent rounded-xl shadow-lg 
                                         text-xl font-semibold btn-primary focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-color transition duration-200">
                Register Account
            </button>
        </form>

        <p class="mt-8 text-center text-sm text-text-medium">
            Already have an account? 
            <a href="login.php" class="font-bold text-primary-color hover:text-primary-hover transition duration-200">
                Sign in here
            </a>
        </p>
    </div>

    <script>
        /**
         * Toggles the visibility of the Student ID field based on the selected role.
         * @param {string} role - The selected user role.
         */
        function toggleStudentId(role) {
            const container = document.getElementById('student_id_container');
            const studentIdInput = document.getElementById('student_id');

            if (role === 'student') {
                container.classList.remove('hidden');
                // Set 'required' attribute for proper validation
                studentIdInput.setAttribute('required', 'required'); 
            } else {
                container.classList.add('hidden');
                // Remove 'required' attribute when not a student
                studentIdInput.removeAttribute('required');
                // Clear the value to prevent accidental submission of old data
                studentIdInput.value = ''; 
            }
        }

        // Initialize on page load to respect sticky form data
        document.addEventListener('DOMContentLoaded', () => {
            const initialRole = document.getElementById('role').value;
            toggleStudentId(initialRole);
        });
    </script>
</body>
</html>