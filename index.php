<?php
// index.php - The main entry point and routing hub for the application.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'functions.php'; // Ensures functions like is_logged_in() are available

$user = current_user();
$is_logged_in = is_logged_in();
$user_role = $is_logged_in ? $user['role'] : null;

// Determine the dashboard link based on the user's role
$dashboard_link = 'repository.php'; // Default for Researchers/General browsing
if ($user_role === 'student') {
    $dashboard_link = 'student_dashboard.php';
} elseif ($user_role === 'supervisor') {
    $dashboard_link = 'supervisor_dashboard.php';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Vault Home</title>
    <!-- Load Tailwind CSS for utility classes -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap');

        :root {
            /* New Color Palette: Deep Teal and Aqua Accent */
            --primary-color: #1A535C; /* Deep Teal/Navy */
            --primary-hover: #0D3E45;
            --accent-color: #4ECDC4; /* Bright Aqua */
            --bg-main: #F5F7F9;
            --text-dark: #1f2937;
            --text-medium: #4b5563;
            --card-bg: #FFFFFF;
            --shadow-base: 0 4px 12px rgba(26, 83, 92, 0.08);
        }

        body { 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-main); 
            min-height: 100vh;
            margin: 0;
            line-height: 1.6;
        }

        /* --- Custom Button/Link Styles --- */
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            transition: background-color 0.2s, transform 0.1s;
        }
        .btn-primary:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
        }

        .btn-accent {
             background-color: var(--accent-color);
             color: var(--primary-color);
             font-weight: 700;
             transition: background-color 0.2s, transform 0.1s;
        }
        .btn-accent:hover {
            background-color: #3BB1A7;
            transform: translateY(-1px);
        }
        
        .btn-secondary {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            background-color: var(--card-bg);
            transition: background-color 0.2s, transform 0.1s;
        }
        .btn-secondary:hover {
            background-color: #EEF8FA;
            transform: translateY(-1px);
        }

        .text-primary-link {
            color: var(--primary-color);
            transition: color 0.2s;
        }
        .text-primary-link:hover {
            color: var(--primary-hover);
        }
        
        /* ==================================== */
        /* --- UNIFIED HEADER STYLES --- */
        /* ==================================== */
        .navbar {
            background-color: var(--card-bg);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        .nav-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 5rem; /* Fixed height for consistency */
        }
        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--primary-color);
        }
        
        /* New Hero and Feature Card Styles */
        .hero-section {
            background-color: var(--card-bg);
            padding: 4rem 2rem;
            border-radius: 1rem;
            box-shadow: var(--shadow-base);
        }

        .feature-card {
            background-color: var(--card-bg);
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: var(--shadow-base);
            border-left: 5px solid var(--accent-color);
            height: 100%;
        }
    </style>
</head>
<body>

    <!-- Header / Navigation Bar -->
    <header class="navbar">
        <div class="nav-content">
            <div class="flex-shrink-0 flex items-center">
                <span class="logo">Project Vault</span>
            </div>
            
            <!-- Navigation Links -->
            <nav class="flex space-x-4 items-center">
                <a href="index.php" class="text-primary-link font-bold transition duration-150">Home</a>
                <a href="repository.php" class="text-gray-600 hover:text-primary-link font-medium transition duration-150">Browse Repository</a>
                
                <?php if ($is_logged_in): ?>
                    <!-- Logged-in Links -->
                    <?php if ($user_role === 'student'): ?>
                        <a href="upload_project.php" class="text-primary-link hover:text-primary-link font-semibold transition duration-150 border-r pr-4 border-gray-200">
                            Upload Project
                        </a>
                    <?php endif; ?>

                    <a href="<?php echo $dashboard_link; ?>" class="text-gray-800 hover:text-primary-link font-semibold transition duration-150">
                        My Dashboard
                    </a>
                    
                    <a href="auth/logout.php" class="px-3 py-1 bg-red-500 text-white text-sm font-semibold rounded-lg hover:bg-red-600 transition duration-150">
                        Logout
                    </a>
                <?php else: ?>
                    <!-- Logged-out Links -->
                    <a href="auth/login.php" class="text-gray-600 hover:text-primary-link font-medium transition duration-150">
                        Login
                    </a>
                    <a href="auth/register.php" class="px-4 py-2 bg-primary-color text-white text-sm font-semibold rounded-lg hover:bg-primary-hover transition duration-150">
                        Register
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-12">
        
        <?php 
        // Display messages (e.g., successful login, submission)
        if (isset($_SESSION['message'])): ?>
            <!-- Updated message box with better colors -->
            <div class="bg-primary-color bg-opacity-10 border border-accent-color text-primary-color px-4 py-3 rounded-xl mb-8 shadow-sm" role="alert">
                <p class="text-base font-medium"><?php echo esc($_SESSION['message']); unset($_SESSION['message']); ?></p>
            </div>
        <?php endif; ?>

        <!-- 1. Hero Section -->
        <section class="hero-section text-center">
            <h1 class="text-6xl font-extrabold text-primary-color mb-4 tracking-tighter leading-tight">
                Archive, Explore, Elevate.
            </h1>
            <p class="text-xl text-text-medium mb-10 max-w-4xl mx-auto">
                The Project Vault is the official repository for all academic and research projects. Seamlessly manage submissions, peer reviews, and knowledge sharing.
            </p>

            <?php if (!$is_logged_in): ?>
                <div class="space-x-4 flex justify-center flex-wrap gap-4">
                    <a href="auth/register.php" class="inline-flex items-center px-8 py-4 border border-transparent text-xl font-semibold rounded-xl shadow-lg btn-primary">
                        Register Now
                    </a>
                    <a href="auth/login.php" class="inline-flex items-center px-8 py-4 text-xl font-semibold rounded-xl shadow-lg btn-secondary">
                        Sign In
                    </a>
                </div>
            <?php else: ?>
                <div class="space-y-6">
                    <p class="text-2xl font-semibold text-primary-color">
                        Welcome back, <?php echo ucwords(esc($user['fullname'])); ?> (<?php echo ucwords(esc($user['role'])); ?>).
                    </p>
                    <a href="<?php echo $dashboard_link; ?>" class="inline-flex items-center px-10 py-4 border border-transparent text-xl font-medium rounded-xl shadow-lg btn-accent">
                        Access My Dashboard
                    </a>
                    
                </div>
            <?php endif; ?>
        </section>

        <!-- 2. Feature Grid Section -->
        <section class="py-6">
            <h2 class="text-3xl font-bold text-text-dark text-center mb-10">Key Features</h2>
            
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                
                <!-- Feature 1: Browse Research -->
                <div class="feature-card transform hover:scale-[1.02] transition duration-300">
                    <div class="text-4xl text-accent-color mb-3">
                        <!-- Book Icon (Lucide/SVG Equivalent) -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-book-open-text"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/><path d="M6 8h2"/><path d="M6 12h2"/><path d="M16 8h2"/><path d="M16 12h2"/></svg>
                    </div>
                    <h3 class="text-xl font-bold text-primary-color mb-3">Explore the Repository</h3>
                    <p class="text-text-medium mb-4">
                        Search and filter through thousands of approved projects, theses, and dissertations across all departments. Access knowledge easily.
                    </p>
                    <a href="repository.php" class="text-primary-color font-semibold hover:underline flex items-center">
                        Start Browsing
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ml-1"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                </div>

                <!-- Feature 2: Student Upload -->
                <div class="feature-card transform hover:scale-[1.02] transition duration-300">
                    <div class="text-4xl text-accent-color mb-3">
                        <!-- Upload Icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-cloud-upload"><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.5"/><path d="m12 16 3-3-3-3"/><path d="M12 16V6"/></svg>
                    </div>
                    <h3 class="text-xl font-bold text-primary-color mb-3">Student Project Submission</h3>
                    <p class="text-text-medium mb-4">
                        A guided process for students to upload their final-year projects, manage supervisor approvals, and track submission status.
                    </p>
                    <?php if ($user_role === 'student'): ?>
                         <a href="upload_project.php" class="text-primary-color font-semibold hover:underline flex items-center">
                            Go to Upload Page
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ml-1"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    <?php else: ?>
                        <a href="auth/register.php?role=student" class="text-primary-color font-semibold hover:underline flex items-center">
                            Register as Student
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ml-1"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    <?php endif; ?>
                   
                </div>

                <!-- Feature 3: Supervisor Review -->
                <div class="feature-card transform hover:scale-[1.02] transition duration-300">
                    <div class="text-4xl text-accent-color mb-3">
                        <!-- Review Icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-circle"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
                    </div>
                    <h3 class="text-xl font-bold text-primary-color mb-3">Supervisor & Reviewer Tools</h3>
                    <p class="text-text-medium mb-4">
                        Efficiently review pending submissions, provide detailed feedback, and approve projects for final inclusion in the public repository.
                    </p>
                    <?php if ($user_role === 'supervisor'): ?>
                        <a href="supervisor_dashboard.php" class="text-primary-color font-semibold hover:underline flex items-center">
                            View Pending Reviews
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ml-1"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    <?php else: ?>
                        <a href="auth/login.php" class="text-primary-color font-semibold hover:underline flex items-center">
                            Supervisor Login
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ml-1"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    <?php endif; ?>
                </div>

            </div>
        </section>
        
        <!-- 3. Repository Call to Action (Simple Footer CTA) -->
        <section class="text-center py-10">
            <h3 class="text-3xl font-bold text-primary-color mb-4">Ready to Dive In?</h3>
            <p class="text-lg text-text-medium mb-6">
                Explore the vast collection of academic work submitted by our students and researchers.
            </p>
            <a href="repository.php" class="inline-flex items-center px-10 py-4 border border-transparent text-xl font-medium rounded-xl shadow-lg btn-accent text-primary-color">
                Browse All Projects
            </a>
        </section>

    </main>

</body>
</html>